@props([
    'id' => null,
    'model',
    'placeholder' => 'Select...',
    'options' => [],
    'triggerClass' => '',
])

<div
    x-data="{
        open: false,
        options: {{ Js::from(collect($options)->map(fn($o) => ['value' => (string) $o['value'], 'label' => $o['label']])->values()) }},
        selectedLabel() {
            const val = String({{ $model }} ?? '');
            const found = this.options.find(o => o.value === val);
            return found ? found.label : '';
        }
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative"
>
    <button
        type="button"
        @if($id) id="{{ $id }}" @endif
        @click="open = !open"
        class="cursor-pointer w-full h-9 flex items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900 hover:bg-white dark:hover:bg-slate-800 px-3 text-sm font-normal text-left focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition {{ $triggerClass }}"
    >
        <span class="truncate" :class="selectedLabel() ? 'text-slate-900 dark:text-slate-100 font-normal' : 'text-slate-400/80 dark:text-slate-600 font-light'" x-text="selectedLabel() || {{ Js::from($placeholder) }}"></span>
        <svg :class="open ? 'rotate-180 text-slate-600 dark:text-slate-300' : 'text-slate-400'" class="w-4 h-4 shrink-0 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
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
        class="absolute z-40 left-0 right-0 mt-1.5 bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-700 rounded-xl shadow-xl p-1.5 max-h-60 overflow-y-auto"
    >
        <template x-for="opt in options" :key="opt.value">
            <button
                type="button"
                @click="{{ $model }} = opt.value; open = false"
                :class="String({{ $model }} ?? '') === opt.value ? 'bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-white font-medium' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/60 font-normal'"
                class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs text-left transition"
            >
                <span x-text="opt.label"></span>
                <svg
                    x-show="String({{ $model }} ?? '') === opt.value"
                    class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
            </button>
        </template>
    </div>
</div>
