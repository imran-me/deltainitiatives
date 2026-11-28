{{-- Admin shell: navy sidebar + content area. <x-admin::layout title="Ideas"> --}}
@props(['title' => 'Admin'])
@php($user = auth()->user())
@php($groups = \Modules\Admin\Support\AdminNav::groupsFor($user))
@php($unreadNotifications = $user->unreadNotifications()->count())
<!DOCTYPE html>
<html lang="en" class="h-full bg-[#f5f7fa]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Admin · {{ setting('site_name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=20261128" type="image/svg+xml">
    <link rel="icon" href="{{ asset('images/favicon-32.png') }}?v=20261128" type="image/png" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=20261128" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=20261128">
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0B1F3A">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/workspace.js'])
</head>
<body class="h-full text-navy-900">
    <a href="#admin-main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold">Skip to content</a>

    {{-- Mobile backdrop --}}
    <div class="fixed inset-0 z-30 hidden bg-navy-950/60 lg:hidden" data-admin-backdrop></div>

    <aside data-admin-sidebar class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-navy-950 text-white transition-transform duration-300 lg:translate-x-0" aria-label="Admin navigation">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <x-delta-mark class="h-7 w-auto" />
                <span class="text-[0.7rem] leading-tight tracking-[0.28em]"><span class="font-bold">DELTA</span><br><span class="text-river-400">ADMIN</span></span>
            </a>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs text-white/60 ring-1 ring-white/15 hover:text-white hover:ring-white/30">
                View site <x-icon name="arrow-up-right" class="size-3.5" />
            </a>
        </div>

        @if(\Illuminate\Support\Facades\Route::has('admin.search'))
            <form method="GET" action="{{ route('admin.search') }}" role="search" class="px-3 pt-4">
                <label class="sr-only" for="admin-search">Search</label>
                <input id="admin-search" name="q" type="search" minlength="2" placeholder="Search…" class="w-full rounded-lg bg-white/10 px-3 py-2 text-sm text-white placeholder-white/40 outline-none focus:bg-white/15">
            </form>
        @endif
        <nav class="flex-1 overflow-y-auto px-3 py-5">
            @foreach($groups as $group => $items)
                <div class="mb-6">
                    <p class="px-3 text-[0.68rem] font-semibold tracking-[0.18em] text-white/40 uppercase">{{ $group }}</p>
                    <ul class="mt-2 space-y-0.5" role="list">
                        @foreach($items as $item)
                            <li>
                                <a href="{{ $item['url'] }}" @class([
                                    'group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition',
                                    'bg-white/10 font-medium text-white' => $item['is_active'],
                                    'text-white/70 hover:bg-white/5 hover:text-white' => ! $item['is_active'],
                                ]) @if($item['is_active']) aria-current="page" @endif>
                                    @if($item['is_active'])<span class="absolute top-1.5 bottom-1.5 left-0 w-0.5 rounded-full bg-river-400"></span>@endif
                                    <x-icon :name="$item['icon']" class="size-4.5 {{ $item['is_active'] ? 'text-river-400' : 'text-white/50 group-hover:text-white/80' }}" />
                                    <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                    @if($item['badge_value'])
                                        <span class="rounded-full bg-river-500 px-2 py-0.5 text-[0.68rem] font-semibold text-navy-950 tabular-nums">{{ $item['badge_value'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <x-avatar :name="$user->name" size="size-9" class="rounded-xl text-xs" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                    <p class="truncate text-xs text-white/50">{{ $user->roleLabel() }}</p>
                </div>
            </div>
            <a href="{{ route('admin.notifications.index') }}" class="mt-3 flex items-center justify-between rounded-lg px-3 py-2 text-xs text-white/70 ring-1 ring-white/15 hover:bg-white/5 hover:text-white"><span class="inline-flex items-center gap-1.5"><x-icon name="bell" class="size-3.5" /> Notifications</span>@if($unreadNotifications)<span class="rounded-full bg-river-500 px-2 py-0.5 text-[0.68rem] font-semibold text-navy-950 tabular-nums">{{ $unreadNotifications }}</span>@endif</a>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <a href="{{ route('admin.profile.edit') }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs text-white/70 ring-1 ring-white/15 hover:bg-white/5 hover:text-white"><x-icon name="user" class="size-3.5" /> Profile</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs text-white/70 ring-1 ring-white/15 hover:bg-white/5 hover:text-white"><x-icon name="log-out" class="size-3.5" /> Sign out</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-72">
        {{-- Mobile top bar --}}
        <div class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-navy-100 bg-white/95 px-4 backdrop-blur lg:hidden">
            <button type="button" class="-ml-1 inline-flex size-10 items-center justify-center rounded-lg text-navy-700 hover:bg-navy-50" data-admin-sidebar-toggle aria-expanded="false" aria-label="Open navigation">
                <x-icon name="menu" class="size-6" />
            </button>
            <span class="flex items-center gap-2 text-sm font-semibold"><x-delta-mark class="h-6 w-auto" lines="#0B1F3A" /> Admin</span>
            <a href="{{ route('admin.notifications.index') }}" class="relative" aria-label="Notifications"><x-icon name="bell" class="size-6 text-navy-700" />@if($unreadNotifications)<span class="absolute -top-1 -right-1 rounded-full bg-river-500 px-1.5 text-[0.6rem] font-semibold text-navy-950">{{ $unreadNotifications }}</span>@endif</a>
        </div>

        <main id="admin-main" tabindex="-1" class="mx-auto max-w-7xl px-4 py-8 pb-24 outline-none sm:px-6 lg:px-10 lg:py-10 lg:pb-10">
            <x-flash class="mb-6" />
            {{ $slot }}
        </main>
    </div>
    {{-- Phone bottom navigation --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-flow-col auto-cols-fr border-t border-navy-100 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Quick navigation">
        @php($quick = [
            ['admin.dashboard', 'Home', 'layout-dashboard', 'dashboard.view', 'admin.dashboard'],
            ['admin.messages.index', 'Messages', 'messages-square', 'messages.use', 'admin.messages.*'],
            ['admin.boards.index', 'Tasks', 'columns', 'tasks.use', 'admin.boards.*'],
            ['admin.notifications.index', 'Alerts', 'bell', null, 'admin.notifications.*'],
        ])
        @foreach($quick as [$route, $label, $icon, $perm, $active])
            @if(\Illuminate\Support\Facades\Route::has($route) && (! $perm || $user->can($perm)))
                <a href="{{ route($route) }}" @class(['relative flex flex-col items-center gap-0.5 py-2 text-[0.68rem] font-medium', 'text-river-700' => request()->routeIs($active), 'text-navy-500' => ! request()->routeIs($active)]) @if(request()->routeIs($active)) aria-current="page" @endif>
                    <x-icon :name="$icon" class="size-5" />{{ $label }}
                    @if($route === 'admin.notifications.index' && $unreadNotifications)<span class="absolute top-1 left-1/2 ml-2 rounded-full bg-river-500 px-1.5 text-[0.58rem] font-semibold text-navy-950">{{ $unreadNotifications }}</span>@endif
                </a>
            @endif
        @endforeach
    </nav>
    <button type="button" data-install hidden class="fixed right-4 bottom-20 z-30 rounded-full bg-navy-900 px-4 py-2 text-xs font-semibold text-white shadow-lg lg:bottom-6">Install app</button>
    @stack('scripts')
</body>
</html>
