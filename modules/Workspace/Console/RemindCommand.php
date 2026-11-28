<?php

namespace Modules\Workspace\Console;

use Illuminate\Console\Command;
use Modules\Workspace\Models\Task;
use Modules\Workspace\Services\Notifier;

/** Bell + push when a task is due tomorrow and when it is overdue (each at most once a day). */
class RemindCommand extends Command
{
    protected $signature = 'workspace:remind {--force : ignore the quiet hours}';

    protected $description = 'Send task due-tomorrow and overdue reminders';

    public function handle(Notifier $notifier): int
    {
        $now = now('Asia/Dhaka');

        // Quiet hours: nobody gets a push at night.
        if (! $this->option('force') && ($now->hour < 8 || $now->hour >= 21)) {
            return self::SUCCESS;
        }

        $today = $now->toDateString();
        $tomorrow = $now->copy()->addDay()->toDateString();
        $sent = 0;

        Task::query()->whereNull('completed_at')->whereNotNull('due_date')
            ->whereHas('board', fn ($q) => $q->whereNull('archived_at'))
            ->with(['assignees', 'board'])->each(function (Task $task) use ($notifier, $today, $tomorrow, &$sent) {
                $due = $task->due_date->toDateString();
                $url = route('admin.boards.show', [$task->board_id, 'task' => $task->id]);

                if ($due === $tomorrow && $task->due_reminded_on?->toDateString() !== $today) {
                    $notifier->sendMany($task->assignees, 'task', 'Task due tomorrow', "{$task->title} ({$task->board->name})", $url);
                    $task->forceFill(['due_reminded_on' => $today])->saveQuietly();
                    $sent++;
                } elseif ($due < $today && $task->overdue_reminded_on?->toDateString() !== $today) {
                    $notifier->sendMany($task->assignees, 'task', 'Task overdue', "{$task->title} was due {$task->due_date->format('j M')} ({$task->board->name})", $url);
                    $task->forceFill(['overdue_reminded_on' => $today])->saveQuietly();
                    $sent++;
                }
            });

        $this->components->info("Task reminders sent for {$sent} tasks.");

        return self::SUCCESS;
    }
}
