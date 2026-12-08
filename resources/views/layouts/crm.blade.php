<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'bdtickets Call Center CRM' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex flex-col" x-data="crmShell()">
    @php
        $user = auth()->user();
        $role = $user->primaryRoleName();
        $allowedMenus = $user->allowedMenus();
        $menuLabels = \App\Models\RoleMenu::ALL_MENUS;
        $implementedRoutes = [
            'entry' => 'crm.entry',
            'admin' => 'crm.admin.users',
        ];
    @endphp

    <!-- Top Header -->
    <header class="bg-slate-900 text-white px-5 py-2.5 flex flex-wrap items-center justify-between gap-3 shadow">
        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <span class="bg-red-600 text-white font-extrabold text-lg px-3 py-1 rounded tracking-tight">bdtickets</span>
                <span class="text-xs font-medium text-slate-300 hidden sm:inline">Call Center CRM</span>
            </a>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            @if($role === 'Agent')
                <button
                    type="button"
                    @click="toggleOnline()"
                    :class="isOnline ? 'bg-emerald-700 hover:bg-emerald-600' : 'bg-slate-600 hover:bg-slate-500'"
                    class="text-xs font-semibold px-3 py-1.5 rounded-md text-white transition flex items-center gap-1.5"
                    x-text="isOnline ? '● Online - You are Active' : '○ Offline - click to go Online'"
                ></button>
            @endif

            <!-- User Dropdown -->
            <div class="relative" x-data="{ open: false }">
                <button
                    type="button"
                    @click="open = !open"
                    @click.outside="open = false"
                    class="text-sm font-semibold px-2.5 py-1.5 rounded hover:bg-slate-800 flex items-center gap-1.5"
                >
                    <span>Hello, {{ $user->name }} ({{ $role }})</span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div
                    x-show="open"
                    x-cloak
                    class="absolute right-0 mt-1 w-48 bg-slate-800 border border-slate-700 rounded-md shadow-lg py-1 z-40"
                >
                    <button
                        type="button"
                        @click="open = false; pwModal = true"
                        class="w-full text-left px-4 py-2 text-sm text-slate-100 hover:bg-slate-700"
                    >
                        Change Password
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-2 text-sm text-rose-300 hover:bg-slate-700">
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation Bar -->
    <nav class="bg-slate-800 text-slate-100 px-4 flex flex-wrap items-center border-b border-slate-700">
        @foreach($allowedMenus as $menuKey)
            @if($menuKey === 'admin')
                <div class="relative" x-data="{ open: false }">
                    <button
                        type="button"
                        @click="open = !open"
                        @click.outside="open = false"
                        class="px-4 py-3 text-sm font-semibold transition flex items-center gap-1 {{ request()->routeIs('crm.admin.*') ? 'bg-slate-900 text-amber-400' : 'hover:bg-slate-700 text-slate-200' }}"
                    >
                        <span>Administrative Setup</span>
                        <span class="text-xs">&#9662;</span>
                    </button>
                    <div
                        x-show="open"
                        x-cloak
                        class="absolute left-0 top-full w-56 bg-slate-800 border border-slate-700 shadow-xl z-40 py-1"
                    >
                        <a href="{{ route('crm.admin.users') }}" class="block px-4 py-2.5 text-sm hover:bg-slate-900 hover:text-amber-400 {{ request()->routeIs('crm.admin.users') ? 'text-amber-400 bg-slate-900' : '' }}">User Management</a>
                        <a href="{{ route('crm.admin.groups') }}" class="block px-4 py-2.5 text-sm hover:bg-slate-900 hover:text-amber-400 {{ request()->routeIs('crm.admin.groups') ? 'text-amber-400 bg-slate-900' : '' }}">User Group Management</a>
                        <a href="{{ route('crm.admin.service-types') }}" class="block px-4 py-2.5 text-sm hover:bg-slate-900 hover:text-amber-400 {{ request()->routeIs('crm.admin.service-types') ? 'text-amber-400 bg-slate-900' : '' }}">Service Type</a>
                        <a href="{{ route('crm.admin.categories') }}" class="block px-4 py-2.5 text-sm hover:bg-slate-900 hover:text-amber-400 {{ request()->routeIs('crm.admin.categories') ? 'text-amber-400 bg-slate-900' : '' }}">Call Category</a>
                        <a href="{{ route('crm.admin.reasons') }}" class="block px-4 py-2.5 text-sm hover:bg-slate-900 hover:text-amber-400 {{ request()->routeIs('crm.admin.reasons') ? 'text-amber-400 bg-slate-900' : '' }}">Call Reason</a>
                        <a href="{{ route('crm.admin.fcr-reasons') }}" class="block px-4 py-2.5 text-sm hover:bg-slate-900 hover:text-amber-400 {{ request()->routeIs('crm.admin.fcr-reasons') ? 'text-amber-400 bg-slate-900' : '' }}">FCR Down Reason</a>
                        <a href="{{ route('crm.admin.sla-settings') }}" class="block px-4 py-2.5 text-sm hover:bg-slate-900 hover:text-amber-400 {{ request()->routeIs('crm.admin.sla-settings') ? 'text-amber-400 bg-slate-900' : '' }}">Color Time Setting</a>
                    </div>
                </div>
            @elseif(isset($implementedRoutes[$menuKey]))
                <a
                    href="{{ route($implementedRoutes[$menuKey]) }}"
                    class="px-4 py-3 text-sm font-semibold transition {{ request()->routeIs($implementedRoutes[$menuKey]) ? 'bg-slate-900 text-amber-400' : 'hover:bg-slate-700 text-slate-200' }}"
                >
                    {{ $menuLabels[$menuKey] ?? $menuKey }}
                </a>
            @else
                <span
                    title="Scheduled for upcoming Phase"
                    class="px-4 py-3 text-sm font-medium text-slate-400 cursor-not-allowed select-none"
                >
                    {{ $menuLabels[$menuKey] ?? $menuKey }}
                </span>
            @endif
        @endforeach
    </nav>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-5 space-y-5">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-300 text-emerald-800 px-4 py-3 rounded-lg text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-lg text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        {{ $slot }}
    </main>

    <!-- Change Password Modal -->
    <div
        x-show="pwModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="pwModal = false"
    >
        <div class="bg-white rounded-xl shadow-xl border border-slate-200 w-full max-w-md p-6" @click.outside="pwModal = false">
            <h3 class="text-lg font-bold text-slate-900 mb-4">Change Password</h3>
            <form @submit.prevent="submitPassword()" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Old Password <span class="text-red-600">*</span></label>
                    <input type="password" x-model="pw.current_password" required class="w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">New Password <span class="text-red-600">*</span></label>
                    <input type="password" x-model="pw.password" required minlength="6" class="w-full rounded-md border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password <span class="text-red-600">*</span></label>
                    <input type="password" x-model="pw.password_confirmation" required minlength="6" class="w-full rounded-md border-slate-300 text-sm">
                </div>
                <p x-show="pwError" x-text="pwError" class="text-xs text-red-600 font-medium"></p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="pwModal = false" class="px-4 py-2 text-sm font-semibold rounded-md border border-slate-300 bg-white hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold rounded-md bg-amber-600 hover:bg-amber-700 text-white">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Global Toast -->
    <div
        x-show="toast.show"
        x-cloak
        x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-[60] px-5 py-2.5 rounded-lg shadow-lg text-sm font-semibold text-white"
        :class="toast.type === 'error' ? 'bg-red-600' : 'bg-slate-900'"
        x-text="toast.message"
    ></div>

    <script>
        function crmShell() {
            return {
                isOnline: @json((bool) $user->is_online),
                pwModal: false,
                pwError: '',
                pw: { current_password: '', password: '', password_confirmation: '' },
                toast: { show: false, message: '', type: 'info', timer: null },

                init() {
                    window.crmToast = (msg, type = 'info') => {
                        clearTimeout(this.toast.timer);
                        this.toast.message = msg;
                        this.toast.type = type;
                        this.toast.show = true;
                        this.toast.timer = setTimeout(() => { this.toast.show = false; }, 3000);
                    };

                    @if($role === 'Agent')
                    setInterval(() => {
                        if (this.isOnline) {
                            fetch(@json(route('crm.presence.heartbeat')), {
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
                    const res = await fetch(@json(route('crm.presence.toggle')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.isOnline = data.is_online;
                        window.crmToast(this.isOnline ? 'You are now Online' : 'You are now Offline');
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
