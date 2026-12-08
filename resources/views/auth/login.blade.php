<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Sign in to CRM</h2>
        <p class="text-xs text-slate-500 mt-1">Enter your CRM username or email and password.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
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

        <button type="submit" class="w-full py-2.5 px-4 bg-[#0F1E3D] hover:bg-[#192F5C] text-white text-sm font-bold rounded-xl shadow-sm transition">
            Sign In
        </button>
    </form>
</x-guest-layout>
