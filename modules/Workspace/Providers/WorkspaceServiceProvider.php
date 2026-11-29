<?php

namespace Modules\Workspace\Providers;

use Illuminate\Support\Facades\Gate;
use Modules\Admin\Support\AdminDashboard;
use Modules\Admin\Support\AdminNav;
use Modules\Core\Support\ModuleServiceProvider;
use Modules\Publishing\Models\FeedPost;
use Modules\Users\Models\User;
use Modules\Workspace\Console\VapidKeysCommand;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Task;
use Modules\Workspace\Policies\BoardPolicy;
use Modules\Workspace\Policies\ChannelPolicy;
use Modules\Workspace\Services\Messenger;
use Modules\Workspace\Services\PushSender;
use Modules\Workspace\Services\WebPushSender;

class WorkspaceServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Workspace';

    protected string $alias = 'workspace';

    public function register(): void
    {
        parent::register();

        $this->app->bind(PushSender::class, WebPushSender::class);

        if ($this->app->runningInConsole()) {
            $this->commands([VapidKeysCommand::class, \Modules\Workspace\Console\RemindCommand::class, \Modules\Workspace\Console\DigestCommand::class]);
        }

        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);
            $schedule->command('workspace:remind')->everyThirtyMinutes()->withoutOverlapping();
            $schedule->command('workspace:digest')->dailyAt('07:00')->timezone('Asia/Dhaka')->withoutOverlapping();
        });
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Board::class, BoardPolicy::class);
        Gate::policy(Channel::class, ChannelPolicy::class);

        AdminNav::add(['group' => 'Workspace', 'label' => 'Meetings', 'route' => 'admin.meetings.index', 'active' => 'admin.meetings.*',
            'icon' => 'calendar-days', 'permission' => 'meetings.use', 'order' => 25]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'Resolutions & polls', 'route' => 'admin.polls.index', 'active' => 'admin.polls.*',
            'icon' => 'scale', 'permission' => 'polls.vote', 'order' => 27]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'Documents', 'route' => 'admin.documents.index', 'active' => 'admin.documents.*',
            'icon' => 'archive', 'permission' => 'documents.use', 'order' => 35]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'Directory', 'route' => 'admin.directory.index', 'active' => 'admin.directory.*',
            'icon' => 'users-round', 'permission' => 'dashboard.view', 'order' => 60]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'Messages', 'route' => 'admin.messages.index', 'active' => 'admin.messages.*',
            'icon' => 'messages-square', 'permission' => 'messages.use', 'order' => 10,
            'badge' => fn () => ($u = auth()->user()) ? Messenger::unreadTotal($u) : 0]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'Group spaces', 'route' => 'admin.spaces.index', 'active' => 'admin.spaces.*',
            'icon' => 'users-round', 'permission' => 'tasks.use', 'order' => 15]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'Task boards', 'route' => 'admin.boards.index', 'active' => 'admin.boards.*',
            'icon' => 'columns', 'permission' => 'tasks.use', 'order' => 20]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'My tasks', 'route' => 'admin.tasks.mine', 'active' => 'admin.tasks.*',
            'icon' => 'clipboard-list', 'permission' => 'tasks.use', 'order' => 30]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'My posts', 'route' => 'admin.posts.index', 'active' => 'admin.posts.index',
            'icon' => 'newspaper', 'permission' => 'posts.create', 'order' => 40]);
        AdminNav::add(['group' => 'Workspace', 'label' => 'Approval queue', 'route' => 'admin.posts.queue', 'active' => 'admin.posts.queue',
            'icon' => 'badge-check', 'permission' => 'posts.approve', 'order' => 50,
            'badge' => fn () => FeedPost::query()->where('status', 'pending')->count()]);

        AdminDashboard::stat([
            'label' => 'Pending approvals', 'icon' => 'badge-check', 'route' => 'admin.posts.queue', 'permission' => 'posts.approve', 'order' => 5,
            'value' => fn () => FeedPost::query()->where('status', 'pending')->count(),
        ]);
        AdminDashboard::stat([
            'label' => 'Unread messages', 'icon' => 'messages-square', 'route' => 'admin.messages.index', 'permission' => 'messages.use', 'order' => 6,
            'value' => fn () => Messenger::unreadTotal(auth()->user()),
        ]);
        AdminDashboard::stat([
            'label' => 'My open tasks', 'icon' => 'clipboard-list', 'route' => 'admin.tasks.mine', 'permission' => 'tasks.use', 'order' => 7,
            'value' => fn () => self::openTasksFor(auth()->user())->count(),
            'hint' => fn () => ($n = self::openTasksFor(auth()->user())->whereBetween('due_date', [today(), today()->addDays(3)])->count()) ? "{$n} due in 3 days" : null,
        ]);
        AdminDashboard::panel([
            'view' => 'workspace::dashboard-panel', 'permission' => 'tasks.use', 'order' => 5, 'span' => 2,
            'data' => fn () => ['tasks' => self::openTasksFor(auth()->user())->with('board')->orderByRaw('due_date is null')->orderBy('due_date')->limit(6)->get()],
        ]);
    }

    /** Tasks assigned to the user that are not in a "done" column, on boards they still belong to. */
    public static function openTasksFor(User $user): \Illuminate\Database\Eloquent\Builder
    {
        return Task::query()
            ->whereHas('assignees', fn ($q) => $q->where('users.id', $user->id))
            ->whereHas('board.members', fn ($q) => $q->where('users.id', $user->id))
            ->whereNull('completed_at');
    }
}
