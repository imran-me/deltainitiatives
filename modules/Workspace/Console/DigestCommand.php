<?php

namespace Modules\Workspace\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Modules\Users\Models\User;
use Modules\Workspace\Providers\WorkspaceServiceProvider;
use Throwable;

/** Optional daily e-mail: open tasks that are overdue or due within three days. Only for people who switched it on. */
class DigestCommand extends Command
{
    protected $signature = 'workspace:digest';

    protected $description = 'E-mail the daily task digest to users who opted in';

    public function handle(): int
    {
        $today = now('Asia/Dhaka')->toDateString();
        $soon = now('Asia/Dhaka')->addDays(3)->toDateString();
        $sent = 0;

        User::query()->active()->where('digest_email', true)->whereNotNull('email')->each(function (User $user) use ($today, $soon, &$sent) {
            $tasks = WorkspaceServiceProvider::openTasksFor($user)->with('board')
                ->whereNotNull('due_date')->whereDate('due_date', '<=', $soon)->orderBy('due_date')->get();

            if ($tasks->isEmpty()) {
                return;
            }

            $lines = $tasks->map(fn ($t) => ($t->due_date->toDateString() < $today ? 'OVERDUE  ' : $t->due_date->format('j M').'  ')."{$t->title} ({$t->board->name})")->implode("\n");

            try {
                Mail::raw("Hello {$user->name},\n\nYour open tasks:\n\n{$lines}\n\n".route('admin.tasks.mine')."\n\nYou can turn this e-mail off under Notifications.", fn ($m) => $m->to($user->email)->subject('Your Delta tasks for today'));
                $sent++;
            } catch (Throwable $e) {
                report($e);
            }
        });

        $this->components->info("Digest sent to {$sent} people.");

        return self::SUCCESS;
    }
}
