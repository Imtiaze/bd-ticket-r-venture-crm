<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'bdtickets Call Center CRM' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600&display=swap" rel="stylesheet" />
    <script>
        (function () {
            const saved = localStorage.getItem('crm_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="font-sans font-normal bg-[#F4F6FA] dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased min-h-screen flex transition-colors duration-150" x-data="crmShell()">
    @php
        $user = auth()->user();
        $role = $user->primaryRoleName();
        $allowedMenus = $user->allowedMenus();
        $menuLabels = \App\Models\RoleMenu::ALL_MENUS;
        $implementedRoutes = [
            'live' => 'crm.live',
            'entry' => 'crm.entry',
            'pending' => 'crm.pending',
            'feedback' => 'crm.feedback',
            'assign' => 'crm.assign',
            'review' => 'crm.review',
            'buscancel' => 'crm.buscancel',
            'bcassigned' => 'crm.bcassigned',
            'bcreport' => 'crm.bcreport',
            'notice' => 'crm.notice',
            'adash' => 'crm.adash',
            'report' => 'crm.report',
            'dcr' => 'crm.dcr',
            'ctrack' => 'crm.ctrack',
            'admin' => 'crm.admin.users',
        ];

        $menuBadges = [
            'feedback' => \App\Models\CrmCase::where('status', \App\Models\CrmCase::STATUS_SOLVED)->count(),
            'assign' => \App\Models\CrmCase::where('status', \App\Models\CrmCase::STATUS_ASSIGNED)
                ->when($role === 'Agent', fn ($q) => $q->where('assigned_to', $user->id))
                ->count(),
            'review' => \App\Models\CrmCase::where('status', \App\Models\CrmCase::STATUS_REVIEW)->count()
                + \App\Models\BusCancelTicket::where('status', \App\Models\BusCancelTicket::STATUS_RESOLVED)->count(),
            'buscancel' => \App\Models\BusCancelTicket::where('status', \App\Models\BusCancelTicket::STATUS_NEW)->count(),
            'bcassigned' => \App\Models\BusCancelTicket::where('status', \App\Models\BusCancelTicket::STATUS_ONGOING)
                ->when($role === 'Agent', fn ($q) => $q->where('assigned_to', $user->id))
                ->count(),
            'notice' => $role === 'Agent'
                ? \App\Models\Notice::all()->filter(fn ($n) => $n->isVisibleToAgents() && ! $n->acknowledgements()->where('user_id', $user->id)->whereNotNull('acknowledged_at')->exists())->count()
                : 0,
        ];
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->take(2)
            ->implode('');

        $menuIcons = [
            'live' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
            'entry' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
            'pending' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
            'review' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
            'feedback' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
            'assign' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
            'buscancel' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
            'bcassigned' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
            'notice' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
            'adash' => 'M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
            'report' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            'dcr' => 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z',
            'bcreport' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            'ctrack' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
        ];
    @endphp

    <!-- Mobile Sidebar Backdrop -->
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition.opacity.duration.150ms
        @click="sidebarOpen = false"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden"
    ></div>

    <!-- Left Sidebar -->
    <aside
        :class="[
            sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            sidebarCollapsed ? 'lg:w-[74px]' : 'lg:w-64'
        ]"
        class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 shrink-0 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 flex flex-col transition-all duration-200 ease-out border-r border-slate-200/80 dark:border-slate-800 shadow-xs"
    >
        <!-- Brand + Collapse Toggle -->
        <div :class="sidebarCollapsed ? 'justify-center px-2' : 'justify-between px-4'" class="h-16 flex items-center border-b border-slate-200/80 dark:border-slate-800">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                <span class="bg-[#E11D48] text-white font-medium text-sm w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-sm">bd</span>
                <div x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms class="leading-tight whitespace-nowrap">
                    <div class="text-sm font-medium text-slate-900 dark:text-white tracking-tight">bdtickets</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-normal">Call Center CRM</div>
                </div>
            </a>

            <button
                x-show="!sidebarCollapsed"
                type="button"
                @click="toggleCollapse()"
                title="Collapse sidebar"
                class="hidden lg:flex items-center justify-center w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                </svg>
            </button>

            <button type="button" @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-700 dark:hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Menu List -->
        <div class="flex-1 overflow-y-auto px-2.5 py-4 space-y-1">
            <div x-show="!sidebarCollapsed" class="px-3 pb-1.5 text-[10px] font-medium uppercase tracking-wider text-slate-400 dark:text-slate-500">Workspace</div>

            @foreach($allowedMenus as $menuKey)
                @if($menuKey === 'admin')
                    <div class="pt-3 mt-3 border-t border-slate-200/80 dark:border-slate-800" x-data="{ adminOpen: {{ request()->routeIs('crm.admin.*') ? 'true' : 'false' }} }">
                        <div x-show="!sidebarCollapsed" class="px-3 pb-1.5 text-[10px] font-medium uppercase tracking-wider text-slate-400 dark:text-slate-500">Administration</div>
                        <button
                            type="button"
                            @click="sidebarCollapsed ? (toggleCollapse(), adminOpen = true) : (adminOpen = !adminOpen)"
                            title="Administrative Setup"
                            :class="sidebarCollapsed ? 'justify-center px-0' : 'justify-between px-3'"
                            class="w-full flex items-center py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('crm.admin.*') ? 'bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white' }}"
                        >
                            <span class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 {{ request()->routeIs('crm.admin.*') ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">Administrative Setup</span>
                            </span>
                            <svg x-show="!sidebarCollapsed" :class="adminOpen ? 'rotate-180' : ''" class="w-4 h-4 text-slate-400 transition-transform duration-150 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div
                            x-show="adminOpen && !sidebarCollapsed"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="mt-1 ml-4 pl-3 border-l border-slate-200 dark:border-slate-800 space-y-0.5"
                        >
                            <a href="{{ route('crm.admin.users') }}" class="block px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('crm.admin.users') ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}">User Management</a>
                            <a href="{{ route('crm.admin.groups') }}" class="block px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('crm.admin.groups') ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}">User Group Matrix</a>
                            <a href="{{ route('crm.admin.service-types') }}" class="block px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('crm.admin.service-types') ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}">Service Type</a>
                            <a href="{{ route('crm.admin.categories') }}" class="block px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('crm.admin.categories') ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}">Call Category</a>
                            <a href="{{ route('crm.admin.reasons') }}" class="block px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('crm.admin.reasons') ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}">Call Reason</a>
                            <a href="{{ route('crm.admin.fcr-reasons') }}" class="block px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('crm.admin.fcr-reasons') ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}">FCR Down Reason</a>
                            <a href="{{ route('crm.admin.sla-settings') }}" class="block px-3 py-2 rounded-lg text-xs transition {{ request()->routeIs('crm.admin.sla-settings') ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}">Color Time Setting</a>
                        </div>
                    </div>
                @elseif(isset($implementedRoutes[$menuKey]))
                    @php $badgeCount = $menuBadges[$menuKey] ?? 0; @endphp
                    <a
                        href="{{ route($implementedRoutes[$menuKey]) }}"
                        title="{{ $menuLabels[$menuKey] ?? $menuKey }}"
                        :class="sidebarCollapsed ? 'justify-center px-0' : 'justify-between px-3'"
                        class="flex items-center py-2.5 rounded-xl text-sm transition {{ request()->routeIs($implementedRoutes[$menuKey]) ? 'bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-400 font-semibold shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100/70 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-white font-medium' }}"
                    >
                        <span class="flex items-center gap-2.5 overflow-hidden">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs($implementedRoutes[$menuKey]) ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $menuIcons[$menuKey] ?? 'M4 6h16M4 12h16M4 18h16' }}"/>
                            </svg>
                            <span x-show="!sidebarCollapsed" class="whitespace-nowrap truncate">{{ $menuLabels[$menuKey] ?? $menuKey }}</span>
                        </span>
                        @if($badgeCount > 0)
                            <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-normal shrink-0">{{ $badgeCount }}</span>
                        @endif
                    </a>
                @else
                    <div
                        title="{{ ($menuLabels[$menuKey] ?? $menuKey) }} (Upcoming Phase)"
                        :class="sidebarCollapsed ? 'justify-center px-0' : 'justify-between px-3'"
                        class="flex items-center py-2 rounded-xl text-sm text-slate-400 dark:text-slate-500 cursor-not-allowed select-none"
                    >
                        <span class="flex items-center gap-2.5 overflow-hidden">
                            <svg class="w-4 h-4 shrink-0 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $menuIcons[$menuKey] ?? 'M4 6h16M4 12h16M4 18h16' }}"/>
                            </svg>
                            <span x-show="!sidebarCollapsed" class="whitespace-nowrap truncate">{{ $menuLabels[$menuKey] ?? $menuKey }}</span>
                        </span>
                        <span x-show="!sidebarCollapsed" class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-normal shrink-0">Soon</span>
                    </div>
                @endif
            @endforeach
        </div>

        <!-- Sidebar Footer -->
        <div class="p-3 border-t border-slate-200/80 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/80">
            <div x-show="!sidebarCollapsed" class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 px-1">
                <span>Role: <span class="font-medium text-slate-800 dark:text-slate-200">{{ $role }}</span></span>
                <span class="text-[10px] text-slate-400 dark:text-slate-500">Asia/Dhaka</span>
            </div>
            <div x-show="sidebarCollapsed" class="flex justify-center">
                <span title="Role: {{ $role }}" class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-800 text-[10px] font-normal text-slate-700 dark:text-slate-300">{{ mb_substr($role, 0, 2) }}</span>
            </div>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="sticky top-0 z-30 h-16 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xs border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-4 transition-colors duration-150">
            <div class="flex items-center gap-3">
                <button
                    x-show="sidebarCollapsed"
                    x-cloak
                    type="button"
                    @click="toggleCollapse()"
                    title="Expand sidebar"
                    class="hidden lg:flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                >
                    <svg class="w-4 h-4 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                    </svg>
                </button>
                <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <h1 class="text-base sm:text-lg font-medium text-slate-900 dark:text-white leading-tight">{{ $title ?? 'Dashboard' }}</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 hidden sm:block">bdtickets Call Center Operations</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @if($role === 'Agent')
                    <button
                        type="button"
                        @click="toggleOnline()"
                        :class="isOnline ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-500/30 hover:bg-emerald-100' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'"
                        class="cursor-pointer border px-3 py-1.5 rounded-full text-xs font-medium transition flex items-center gap-2"
                    >
                        <span class="w-2 h-2 rounded-full" :class="isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
                        <span x-text="isOnline ? 'Online · Active' : 'Offline · Go Online'"></span>
                    </button>
                @endif

                <!-- Theme Toggle Button -->
                <button
                    type="button"
                    @click="toggleTheme()"
                    :title="darkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                    class="w-9 h-9 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-amber-400 flex items-center justify-center transition"
                >
                    <svg x-show="!darkMode" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <svg x-show="darkMode" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </button>

                <!-- User Profile Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button
                        type="button"
                        @click="open = !open"
                        @click.outside="open = false"
                        class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 transition"
                    >
                        <span class="w-7 h-7 rounded-full bg-[#0F1E3D] dark:bg-blue-600 text-white text-xs font-normal flex items-center justify-center">{{ $initials ?: 'U' }}</span>
                        <span class="text-xs font-normal text-slate-700 dark:text-slate-200 hidden sm:inline">{{ $user->name }}</span>
                        <svg :class="open ? 'rotate-180' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                        class="absolute right-0 mt-2 w-52 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl py-1.5 z-40"
                    >
                        <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800">
                            <p class="text-xs font-medium text-slate-900 dark:text-white">{{ $user->name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $user->username }} · {{ $role }}</p>
                        </div>
                        <button
                            type="button"
                            @click="open = false; pwModal = true"
                            class="w-full text-left px-4 py-2 text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800"
                        >
                            Change Password
                        </button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10">
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-4 sm:p-6 max-w-[1440px] w-full mx-auto space-y-5">
            @if(session('success'))
                <div class="bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-rose-800 dark:text-rose-300 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <!-- Change Password Modal -->
    <div
        x-show="pwModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
        @keydown.escape.window="pwModal = false"
    >
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 w-full max-w-md p-6" @click.outside="pwModal = false">
            <h3 class="text-base font-medium text-slate-900 dark:text-white mb-1">Change Password</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Update your CRM account password.</p>
            <form @submit.prevent="submitPassword()" class="space-y-3">
                <div>
                    <label class="block text-xs font-normal text-slate-700 dark:text-slate-300 mb-1">Old Password <span class="text-rose-600">*</span></label>
                    <input type="password" x-model="pw.current_password" required class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-normal text-slate-700 dark:text-slate-300 mb-1">New Password <span class="text-rose-600">*</span></label>
                    <input type="password" x-model="pw.password" required minlength="6" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-normal text-slate-700 dark:text-slate-300 mb-1">Confirm Password <span class="text-rose-600">*</span></label>
                    <input type="password" x-model="pw.password_confirmation" required minlength="6" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <p x-show="pwError" x-text="pwError" class="text-xs text-rose-600 font-medium"></p>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" @click="pwModal = false" class="px-4 py-2 text-xs font-medium rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-xs font-medium rounded-xl bg-blue-600 hover:bg-blue-700 text-white">Save Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Global Toast -->
    <div
        x-show="toast.show"
        x-cloak
        x-transition
        class="fixed bottom-5 right-5 z-[60] px-4 py-3 rounded-xl shadow-xl text-xs font-semibold text-white flex items-center gap-2"
        :class="toast.type === 'error' ? 'bg-rose-600' : 'bg-slate-900 dark:bg-slate-800 dark:border dark:border-slate-700'"
    >
        <span class="w-2 h-2 rounded-full" :class="toast.type === 'error' ? 'bg-white' : 'bg-emerald-400'"></span>
        <span x-text="toast.message"></span>
    </div>

    <script>
        function crmShell() {
            return {
                sidebarOpen: false,
                sidebarCollapsed: localStorage.getItem('crm_sidebar_collapsed') === '1',
                darkMode: document.documentElement.classList.contains('dark'),
                isOnline: @json((bool) $user->is_online),
                pwModal: false,
                pwError: '',
                pw: { current_password: '', password: '', password_confirmation: '' },
                toast: { show: false, message: '', type: 'info', timer: null },

                toggleTheme() {
                    this.darkMode = !this.darkMode;
                    document.documentElement.classList.toggle('dark', this.darkMode);
                    localStorage.setItem('crm_theme', this.darkMode ? 'dark' : 'light');
                },

                toggleCollapse() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    localStorage.setItem('crm_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
                },

                init() {
                    window.crmToast = (msg, type = 'info') => {
                        clearTimeout(this.toast.timer);
                        this.toast.message = msg;
                        this.toast.type = type;
                        this.toast.show = true;
                        this.toast.timer = setTimeout(() => { this.toast.show = false; }, 3200);
                    };

                    @if($role === 'Agent')
                    setInterval(() => {
                        if (this.isOnline) {
                            fetch(@json(route('crm.presence.heartbeat', [], false)), {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                    'Accept': 'application/json'
                                }
                            });
                        }
                    }, 120000);
                    @endif
                },

                async toggleOnline() {
                    try {
                        const res = await fetch(@json(route('crm.presence.toggle', [], false)), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) {
                            const err = await res.json().catch(() => ({}));
                            window.crmToast(err.message || 'Unable to update online status', 'error');
                            return;
                        }
                        const data = await res.json();
                        this.isOnline = data.is_online;
                        window.crmToast(this.isOnline ? 'You are now Online' : 'You are now Offline');
                        window.dispatchEvent(new CustomEvent('crm:presence-changed', { detail: { is_online: this.isOnline } }));
                    } catch (e) {
                        window.crmToast('Network error updating online status', 'error');
                    }
                },

                async submitPassword() {
                    this.pwError = '';
                    const res = await fetch(@json(route('crm.password.update')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.pw)
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        this.pwError = data.message || Object.values(data.errors || {}).flat()[0] || 'Failed to update password.';
                        return;
                    }
                    this.pwModal = false;
                    this.pw = { current_password: '', password: '', password_confirmation: '' };
                    window.crmToast(data.message);
                }
            };
        }
    </script>
    @stack('scripts')
</body>
</html>
