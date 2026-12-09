<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Sign in to CRM</h2>
        <p class="text-xs text-slate-500 mt-1">Enter your CRM username or email and password.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form id="crm-login-form" method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Username or Email</label>
            <input
                id="email"
                type="text"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="e.g. agent1 or admin1"
                class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full rounded-xl border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" name="remember">
                <span class="ms-2 text-xs text-slate-600">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs font-medium text-blue-600 hover:text-blue-700" href="{{ route('password.request') }}">
                    Forgot password?
                </a>
            @endif
        </div>

        <button type="submit" class="cursor-pointer w-full py-2.5 px-4 bg-[#0F1E3D] hover:bg-[#192F5C] text-white text-sm font-medium rounded-xl shadow-sm transition">
            Sign In
        </button>
    </form>

    @if (app()->environment('local'))
        <div class="mt-5 pt-4 border-t border-slate-200/80">
            <div class="flex items-center justify-between mb-2.5">
                <span class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Local Quick Login</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/80">Local Only</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach ([
                    ['label' => 'Agent', 'user' => 'agent1', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200/80 hover:bg-blue-100/70'],
                    ['label' => 'Team Lead', 'user' => 'tl1', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200/80 hover:bg-indigo-100/70'],
                    ['label' => 'Backend', 'user' => 'be1', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80 hover:bg-emerald-100/70'],
                    ['label' => 'Admin', 'user' => 'admin1', 'badge' => 'bg-rose-50 text-rose-700 border-rose-200/80 hover:bg-rose-100/70'],
                    ['label' => 'Client', 'user' => 'client1', 'badge' => 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'],
                ] as $quick)
                    <button
                        type="button"
                        onclick="quickRoleLogin('{{ $quick['user'] }}')"
                        class="cursor-pointer px-2.5 py-1.5 rounded-lg border text-xs font-medium transition text-center {{ $quick['badge'] }}"
                    >
                        {{ $quick['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <script>
            function quickRoleLogin(username) {
                const form = document.getElementById('crm-login-form');
                document.getElementById('email').value = username;
                document.getElementById('password').value = 'password';
                form.submit();
            }
        </script>
    @endif
</x-guest-layout>
