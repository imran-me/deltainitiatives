{{-- Admin shell: navy sidebar + content area. <x-admin::layout title="Ideas"> --}}
@props(['title' => 'Admin'])
@php($user = auth()->user())
@php($groups = \Modules\Admin\Support\AdminNav::groupsFor($user))
@php($unreadNotifications = $user->unreadNotifications()->count())
<!DOCTYPE html>
<html lang="en" data-theme="light" class="h-full bg-[#F3F7FC]">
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
    <meta name="theme-color" content="#0A1F4E">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/workspace.js'])
</head>
<body data-admin class="h-full text-navy-900">
    <a href="#admin-main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold">Skip to content</a>

    {{-- Mobile backdrop --}}
    <div class="fixed inset-0 z-30 hidden bg-navy-950/60 lg:hidden" data-admin-backdrop></div>

    <aside data-admin-sidebar class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-navy-950 text-white transition-transform duration-300 lg:translate-x-0" aria-label="Admin navigation">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white"><x-delta-mark class="h-7 w-auto" /></span>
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
        <nav data-admin-nav class="flex-1 overflow-y-auto overscroll-contain px-3 py-5">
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
                                        <span class="rounded-full bg-river-500 px-2 py-0.5 text-[0.6875rem] font-semibold text-white tabular-nums">{{ $item['badge_value'] }}</span>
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
                <x-staff-avatar :user="$user" size="md" class="ring-2 ring-white/25" :public="! $user->hasPermission('dashboard.view')" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                    <p class="truncate text-xs text-white/50">{{ $user->roleLabel() }}</p>
                </div>
            </div>
            <a href="{{ route('admin.notifications.index') }}" class="mt-3 flex items-center justify-between rounded-lg px-3 py-2 text-xs text-white/70 ring-1 ring-white/15 hover:bg-white/5 hover:text-white"><span class="inline-flex items-center gap-1.5"><x-icon name="bell" class="size-3.5" /> Alerts</span>@if($unreadNotifications)<span class="rounded-full bg-river-500 px-2 py-0.5 text-[0.6875rem] font-semibold text-white tabular-nums">{{ $unreadNotifications }}</span>@endif</a>
            <button type="button" data-install hidden class="mt-2 w-full rounded-lg bg-white/10 px-3 py-2 text-xs font-semibold text-white hover:bg-white/15">Install app</button>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <a href="{{ route('admin.profile.edit') }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs text-white/70 ring-1 ring-white/15 hover:bg-white/5 hover:text-white"><x-icon name="user" class="size-3.5" /> Profile</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs text-white/70 ring-1 ring-white/15 hover:bg-white/5 hover:text-white"><x-icon name="log-out" class="size-3.5" /> Sign out</button>
                </form>
            </div>
        </div>
    </aside>
    {{-- Keep the menu where it was, before first paint, once the whole sidebar (footer too) has its real height; move it only if the active item is out of view. --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            var nav = document.querySelector('[data-admin-nav]'), key = 'admin-nav-scroll';
            try { nav.scrollTop = Number(sessionStorage.getItem(key)) || 0; } catch (e) {}
            var active = nav.querySelector('[aria-current="page"]');
            if (active) {
                var a = active.getBoundingClientRect(), n = nav.getBoundingClientRect();
                if (a.top < n.top + 8 || a.bottom > n.bottom - 8) nav.scrollTop += a.top - n.top - (nav.clientHeight - a.height) / 2;
            }
            window.addEventListener('pagehide', function () { try { sessionStorage.setItem(key, nav.scrollTop); } catch (e) {} });
        })();
    </script>

    <div class="lg:pl-72">
        {{-- Mobile top bar --}}
        <div class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-navy-100 bg-white/95 px-4 backdrop-blur lg:hidden">
            <button type="button" class="-ml-1 inline-flex size-11 items-center justify-center rounded-lg text-navy-700 hover:bg-navy-50" data-admin-sidebar-toggle aria-expanded="false" aria-label="Open navigation">
                <x-icon name="menu" class="size-6" />
            </button>
            <span class="flex items-center gap-2 text-sm font-semibold"><x-delta-mark class="h-6 w-auto" lines="#0A1F4E" /> Admin</span>
            <a href="{{ route('admin.notifications.index') }}" class="relative grid size-11 place-items-center" aria-label="Alerts"><x-icon name="bell" class="size-6 text-navy-700" />@if($unreadNotifications)<span class="absolute top-0 right-0 rounded-full bg-river-500 px-1.5 text-[0.6875rem] font-semibold text-white">{{ $unreadNotifications }}</span>@endif</a>
        </div>

        <main id="admin-main" tabindex="-1" class="mx-auto max-w-7xl px-4 py-8 pb-36 outline-none sm:px-6 lg:px-10 lg:py-10 lg:pb-28">
            <x-flash @class(['mb-6' => ! request()->routeIs('admin.messages.*'), 'fixed inset-x-4 top-20 z-50 mx-auto max-w-md shadow-lg lg:top-4' => request()->routeIs('admin.messages.*')]) />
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
                    @if($route === 'admin.notifications.index' && $unreadNotifications)<span class="absolute top-1 left-1/2 ml-2 rounded-full bg-river-500 px-1.5 text-[0.6875rem] font-semibold text-white">{{ $unreadNotifications }}</span>@endif
                </a>
            @endif
        @endforeach
    </nav>
    

    {{-- EON-style floating Messaging panel (every admin page) --}}
    @if(auth()->user()?->can('messages.use') && ! request()->routeIs('admin.messages.*'))
        <div id="msg-widget" data-feed="{{ route('admin.messages.widget') }}" data-dm="{{ route('admin.messages.dm', ['user' => 0]) }}" data-me="{{ auth()->id() }}"
             data-edit="{{ route('admin.messages.update', ['message' => 0]) }}" data-delete="{{ route('admin.messages.destroy', ['message' => 0]) }}" data-full="{{ route('admin.messages.index') }}">
            <button type="button" data-mw-toggle class="{{ request()->routeIs('admin.spaces.show') ? 'max-lg:hidden' : '' }} fixed bottom-20 right-4 z-[60] grid size-14 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-blue-600 text-white shadow-xl shadow-indigo-900/30 transition hover:scale-105 lg:bottom-6 lg:right-6" aria-label="Messaging">
                <svg class="size-6" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.5 2 2 6.1 2 11.2c0 2.9 1.5 5.5 3.8 7.2V22l3.4-1.9c.9.3 1.8.4 2.8.4 5.5 0 10-4.1 10-9.2S17.5 2 12 2Zm1 12.4-2.6-2.7-5 2.7 5.5-5.8 2.6 2.7 4.9-2.7-5.4 5.8Z"/></svg>
                <span data-mw-badge class="absolute -right-0.5 -top-0.5 hidden min-w-5 rounded-full bg-red-600 px-1.5 text-center text-[11px] font-bold leading-5 text-white ring-2 ring-white"></span>
            </button>
            <section data-mw-panel class="fixed bottom-36 right-4 z-[60] hidden h-[min(560px,calc(100dvh-10rem))] w-[min(22rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200 transition-[width] lg:bottom-24 lg:right-6" aria-label="Messaging">
                <header class="flex items-center gap-2 bg-gradient-to-r from-indigo-600 to-blue-600 py-1 pr-1 pl-4 text-white">
                    <button type="button" data-mw-back class="-ml-3 hidden rounded p-3.5 hover:bg-white/15" aria-label="Back"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg></button>
                    <span data-mw-title class="flex-1 truncate text-sm font-semibold">Messaging</span>
                    <a href="{{ route('admin.messages.index') }}" data-mw-open-full class="rounded p-3.5 hover:bg-white/15" title="Open full Messenger" aria-label="Open full Messenger"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg></a>
                    <button type="button" data-mw-toggle class="rounded p-3.5 hover:bg-white/15" aria-label="Close"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
                </header>
                {{-- List --}}
                <div data-mw-list class="flex min-h-0 flex-1 flex-col">
                    <div class="space-y-2 border-b border-slate-100 p-3">
                        <input type="search" data-mw-search placeholder="Search staff…" aria-label="Search staff" class="min-h-11 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-base outline-none focus:border-indigo-600 focus:bg-white focus:ring-2 focus:ring-indigo-600 md:text-sm">
                        <div class="flex gap-1 text-xs font-semibold" role="group" aria-label="Show">
                            @foreach(['all' => 'All', 'online' => 'Online', 'offline' => 'Offline', 'groups' => 'Groups'] as $k => $l)
                                <button type="button" data-mw-tab="{{ $k }}" aria-pressed="{{ $k === 'all' ? 'true' : 'false' }}" class="min-h-11 min-w-11 rounded-md border border-slate-200 px-2.5 py-1 text-slate-600 hover:bg-slate-50 aria-pressed:border-indigo-600 aria-pressed:bg-indigo-600 aria-pressed:text-white">{{ $l }}</button>
                            @endforeach
                        </div>
                    </div>
                    <ul data-mw-items class="flex-1 overflow-y-auto py-1" role="list"><li class="px-4 py-8 text-center text-xs text-slate-600">Loading…</li></ul>
                </div>
                {{-- Conversation --}}
                <div data-mw-chat class="hidden min-h-0 flex-1 flex-col">
                    <div data-mw-log class="flex-1 overflow-y-auto bg-slate-50 px-3 py-3"></div>
                    <form data-mw-form class="flex items-end gap-2 border-t border-slate-200 p-2.5">
                        <label class="relative grid size-11 shrink-0 cursor-pointer place-items-center rounded-full text-indigo-600 focus-within:ring-2 focus-within:ring-indigo-600 hover:bg-slate-100" title="Attach">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21 11-8.5 8.5a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 7"/></svg>
                            <input type="file" name="file" class="sr-only" aria-label="Attach a file">
                        </label>
                        <textarea name="body" rows="1" maxlength="4000" placeholder="Type a message…" class="max-h-28 min-h-11 min-w-0 flex-1 resize-none rounded-2xl bg-slate-100 px-3.5 py-2 text-base outline-none focus:ring-2 focus:ring-indigo-600 md:text-sm" aria-label="Message"></textarea>
                        <button class="grid size-11 shrink-0 place-items-center rounded-full bg-indigo-600 text-white hover:bg-indigo-700" aria-label="Send"><svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M3.4 20.4 21 12 3.4 3.6 3.4 10l12.6 2-12.6 2z"/></svg></button>
                    </form>
                </div>
            </section>
        </div>
    @endif
    @stack('scripts')
</body>
</html>
