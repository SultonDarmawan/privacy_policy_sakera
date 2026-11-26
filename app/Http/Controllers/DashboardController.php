<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TargetStatus;
use App\Enums\TaskStatus;
use App\Models\Target;
use App\Models\Task;
use App\Models\WorkLog;
use App\Services\VarianceAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly VarianceAnalysisService $varianceService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $targets = Target::query()
            ->visibleTo($user)
            ->where('status', TargetStatus::Active)
            ->get();

        $allTasks = Task::query()
            ->visibleTo($user)
            ->with(['category', 'assignee.unit', 'target'])
            ->get();

        $activeTargetsCount = $targets->count();
        $avgTargetAchievement = $targets->isNotEmpty()
            ? round((float) $targets->avg(fn (Target $t) => $t->achievement_percent), 1)
            : 0.0;

        $inProgressCount = $allTasks->where('status', TaskStatus::InProgress)->count();
        $pendingReviewCount = $allTasks->where('status', TaskStatus::PendingReview)->count();

        $today = now()->startOfDay();
        $dueSoonLimit = now()->addDays(2)->endOfDay();

        $dueSoonCount = $allTasks->filter(fn (Task $t) => ! in_array($t->status, [TaskStatus::Completed, TaskStatus::Rejected], true)
            && $t->due_date !== null
            && $t->due_date->gte($today)
            && $t->due_date->lte($dueSoonLimit))->count();

        $overdueCount = $allTasks->filter(fn (Task $t) => ! in_array($t->status, [TaskStatus::Completed, TaskStatus::Rejected], true)
            && $t->due_date !== null
            && $t->due_date->lt($today))->count();

        $variance = $this->varianceService->analyze($allTasks);
        $accuracyIndex = $variance['summary']['accuracy_index'];

        // Chart 1: Estimated vs Actual hours by category
        $categoryChart = [
            'labels' => $variance['by_category']->pluck('category_name')->values()->all(),
            'estimated' => $variance['by_category']->pluck('estimated_hours')->values()->all(),
            'actual' => $variance['by_category']->pluck('actual_hours')->values()->all(),
        ];

        // Chart 2: 30-day trend of logged hours & completed tasks
        $startDate = now()->subDays(29)->startOfDay();
        $workLogs = WorkLog::query()
            ->visibleTo($user)
            ->whereDate('log_date', '>=', $startDate)
            ->get(['log_date', 'duration_minutes']);

        $logsByDate = $workLogs->groupBy(fn (WorkLog $l) => $l->log_date->format('Y-m-d'));
        $completedByDate = $allTasks
            ->filter(fn (Task $t) => $t->actual_completed_at !== null && $t->actual_completed_at->gte($startDate))
            ->groupBy(fn (Task $t) => $t->actual_completed_at->format('Y-m-d'));

        $trendLabels = [];
        $trendHours = [];
        $trendCompleted = [];

        for ($i = 29; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $key = $d->format('Y-m-d');
            $trendLabels[] = $d->format('d M');
            $mins = isset($logsByDate[$key]) ? $logsByDate[$key]->sum('duration_minutes') : 0;
            $trendHours[] = round($mins / 60, 2);
            $trendCompleted[] = isset($completedByDate[$key]) ? $completedByDate[$key]->count() : 0;
        }

        // Priority tasks & upcoming deadlines
        $priorityTasks = $allTasks
            ->filter(fn (Task $t) => ! in_array($t->status, [TaskStatus::Completed, TaskStatus::Rejected], true))
            ->sortBy('due_date')
            ->take(6)
            ->values();

        $recentLogs = WorkLog::query()
            ->visibleTo($user)
            ->with(['task', 'user'])
            ->latest('log_date')
            ->latest('id')
            ->take(5)
            ->get();

        return view('dashboard', [
            'kpi' => [
                'active_targets' => $activeTargetsCount,
                'avg_target_achievement' => $avgTargetAchievement,
                'in_progress' => $inProgressCount,
                'pending_review' => $pendingReviewCount,
                'due_soon' => $dueSoonCount,
                'overdue' => $overdueCount,
                'accuracy_index' => $accuracyIndex,
                'total_actual_hours' => $variance['summary']['total_actual_hours'],
            ],
            'categoryChart' => $categoryChart,
            'trendChart' => [
                'labels' => $trendLabels,
                'hours' => $trendHours,
                'completed' => $trendCompleted,
            ],
            'priorityTasks' => $priorityTasks,
            'recentLogs' => $recentLogs,
        ]);
    }
}
