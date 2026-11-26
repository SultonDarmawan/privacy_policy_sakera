<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DeadlineReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Task $task,
        private readonly bool $isOverdue,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $dueStr = $this->task->due_date?->format('d M Y') ?? '-';

        return [
            'type' => $this->isOverdue ? 'task_overdue' : 'task_due_soon',
            'title' => $this->isOverdue ? 'Peringatan: Tugas Melewati Tenggat' : 'Pengingat Tenggat Tugas (H-1)',
            'message' => $this->isOverdue
                ? "Tugas \"{$this->task->title}\" ({$this->task->code}) telah melewati tenggat ({$dueStr}). Segera perbarui progres."
                : "Tugas \"{$this->task->title}\" ({$this->task->code}) akan jatuh tempo besok ({$dueStr}).",
            'task_id' => $this->task->id,
            'url' => route('tasks.show', $this->task),
        ];
    }
}
