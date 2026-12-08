<x-crm-layout title="Color Time Setting">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm max-w-xl">
        <h2 class="text-base font-bold text-slate-900 mb-1">Color Time Setting (SLA Rules)</h2>
        <p class="text-xs text-slate-500 mb-5">Configure SLA aging thresholds for Pending Calls row colors and header counters.</p>

        <form method="POST" action="{{ route('crm.admin.sla-settings.update') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Yellow after (minutes) <span class="text-rose-600">*</span></label>
                <input type="number" name="yellow_minutes" value="{{ old('yellow_minutes', $sla['yellow_minutes']) }}" min="1" max="1440" required class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('yellow_minutes') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Red after (minutes) <span class="text-rose-600">*</span></label>
                <input type="number" name="red_minutes" value="{{ old('red_minutes', $sla['red_minutes']) }}" min="2" max="2880" required class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('red_minutes') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Within / Over Hours (Pending counters) <span class="text-rose-600">*</span></label>
                <input type="number" name="sla_hours" value="{{ old('sla_hours', $sla['sla_hours']) }}" min="1" max="720" required class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                @error('sla_hours') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="pt-2">
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</x-crm-layout>
