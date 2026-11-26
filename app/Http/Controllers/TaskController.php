<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ComplexityLevel;
use App\Enums\PriorityLevel;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreTaskRequest;
use App\Models\Target;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkCategory;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskSubmittedForReviewNotification;
use App\Services\AttachmentService;
use App\Services\AuditLogService;
use App\Services\ProgressCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly ProgressCalculationService $progressService,
        private readonly AttachmentService $attachmentService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Task::query()
            ->visibleTo($user)
            ->with(['target', 'category', 'assignee.unit', 'parentTask']);

        if ($request->filled('search')) {
            $s = $request->string('search')->toString();
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority')->toString());
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->integer('assigned_to'));
        }

        if ($request->filled('work_category_id')) {
            $query->where('work_category_id', $request->integer('work_category_id'));
        }

        if ($request->filled('incidental')) {
            $query->where('is_incidental', $request->string('incidental')->toString() === '1');
        }

        if ($request->filled('health')) {
            $health = $request->string('health')->toString();
            $today = now()->toDateString();
            if ($health === 'completed') {
                $query->where('status', TaskStatus::Completed->value);
            } elseif ($health === 'overdue') {
                $query->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Rejected->value])
                    ->whereDate('due_date', '<', $today);
            } elseif ($health === 'at_risk') {
                $query->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Rejected->value])
                    ->whereDate('due_date', '>=', $today)
                    ->whereDate('due_date', '<=', now()->addDays(2)->toDateString())
                    ->where('progress_percent', '<', 75);
            } elseif ($health === 'on_track') {
                $query->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Rejected->value])
                    ->whereDate('due_date', '>', now()->addDays(2)->toDateString());
            }
        }

        $tasks = $query->orderBy('due_date')->paginate(15)->withQueryString();

        $assigneesQuery = User::where('is_active', true)->orderBy('name');
        if (! $user->isAdmin()) {
            $assigneesQuery->whereIn('id', $user->visibleUserIds() ?? []);
        }

        return view('tasks.index', [
            'tasks' => $tasks,
            'assignees' => $assigneesQuery->get(),
            'categories' => WorkCategory::active()->orderBy('name')->get(),
            'statuses' => TaskStatus::options(),
            'priorities' => PriorityLevel::options(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Task::class);

        $user = $request->user();
        $assigneesQuery = User::where('is_active', true)->orderBy('name');
        if ($user->isStaff()) {
            $assigneesQuery->where('id', $user->id);
        } elseif ($user->isSupervisor()) {
            $assigneesQuery->whereIn('id', $user->visibleUserIds() ?? []);
        }

        return view('tasks.create', [
            'targets' => Target::visibleTo($user)->orderByDesc('id')->get(),
            'parentTasks' => Task::visibleTo($user)->whereNull('parent_task_id')->orderByDesc('id')->get(),
            'categories' => WorkCategory::active()->orderBy('name')->get(),
            'assignees' => $assigneesQuery->get(),
            'complexities' => ComplexityLevel::options(),
            'priorities' => PriorityLevel::options(),
            'statuses' => TaskStatus::options(),
            'defaultTargetId' => $request->integer('target_id') ?: null,
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $this->authorize('create', Task::class);

        $data = $request->validated();
        $isIncidental = $request->boolean('is_incidental');

        if ($request->user()->isStaff()) {
            $data['assigned_to'] = $request->user()->id;
        }

        $task = Task::create([
            'target_id' => $isIncidental ? null : ($data['target_id'] ?? null),
            'parent_task_id' => $data['parent_task_id'] ?? null,
            'work_category_id' => $data['work_category_id'],
            'assigned_to' => $data['assigned_to'],
            'created_by' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'is_incidental' => $isIncidental,
            'estimated_hours' => $data['estimated_hours'],
            'estimated_start_date' => $data['estimated_start_date'],
            'due_date' => $data['due_date'],
            'complexity' => $data['complexity'],
            'estimated_cost' => $data['estimated_cost'] ?? null,
            'estimated_output' => $data['estimated_output'],
            'output_unit' => $data['output_unit'] ?? null,
            'priority' => $data['priority'],
            'status' => $data['status'] ?? TaskStatus::NotStarted->value,
        ]);

        if ($request->hasFile('attachments')) {
            $this->attachmentService->storeFiles($task, $request->file('attachments'), $request->user()->id);
        }

        if ($request->filled('external_url')) {
            $this->attachmentService->storeUrl(
                $task,
                $request->string('external_url')->toString(),
                $request->input('external_url_title'),
                $request->user()->id
            );
        }

        $this->auditLogService->record('created', $task, null, $task->only(['code', 'title', 'estimated_hours', 'due_date', 'status']));

        if ($task->assigned_to !== $request->user()->id) {
            $assignee = User::find($task->assigned_to);
            $assignee?->notify(new TaskAssignedNotification($task, $request->user()->name));
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', "Tugas {$task->code} berhasil dibuat.");
    }

    public function show(Task $task): View
    {
        $this->authorize('view', $task);

        $task->load([
            'target.workPeriod',
            'parentTask',
            'subtasks.assignee',
            'category',
            'assignee.unit',
            'assignee.supervisor',
            'creator',
            'workLogs.user',
            'workLogs.attachments',
            'reviews.reviewer',
            'attachments.uploader',
        ]);

        return view('tasks.show', [
            'task' => $task,
        ]);
    }

    public function edit(Request $request, Task $task): View
    {
        $this->authorize('update', $task);

        $user = $request->user();
        $assigneesQuery = User::where('is_active', true)->orderBy('name');
        if ($user->isStaff()) {
            $assigneesQuery->where('id', $user->id);
        } elseif ($user->isSupervisor()) {
            $assigneesQuery->whereIn('id', $user->visibleUserIds() ?? []);
        }

        return view('tasks.edit', [
            'task' => $task,
            'targets' => Target::visibleTo($user)->orderByDesc('id')->get(),
            'parentTasks' => Task::visibleTo($user)->whereNull('parent_task_id')->where('id', '!=', $task->id)->orderByDesc('id')->get(),
            'categories' => WorkCategory::active()->orderBy('name')->get(),
            'assignees' => $assigneesQuery->get(),
            'complexities' => ComplexityLevel::options(),
            'priorities' => PriorityLevel::options(),
            'statuses' => TaskStatus::options(),
        ]);
    }

    public function update(StoreTaskRequest $request, Task $task): RedirectResponse
    {
        $this->authorize('update', $task);

        $old = $task->only(['title', 'estimated_hours', 'due_date', 'status', 'priority']);
        $data = $request->validated();
        $isIncidental = $request->boolean('is_incidental');

        if ($request->user()->isStaff()) {
            $data['assigned_to'] = $task->assigned_to;
        }

        $task->update([
            'target_id' => $isIncidental ? null : ($data['target_id'] ?? null),
            'parent_task_id' => $data['parent_task_id'] ?? null,
            'work_category_id' => $data['work_category_id'],
            'assigned_to' => $data['assigned_to'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'is_incidental' => $isIncidental,
            'estimated_hours' => $data['estimated_hours'],
            'estimated_start_date' => $data['estimated_start_date'],
            'due_date' => $data['due_date'],
            'complexity' => $data['complexity'],
            'estimated_cost' => $data['estimated_cost'] ?? null,
            'estimated_output' => $data['estimated_output'],
            'output_unit' => $data['output_unit'] ?? null,
            'priority' => $data['priority'],
            'status' => $data['status'] ?? $task->status->value,
        ]);

        if ($request->hasFile('attachments')) {
            $this->attachmentService->storeFiles($task, $request->file('attachments'), $request->user()->id);
        }

        if ($request->filled('external_url')) {
            $this->attachmentService->storeUrl(
                $task,
                $request->string('external_url')->toString(),
                $request->input('external_url_title'),
                $request->user()->id
            );
        }

        $this->progressService->recalculateTask($task);
        $this->auditLogService->record('updated', $task, $old, $task->only(['title', 'estimated_hours', 'due_date', 'status', 'priority']));

        return redirect()->route('tasks.show', $task)
            ->with('success', "Tugas {$task->code} berhasil diperbarui.");
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $target = $task->target;
        $old = $task->only(['code', 'title']);
        $task->delete();

        if ($target !== null) {
            $this->progressService->recalculateTarget($target);
        }

        $this->auditLogService->record('deleted', $task, $old, null);

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil dihapus.');
    }

    public function submitReview(Request $request, Task $task): RedirectResponse
    {
        $this->authorize('submitReview', $task);

        $oldStatus = $task->status->value;
        $this->progressService->recalculateTask($task, TaskStatus::PendingReview);

        $this->auditLogService->record('status_changed', $task, ['status' => $oldStatus], ['status' => TaskStatus::PendingReview->value]);

        // Notify supervisor (or admins if no supervisor)
        $assignee = $task->assignee;
        if ($assignee?->supervisor !== null) {
            $assignee->supervisor->notify(new TaskSubmittedForReviewNotification($task, $request->user()->name));
        } else {
            User::where('role', 'admin')->each(
                fn (User $admin) => $admin->notify(new TaskSubmittedForReviewNotification($task, $request->user()->name))
            );
        }

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Tugas berhasil diajukan untuk verifikasi atasan.');
    }
}
