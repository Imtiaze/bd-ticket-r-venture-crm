<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>bdtickets Call Center CRM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-slate-800 antialiased bg-gradient-to-br from-[#0F1E3D] via-[#162B54] to-[#0B152C] min-h-screen flex flex-col justify-center items-center p-4">
    <div class="w-full max-w-md space-y-6">
        <div class="text-center">
            <a href="/" class="inline-flex items-center gap-3">
                <span class="bg-[#E11D48] text-white font-extrabold text-xl px-3.5 py-1.5 rounded-xl shadow-lg">bdtickets</span>
                <span class="text-white font-semibold text-lg tracking-tight">Call Center CRM</span>
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl border border-white/10 p-7 sm:p-8">
            {{ $slot }}
        </div>

        <p class="text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} bdtickets · Call Center Operations Portal
        </p>
    </div>
</body>
</html>
