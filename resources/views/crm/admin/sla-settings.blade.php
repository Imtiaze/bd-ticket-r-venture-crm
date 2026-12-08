<x-crm-layout title="Color Time Setting">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm max-w-xl">
        <h2 class="text-lg font-bold text-slate-900 mb-1">Color Time Setting (SLA Rules)</h2>
        <p class="text-xs text-slate-500 mb-5">Configure SLA aging thresholds for Pending Calls row colors and header counters.</p>

        <form method="POST" action="{{ route('crm.admin.sla-settings.update') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Yellow after (minutes) <span class="text-red-600">*</span></label>
                <input type="number" name="yellow_minutes" value="{{ old('yellow_minutes', $sla['yellow_minutes']) }}" min="1" max="1440" required class="w-full rounded-md border-slate-300 text-sm">
                @error('yellow_minutes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Red after (minutes) <span class="text-red-600">*</span></label>
                <input type="number" name="red_minutes" value="{{ old('red_minutes', $sla['red_minutes']) }}" min="2" max="2880" required class="w-full rounded-md border-slate-300 text-sm">
                @error('red_minutes') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Within / Over Hours (Pending counters) <span class="text-red-600">*</span></label>
                <input type="number" name="sla_hours" value="{{ old('sla_hours', $sla['sla_hours']) }}" min="1" max="720" required class="w-full rounded-md border-slate-300 text-sm">
                @error('sla_hours') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="pt-2">
                <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</x-crm-layout>
