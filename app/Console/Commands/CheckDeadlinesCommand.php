<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Notifications\DeadlineReminderNotification;
use Illuminate\Console\Command;

class CheckDeadlinesCommand extends Command
{
    protected $signature = 'app:check-deadlines';

    protected $description = 'Periksa tugas mendekati tenggat (H-1) dan melewati tenggat (overdue) lalu kirim notifikasi';

    public function handle(): int
    {
        $today = now()->startOfDay();
        $tomorrow = now()->addDay()->startOfDay();

        $tasks = Task::query()
            ->with('assignee')
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Rejected->value])
            ->whereDate('due_date', '<=', $tomorrow)
            ->get();

        $sent = 0;

        foreach ($tasks as $task) {
            if ($task->assignee === null) {
                continue;
            }

            $isOverdue = $task->due_date->lt($today);
            $task->assignee->notify(new DeadlineReminderNotification($task, $isOverdue));
            $sent++;
        }

        $this->info("Berhasil mengirim {$sent} notifikasi pengingat tenggat.");

        return self::SUCCESS;
    }
}
