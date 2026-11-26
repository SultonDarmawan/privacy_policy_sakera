<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkCategory;
use App\Models\WorkPeriod;
use App\Services\ReportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $exportService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tasks = $this->buildQuery($request)->orderBy('due_date')->get();

        $usersQuery = User::where('is_active', true)->orderBy('name');
        if (! $user->isAdmin()) {
            $usersQuery->whereIn('id', $user->visibleUserIds() ?? []);
        }

        return view('reports.index', [
            'tasks' => $tasks,
            'summary' => [
                'total_tasks' => $tasks->count(),
                'completed_tasks' => $tasks->where('status', TaskStatus::Completed)->count(),
                'total_estimated_hours' => round((float) $tasks->sum('estimated_hours'), 2),
                'total_actual_hours' => round((float) $tasks->sum('actual_hours'), 2),
                'avg_progress' => $tasks->isNotEmpty() ? round((float) $tasks->avg('progress_percent'), 1) : 0.0,
            ],
            'periods' => WorkPeriod::orderByDesc('start_date')->get(),
            'units' => Unit::active()->orderBy('name')->get(),
            'users' => $usersQuery->get(),
            'categories' => WorkCategory::active()->orderBy('name')->get(),
            'statuses' => TaskStatus::options(),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $tasks = $this->buildQuery($request)->orderBy('due_date')->get();

        return $this->exportService->exportPdf($tasks, $this->buildMeta($request), $request->user());
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $tasks = $this->buildQuery($request)->orderBy('due_date')->get();

        return $this->exportService->exportExcel($tasks, $this->buildMeta($request));
    }

    private function buildQuery(Request $request): Builder
    {
        $query = Task::query()
            ->visibleTo($request->user())
            ->with(['target.workPeriod', 'category', 'assignee.unit', 'assignee.supervisor']);

        if ($request->filled('date_from')) {
            $query->whereDate('due_date', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('due_date', '<=', $request->string('date_to')->toString());
        }

        if ($request->filled('work_period_id')) {
            $periodId = $request->integer('work_period_id');
            $query->whereHas('target', fn ($q) => $q->where('work_period_id', $periodId));
        }

        if ($request->filled('unit_id')) {
            $unitId = $request->integer('unit_id');
            $query->whereHas('assignee', fn ($q) => $q->where('unit_id', $unitId));
        }

        if ($request->filled('user_id')) {
            $query->where('assigned_to', $request->integer('user_id'));
        }

        if ($request->filled('work_category_id')) {
            $query->where('work_category_id', $request->integer('work_category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return $query;
    }

    /**
     * @return array<string, string>
     */
    private function buildMeta(Request $request): array
    {
        $parts = [];
        if ($request->filled('date_from') || $request->filled('date_to')) {
            $parts[] = 'Rentang: ' . ($request->input('date_from') ?: 'Awal') . ' s/d ' . ($request->input('date_to') ?: 'Sekarang');
        }
        if ($request->filled('work_period_id')) {
            $p = WorkPeriod::find($request->integer('work_period_id'));
            if ($p) {
                $parts[] = 'Periode: ' . $p->name;
            }
        }
        if ($request->filled('unit_id')) {
            $u = Unit::find($request->integer('unit_id'));
            if ($u) {
                $parts[] = 'Unit: ' . $u->name;
            }
        }
        if ($request->filled('user_id')) {
            $usr = User::find($request->integer('user_id'));
            if ($usr) {
                $parts[] = 'Pelaksana: ' . $usr->name;
            }
        }
        if ($request->filled('status')) {
            $st = TaskStatus::tryFrom($request->string('status')->toString());
            if ($st) {
                $parts[] = 'Status: ' . $st->label();
            }
        }

        return [
            'filter_summary' => $parts !== [] ? implode(' | ', $parts) : 'Seluruh Data Sesuai Hak Akses',
            'printed_at' => now()->format('d/m/Y H:i') . ' WIB',
        ];
    }
}
