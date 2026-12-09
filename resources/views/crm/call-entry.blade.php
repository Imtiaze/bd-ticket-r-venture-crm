<x-crm-layout title="Call Entry">
    <div x-data="callEntryApp()" class="space-y-5">
        <!-- Success Banner -->
        <div x-show="successBanner" x-cloak class="bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 px-5 py-3.5 rounded-2xl flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </span>
                <div>
                    <p class="text-sm font-medium" x-text="successBanner"></p>
                    <p class="text-xs text-emerald-700">The case has been logged and audited. Ready for the next call.</p>
                </div>
            </div>
            <button type="button" @click="successBanner = ''" class="text-emerald-700 hover:text-emerald-900 text-xs font-medium px-3 py-1.5 rounded-lg hover:bg-emerald-100">Dismiss</button>
        </div>

        <!-- Step 1: Customer Lookup Bar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-medium text-slate-900">1. Customer Lookup</h2>
                        <p class="text-[11px] text-slate-500">Search by 11-digit MSISDN or Ticket ID to auto-fill details &amp; load history</p>
                    </div>
                </div>
                <template x-if="historyMeta.total > 0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-800 text-xs font-normal">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        <span x-text="(form.customer_name || 'Customer') + ' · ' + historyMeta.total + ' past case(s)'"></span>
                    </span>
                </template>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-5 relative">
                    <label class="block text-[11px] font-normal uppercase tracking-wider text-slate-500 mb-1">MSISDN / Account Number</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        </span>
                        <input
                            type="text"
                            x-model="lookup.msisdn"
                            @keydown.enter.prevent="runLookup(1)"
                            inputmode="numeric"
                            placeholder="017XXXXXXXX"
                            class="w-full pl-10 rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm font-normal focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>
                </div>
                <div class="md:col-span-5 relative">
                    <label class="block text-[11px] font-normal uppercase tracking-wider text-slate-500 mb-1">Ticket ID</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                        </span>
                        <input
                            type="text"
                            x-model="lookup.ticket_id"
                            @keydown.enter.prevent="runLookup(1)"
                            placeholder="e.g. BT-10482"
                            class="w-full pl-10 rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white text-sm font-normal focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>
                </div>
                <div class="md:col-span-2">
                    <button
                        type="button"
                        @click="runLookup(1)"
                        :disabled="lookingUp"
                        class="w-full py-2.5 px-4 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 disabled:opacity-60 text-white text-sm font-medium rounded-xl shadow-sm transition flex items-center justify-center gap-2"
                    >
                        <span x-text="lookingUp ? 'Searching...' : 'Enter'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Step 2: 2-Column Workspace (Form + Live Ticket Preview) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- Left 8 Cols: Structured Call Entry Form -->
            <form @submit.prevent="submitCall()" class="xl:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <!-- Header -->
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">2. Call Details</h2>
                            <p class="text-[11px] text-slate-500">One-click pill selectors for fast call logging</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="resetAll()"
                        class="px-3.5 py-1.5 border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 dark:text-slate-300 text-xs font-normal rounded-lg transition"
                    >
                        Reset Form
                    </button>
                </div>

                <div class="p-6 space-y-6">
                    <!-- Group A: Customer & Service -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 text-[11px] font-medium uppercase tracking-wider text-slate-400">
                            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-[10px]">A</span>
                            <span>Customer &amp; Service</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Service Type <span class="text-rose-600">*</span></label>
                                <x-ui.select
                                    id="f_service_type_id"
                                    model="form.service_type_id"
                                    placeholder="Select Service Type"
                                    :options="$serviceTypes->map(fn($st) => ['value' => $st->id, 'label' => $st->name])"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Customer Name</label>
                                <input type="text" x-model="form.customer_name" placeholder="Auto-filled or enter name" class="w-full h-9 rounded-xl border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Account MSISDN</label>
                                <input type="text" x-model="form.account_msisdn" inputmode="numeric" placeholder="01XXXXXXXXX" class="w-full h-9 rounded-xl border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-100">

                    <!-- Group B: Call Classification (Interactive Pills) -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 text-[11px] font-medium uppercase tracking-wider text-slate-400">
                            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-[10px]">B</span>
                            <span>Classification</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Call Type Pills -->
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Call Type <span class="text-rose-600">*</span></label>
                                <div id="f_call_type" class="grid grid-cols-3 gap-1.5 p-1 bg-slate-100 rounded-xl">
                                    @foreach($callTypes as $ct)
                                        <button
                                            type="button"
                                            @click="form.call_type = '{{ $ct }}'; onTypeOrReasonChange()"
                                            :class="form.call_type === '{{ $ct }}' ? 'bg-white text-slate-900 dark:text-white shadow-sm font-medium' : 'text-slate-600 hover:text-slate-900 dark:hover:text-white font-normal'"
                                            class="py-2 px-2 rounded-lg text-xs transition text-center truncate"
                                        >
                                            {{ $ct === 'Query Management' ? 'Query Mgmt' : $ct }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Call Reason Pills -->
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Call Reason <span class="text-rose-600">*</span></label>
                                <div id="f_call_reason_id" class="grid grid-cols-3 gap-1.5 p-1 bg-slate-100 rounded-xl">
                                    @foreach($callReasons as $cr)
                                        <button
                                            type="button"
                                            @click="form.call_reason_id = '{{ $cr->id }}'; onTypeOrReasonChange()"
                                            :class="String(form.call_reason_id) === '{{ $cr->id }}' ? 'bg-white text-slate-900 dark:text-white shadow-sm font-medium' : 'text-slate-600 hover:text-slate-900 dark:hover:text-white font-normal'"
                                            class="py-2 px-2 rounded-lg text-xs transition text-center"
                                        >
                                            {{ $cr->name }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Conditional Channel Pills + Searchable Category + Operator -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                            <div x-show="form.call_type === 'Query Management'" x-cloak>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Channel <span class="text-rose-600">*</span></label>
                                <div id="f_channel" class="grid grid-cols-2 gap-1.5 p-1 bg-blue-50/70 border border-blue-100 rounded-xl">
                                    @foreach($channels as $ch)
                                        <button
                                            type="button"
                                            @click="form.channel = '{{ $ch }}'"
                                            :class="form.channel === '{{ $ch }}' ? 'bg-blue-600 text-white shadow-sm font-medium' : 'text-blue-800 hover:bg-blue-100/60 font-medium'"
                                            class="py-2 px-2 rounded-lg text-xs transition"
                                        >
                                            {{ $ch }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Searchable Dependent Category -->
                            <div class="relative" :class="form.call_type === 'Query Management' ? '' : 'md:col-span-2'" @click.outside="catOpen = false">
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Category <span class="text-rose-600">*</span></label>
                                <button
                                    type="button"
                                    id="f_category_id"
                                    @click="catOpen = !catOpen"
                                    class="w-full h-9 flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-white px-3 text-sm font-normal text-left focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition"
                                >
                                    <span :class="selectedCategoryName() ? 'text-slate-900 font-normal' : 'text-slate-400/80 dark:text-slate-600 font-light'" x-text="selectedCategoryName() || 'Select or search Category...'"></span>
                                    <svg :class="catOpen ? 'rotate-180 text-slate-600' : 'text-slate-400'" class="w-4 h-4 shrink-0 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div
                                    x-show="catOpen"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-100"
                                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-75"
                                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                    class="absolute z-40 left-0 right-0 mt-1.5 bg-white border border-slate-200/90 rounded-xl shadow-xl p-1.5"
                                >
                                    <input
                                        type="text"
                                        x-model="catSearch"
                                        placeholder="Type to filter categories..."
                                        class="w-full rounded-lg border-slate-200 text-xs mb-1.5 focus:border-blue-500 focus:ring-blue-500"
                                    >
                                    <div class="max-h-48 overflow-y-auto space-y-0.5">
                                        <template x-for="cat in filteredCategories()" :key="cat.id">
                                            <button
                                                type="button"
                                                @click="pickCategory(cat)"
                                                :class="String(form.category_id) === String(cat.id) ? 'bg-slate-100 text-slate-900 font-medium' : 'text-slate-700 hover:bg-slate-50 font-medium'"
                                                class="w-full flex items-center justify-between gap-2 text-left px-3 py-2 text-xs rounded-lg transition"
                                            >
                                                <span x-text="cat.name"></span>
                                                <span class="flex items-center gap-1.5 shrink-0">
                                                    <span x-show="!form.call_type || !form.call_reason_id" class="text-[10px] text-slate-400" x-text="cat.call_type + ' · ' + cat.call_reason_name"></span>
                                                    <svg x-show="String(form.category_id) === String(cat.id)" class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                </span>
                                            </button>
                                        </template>
                                        <div x-show="filteredCategories().length === 0" class="px-3 py-2.5 text-xs text-slate-400 text-center">No matching categories</div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Operator Name</label>
                                <input type="text" x-model="form.operator_name" placeholder="e.g. Euro Coach, Hanif" class="w-full h-9 rounded-xl border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-100">

                    <!-- Group C: Customer Profile & Resolution -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 text-[11px] font-medium uppercase tracking-wider text-slate-400">
                            <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center text-[10px]">C</span>
                            <span>Resolution &amp; Customer Sentiment</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Gender Pills -->
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Gender <span class="text-rose-600">*</span></label>
                                <div id="f_gender" class="grid grid-cols-3 gap-1.5 p-1 bg-slate-100 rounded-xl">
                                    @foreach($genders as $g)
                                        <button
                                            type="button"
                                            @click="form.gender = '{{ $g }}'"
                                            :class="form.gender === '{{ $g }}' ? 'bg-white text-slate-900 dark:text-white shadow-sm font-medium' : 'text-slate-600 hover:text-slate-900 dark:hover:text-white font-normal'"
                                            class="py-2 px-2 rounded-lg text-xs transition"
                                        >
                                            {{ $g }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Customer Mood Pills -->
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Customer's Mood <span class="text-rose-600">*</span></label>
                                <div id="f_mood" class="grid grid-cols-4 gap-1.5 p-1 bg-slate-100 rounded-xl">
                                    @php
                                        $moodEmoji = ['Happy' => '😊', 'Neutral' => '😐', 'Annoyed' => '😕', 'Angry' => '😠'];
                                    @endphp
                                    @foreach($moods as $m)
                                        <button
                                            type="button"
                                            @click="form.mood = '{{ $m }}'"
                                            :class="form.mood === '{{ $m }}' ? 'bg-white text-slate-900 dark:text-white shadow-sm font-medium ring-1 ring-slate-200 dark:ring-slate-700' : 'text-slate-600 hover:text-slate-900 dark:hover:text-white font-normal'"
                                            class="py-2 px-1.5 rounded-lg text-xs transition flex items-center justify-center gap-1"
                                        >
                                            <span>{{ $moodEmoji[$m] ?? '' }}</span>
                                            <span>{{ $m }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- FCR Pills -->
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">First Call Resolution (FCR) <span class="text-rose-600">*</span></label>
                                <div id="f_fcr" class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        @click="form.fcr = 'Yes'; form.fcr_down_reason_id = ''"
                                        :class="form.fcr === 'Yes' ? 'bg-emerald-50 border-emerald-500 text-emerald-800 ring-1 ring-emerald-500' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                                        class="py-2.5 px-3 rounded-xl border text-xs font-medium transition flex items-center justify-center gap-1.5"
                                    >
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span>Yes (Resolved on Call)</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="form.fcr = 'No'"
                                        :class="form.fcr === 'No' ? 'bg-amber-50 border-amber-500 text-amber-800 ring-1 ring-amber-500' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                                        class="py-2.5 px-3 rounded-xl border text-xs font-medium transition flex items-center justify-center gap-1.5"
                                    >
                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                        <span>No (FCR Down)</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Resolution Status Cards -->
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Case Status <span class="text-rose-600">*</span></label>
                                <div id="f_status" class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        @click="form.status = 'Solved'"
                                        :class="form.status === 'Solved' ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                                        class="py-2.5 px-3 rounded-xl border text-xs font-medium transition"
                                    >
                                        ✓ Solved
                                    </button>
                                    <button
                                        type="button"
                                        @click="form.status = 'Not Solved'"
                                        :class="form.status === 'Not Solved' ? 'bg-rose-600 border-rose-600 text-white shadow-sm' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                                        class="py-2.5 px-3 rounded-xl border text-xs font-medium transition"
                                    >
                                        ! Not Solved (Pending)
                                    </button>
                                </div>
                            </div>

                            <!-- Conditional FCR Down Reason -->
                            <div x-show="form.fcr === 'No'" x-cloak class="md:col-span-2">
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">FCR Down Reason <span class="text-rose-600">*</span></label>
                                <x-ui.select
                                    id="f_fcr_down_reason_id"
                                    model="form.fcr_down_reason_id"
                                    placeholder="Select FCR Down Reason"
                                    triggerClass="border-amber-300 bg-amber-50/40"
                                    :options="$fcrDownReasons->map(fn($fdr) => ['value' => $fdr->id, 'label' => $fdr->name])"
                                />
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-100">

                    <!-- Group D: Remarks & Attachments -->
                    <div class="space-y-3">
                        <label class="block text-xs font-normal text-slate-700">
                            Remarks / Comments
                            <span x-show="form.status === 'Not Solved'" class="text-rose-600">*</span>
                        </label>
                        <textarea
                            id="f_remark"
                            x-model="form.remark"
                            @paste="handlePaste($event, formFiles)"
                            rows="3"
                            placeholder="Write call summary or instructions for Backend (you can press Ctrl+V to paste screenshots)..."
                            class="w-full rounded-xl border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:border-blue-500 focus:ring-blue-500"
                        ></textarea>

                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-xs font-normal text-slate-700 shadow-2xs transition">
                                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                    <span>Attach Files</span>
                                    <input type="file" multiple class="hidden" @change="addFiles($event, formFiles)">
                                </label>
                                <span class="text-[11px] text-slate-400">Max 25MB · Image, PDF, Word, Excel, Audio, Video</span>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(file, idx) in formFiles" :key="idx">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-800 text-xs font-normal">
                                        <span x-text="file.name"></span>
                                        <button type="button" @click="formFiles.splice(idx, 1)" class="text-rose-600 font-medium hover:text-rose-800">&times;</button>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="px-8 py-3 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 disabled:opacity-50 text-white text-sm font-medium rounded-xl shadow-sm transition flex items-center gap-2"
                        >
                            <span x-text="submitting ? 'Submitting Call...' : 'Submit Call'"></span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Right 4 Cols: Live Entry Summary Card -->
            <div class="xl:col-span-4 space-y-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                        <span class="text-xs font-normal uppercase tracking-wider text-slate-600">Live Ticket Preview</span>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-normal"
                            :class="form.status === 'Solved' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' : (form.status === 'Not Solved' ? 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300' : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300')"
                            x-text="form.status || 'Draft'"
                        ></span>
                    </div>

                    <div class="p-5 space-y-2.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">MSISDN</span>
                            <span class="font-mono font-normal text-slate-900" x-text="lookup.msisdn || form.account_msisdn || '—'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Ticket ID</span>
                            <span class="font-mono font-normal text-slate-900" x-text="lookup.ticket_id || '—'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Customer</span>
                            <span class="font-normal text-slate-900 text-right" x-text="form.customer_name || '—'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Call Type</span>
                            <span class="font-normal text-slate-900" x-text="(form.call_type || '—') + (form.channel ? ' · ' + form.channel : '')"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Category</span>
                            <span class="font-normal text-slate-900 text-right" x-text="selectedCategoryName() || '—'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">FCR / Mood</span>
                            <span class="font-normal text-slate-900" x-text="(form.fcr || '—') + ' / ' + (form.mood || '—')"></span>
                        </div>
                    </div>
                </div>

                <!-- Quick Workflow Tip Card -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-2.5">
                    <h3 class="text-xs font-medium uppercase tracking-wider text-slate-500">Agent Workflow</h3>
                    <ul class="text-xs text-slate-600 space-y-2">
                        <li class="flex items-start gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 mt-1.5 shrink-0"></span>
                            <span><span class="font-normal">Not Solved</span> cases route immediately to the Backend queue with SLA tracking.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mt-1.5 shrink-0"></span>
                            <span><span class="font-normal">Reopen</span> any Solved or Closed case directly from Customer History below.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mt-1.5 shrink-0"></span>
                            <span>Paste screenshots anytime with <kbd class="px-1.5 py-0.5 bg-slate-100 border rounded text-[10px]">Ctrl+V</kbd> in Remarks.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Customer History Grid -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-medium text-slate-900">Customer History</h2>
                <span x-show="historyMeta.total > 0" class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold" x-text="historyMeta.total + ' record(s)'"></span>
            </div>

            <div x-show="history.length === 0" class="px-6 py-10 text-center text-sm text-slate-400">
                No Data Found — run a lookup by MSISDN or Ticket ID above.
            </div>

            <div x-show="history.length > 0" x-cloak class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-normal">SL</th>
                            <th class="px-4 py-3 text-left font-normal cursor-pointer hover:text-slate-800" @click="sortBy('created_at')">Date Time</th>
                            <th class="px-4 py-3 text-left font-normal cursor-pointer hover:text-slate-800" @click="sortBy('case_number')">Ticket No</th>
                            <th class="px-4 py-3 text-left font-normal">MSISDN</th>
                            <th class="px-4 py-3 text-left font-normal">Customer</th>
                            <th class="px-4 py-3 text-left font-normal">Call Reason</th>
                            <th class="px-4 py-3 text-left font-normal">Remarks</th>
                            <th class="px-4 py-3 text-left font-normal">Status</th>
                            <th class="px-4 py-3 text-right font-normal">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, i) in history" :key="row.id">
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-4 py-3 text-slate-500" x-text="(historyMeta.current_page - 1) * 20 + i + 1"></td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600 text-xs" x-text="row.created_at_dhaka"></td>
                                <td class="px-4 py-3 font-mono font-medium text-slate-900" x-text="row.case_number"></td>
                                <td class="px-4 py-3 text-slate-700" x-text="row.msisdn"></td>
                                <td class="px-4 py-3 font-medium text-slate-800" x-text="row.customer_name || '-'"></td>
                                <td class="px-4 py-3 text-slate-600" x-text="row.call_reason"></td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-xs text-slate-600 text-xs" x-text="row.remark"></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-normal" :class="statusBadgeClass(row.status)" x-text="row.status"></span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button" @click="openCase(row.id)" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-normal rounded-lg transition">
                                        View / Update
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <div x-show="historyMeta.last_page > 1" class="px-5 py-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" :disabled="historyMeta.current_page <= 1" @click="runLookup(historyMeta.current_page - 1)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-medium disabled:opacity-40 hover:bg-slate-50">Prev</button>
                    <span class="text-xs text-slate-600 font-normal" x-text="'Page ' + historyMeta.current_page + ' of ' + historyMeta.last_page"></span>
                    <button type="button" :disabled="historyMeta.current_page >= historyMeta.last_page" @click="runLookup(historyMeta.current_page + 1)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold disabled:opacity-40 hover:bg-slate-50">Next</button>
                </div>
            </div>
        </div>

        <!-- Case View & Update Modal -->
        <div x-show="modalCase" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] overflow-y-auto" x-if="modalCase">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 sticky top-0 z-10">
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-lg font-medium font-mono text-slate-900" x-text="modalCase.case_number"></h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-normal" :class="statusBadgeClass(modalCase.display_status)" x-text="modalCase.display_status"></span>
                        <span x-show="modalCase.is_urgent" class="px-2.5 py-0.5 rounded-full text-xs font-normal bg-rose-600 text-white">URGENT</span>
                    </div>
                    <button type="button" @click="modalCase = null" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg hover:bg-slate-200/60">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm bg-slate-50 p-4 rounded-xl border border-slate-200/80">
                        <div class="space-y-1">
                            <p><span class="text-slate-500">Ticket ID:</span> <strong class="text-slate-900" x-text="modalCase.ticket_id || '-'"></span></p>
                            <p><span class="text-slate-500">MSISDN:</span> <strong class="text-slate-900" x-text="modalCase.msisdn"></span></p>
                            <p><span class="text-slate-500">Customer:</span> <strong class="text-slate-900" x-text="modalCase.customer_name || '-'"></span></p>
                        </div>
                        <div class="space-y-1">
                            <p><span class="text-slate-500">Service:</span> <strong class="text-slate-900" x-text="modalCase.service_type"></span></p>
                            <p><span class="text-slate-500">Type:</span> <strong class="text-slate-900" x-text="modalCase.call_type + (modalCase.channel ? ' / ' + modalCase.channel : '')"></span></p>
                            <p><span class="text-slate-500">Reason / Category:</span> <strong class="text-slate-900" x-text="modalCase.call_reason + ' / ' + modalCase.category"></span></p>
                            <p><span class="text-slate-500">Operator:</span> <strong class="text-slate-900" x-text="modalCase.operator_name || '-'"></span></p>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-medium uppercase tracking-wider text-slate-500 mb-2.5">Case Track &amp; Remarks</h4>
                        <div class="max-h-64 overflow-y-auto space-y-2.5 pr-1">
                            <template x-for="log in modalLogs" :key="log.id">
                                <div class="border border-slate-200 rounded-xl p-3.5 bg-white flex flex-col sm:flex-row sm:justify-between gap-2 shadow-2xs">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                                            <span class="text-xs font-normal text-slate-900" x-text="log.action"></span>
                                        </div>
                                        <div class="text-sm text-slate-700 whitespace-pre-wrap pl-4" x-text="log.remark"></div>
                                        <div x-show="log.attachments && log.attachments.length" class="flex flex-wrap gap-2 pt-1 pl-4">
                                            <template x-for="att in log.attachments" :key="att.id">
                                                <a :href="att.url" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs text-blue-700 font-medium" x-text="att.name"></a>
                                            </template>
                                        </div>
                                    </div>
                                    <div class="text-xs text-slate-500 sm:text-right shrink-0">
                                        <div class="font-normal text-slate-700" x-text="log.user_name + ' (' + log.user_role + ')'"></div>
                                        <div x-text="log.created_at_dhaka"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    @if(auth()->user()->primaryRoleName() === 'Agent')
                    <div x-show="modalCase.status !== 'Review'" class="border border-blue-200/80 bg-blue-50/40 rounded-xl p-4 space-y-3">
                        <h4 class="text-xs font-medium uppercase tracking-wider text-blue-900">Update Entry Details (optional correction)</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">Service Type</label>
                                <select x-model="modalEdit.service_type_id" class="w-full rounded-lg border-slate-200 text-xs">
                                    @foreach($serviceTypes as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">Call Type</label>
                                <select x-model="modalEdit.call_type" @change="modalEdit.category_id = ''" class="w-full rounded-lg border-slate-200 text-xs">
                                    @foreach($callTypes as $ct) <option value="{{ $ct }}">{{ $ct }}</option> @endforeach
                                </select>
                            </div>
                            <div x-show="modalEdit.call_type === 'Query Management'">
                                <label class="block font-normal text-slate-700 mb-1">Channel</label>
                                <select x-model="modalEdit.channel" class="w-full rounded-lg border-slate-200 text-xs">
                                    <option value="">Select</option>
                                    @foreach($channels as $ch) <option value="{{ $ch }}">{{ $ch }}</option> @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">Call Reason</label>
                                <select x-model="modalEdit.call_reason_id" @change="modalEdit.category_id = ''" class="w-full rounded-lg border-slate-200 text-xs">
                                    @foreach($callReasons as $cr) <option value="{{ $cr->id }}">{{ $cr->name }}</option> @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">Category</label>
                                <select x-model="modalEdit.category_id" class="w-full rounded-lg border-slate-200 text-xs">
                                    <option value="">Select Category</option>
                                    <template x-for="cat in modalCategories()" :key="cat.id">
                                        <option :value="String(cat.id)" x-text="cat.name"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">FCR</label>
                                <select x-model="modalEdit.fcr" class="w-full rounded-lg border-slate-200 text-xs">
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>
                            <div x-show="modalEdit.fcr === 'No'">
                                <label class="block font-normal text-slate-700 mb-1">FCR Down Reason</label>
                                <select x-model="modalEdit.fcr_down_reason_id" class="w-full rounded-lg border-slate-200 text-xs">
                                    <option value="">Select</option>
                                    @foreach($fcrDownReasons as $fdr) <option value="{{ $fdr->id }}">{{ $fdr->name }}</option> @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">Gender</label>
                                <select x-model="modalEdit.gender" class="w-full rounded-lg border-slate-200 text-xs">
                                    @foreach($genders as $g) <option value="{{ $g }}">{{ $g }}</option> @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">Customer's Mood</label>
                                <select x-model="modalEdit.mood" class="w-full rounded-lg border-slate-200 text-xs">
                                    @foreach($moods as $m) <option value="{{ $m }}">{{ $m }}</option> @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-normal text-slate-700 mb-1">Operator Name</label>
                                <input type="text" x-model="modalEdit.operator_name" class="w-full rounded-lg border-slate-200 text-xs">
                            </div>
                        </div>
                    </div>
                    @endif

                    <div>
                        <label class="block text-xs font-normal text-slate-700 mb-1.5">Note / Remark <span class="text-rose-600">*</span></label>
                        <textarea
                            x-model="modalNote"
                            @paste="handlePaste($event, modalFiles)"
                            rows="3"
                            placeholder="Type your remark here (you can paste an image), then click an action below"
                            class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500"
                        ></textarea>
                        <div class="mt-2 flex flex-wrap items-center gap-2.5">
                            <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-dashed border-slate-300 bg-slate-50 hover:bg-slate-100 text-xs font-normal text-slate-700">
                                <span>Attach Files</span>
                                <input type="file" multiple class="hidden" @change="addFiles($event, modalFiles)">
                            </label>
                            <template x-for="(file, idx) in modalFiles" :key="idx">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-blue-800 text-xs">
                                    <span x-text="file.name"></span>
                                    <button type="button" @click="modalFiles.splice(idx, 1)" class="text-rose-600 font-medium">&times;</button>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-200">
                        <div class="flex flex-wrap gap-2">
                            <template x-if="modalCase.is_open">
                                <button type="button" @click="actOnCase('mark_solved')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-xl shadow-sm transition">Mark Solved</button>
                            </template>
                            <template x-if="modalCase.is_open">
                                <button type="button" @click="actOnCase('send_to_backend')" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-medium rounded-xl shadow-sm transition">Send to Backend</button>
                            </template>
                            <template x-if="modalCase.is_open && !modalCase.is_urgent">
                                <button type="button" @click="actOnCase('escalate_urgent')" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium rounded-xl shadow-sm transition">Escalate (Urgent)</button>
                            </template>
                            <template x-if="modalCase.can_reopen">
                                <button type="button" @click="actOnCase('reopen')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-xl shadow-sm transition">Reopen</button>
                            </template>
                        </div>
                        <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium rounded-xl">
                            Close window
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function callEntryApp() {
            const allCats = {{ Js::from($categories->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'call_type' => $c->call_type,
                'call_reason_id' => $c->call_reason_id,
                'call_reason_name' => $c->callReason?->name ?? '',
            ])->values()) }};

            const blankForm = () => ({
                customer_name: '',
                account_msisdn: '',
                service_type_id: '',
                call_type: '',
                channel: '',
                call_reason_id: '',
                category_id: '',
                fcr: '',
                fcr_down_reason_id: '',
                gender: '',
                mood: '',
                operator_name: '',
                status: '',
                remark: '',
            });

            return {
                allCats,
                lookup: { msisdn: '', ticket_id: '' },
                lookingUp: false,
                form: blankForm(),
                formFiles: [],
                catOpen: false,
                catSearch: '',
                submitting: false,
                successBanner: '',
                history: [],
                historyMeta: { current_page: 1, last_page: 1, total: 0 },
                sortCol: 'created_at',
                sortDir: 'desc',

                modalCase: null,
                modalLogs: [],
                modalNote: '',
                modalFiles: [],
                modalEdit: {},

                statusBadgeClass(status) {
                    const map = {
                        'Solved': 'bg-emerald-100 text-emerald-800',
                        'Closed': 'bg-slate-200 text-slate-800',
                        'Not Solved': 'bg-rose-100 text-rose-800',
                        'Ongoing': 'bg-amber-100 text-amber-800',
                        'Feedback': 'bg-blue-100 text-blue-800',
                        'Assigned': 'bg-sky-100 text-sky-800',
                        'Review': 'bg-violet-100 text-violet-800',
                    };
                    return map[status] || 'bg-slate-100 text-slate-700';
                },

                onTypeOrReasonChange() {
                    if (this.form.call_type !== 'Query Management') {
                        this.form.channel = '';
                    }
                    const valid = this.filteredCategories().some(c => String(c.id) === String(this.form.category_id));
                    if (!valid) this.form.category_id = '';
                },

                pickCategory(cat) {
                    this.form.category_id = String(cat.id);
                    if (!this.form.call_type) this.form.call_type = cat.call_type;
                    if (!this.form.call_reason_id) this.form.call_reason_id = String(cat.call_reason_id);
                    this.catOpen = false;
                    this.catSearch = '';
                },

                filteredCategories() {
                    const q = this.catSearch.trim().toLowerCase();
                    return this.allCats.filter(c =>
                        (!this.form.call_type || c.call_type === this.form.call_type) &&
                        (!this.form.call_reason_id || String(c.call_reason_id) === String(this.form.call_reason_id)) &&
                        (!q || c.name.toLowerCase().includes(q))
                    );
                },

                modalCategories() {
                    return this.allCats.filter(c =>
                        c.call_type === this.modalEdit.call_type &&
                        String(c.call_reason_id) === String(this.modalEdit.call_reason_id)
                    );
                },

                selectedCategoryName() {
                    const found = this.allCats.find(c => String(c.id) === String(this.form.category_id));
                    return found ? found.name : '';
                },

                addFiles(event, targetList) {
                    for (const file of event.target.files) {
                        if (file.size > 25 * 1024 * 1024) {
                            window.crmToast(`${file.name} exceeds 25MB limit`, 'error');
                            continue;
                        }
                        targetList.push(file);
                    }
                    event.target.value = '';
                },

                handlePaste(event, targetList) {
                    const items = event.clipboardData?.items || [];
                    for (const item of items) {
                        if (item.type.startsWith('image/')) {
                            const file = item.getAsFile();
                            if (file) {
                                const named = new File([file], `pasted-${Date.now()}.png`, { type: file.type });
                                targetList.push(named);
                                window.crmToast('Screenshot attached from clipboard');
                            }
                        }
                    }
                },

                sortBy(col) {
                    if (this.sortCol === col) {
                        this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
                    } else {
                        this.sortCol = col;
                        this.sortDir = 'desc';
                    }
                    this.runLookup(1);
                },

                async runLookup(page = 1) {
                    if (!this.lookup.msisdn.trim() && !this.lookup.ticket_id.trim()) {
                        window.crmToast('Please, Enter MSISDN or Ticket ID!', 'error');
                        return;
                    }
                    this.lookingUp = true;
                    const params = new URLSearchParams({
                        msisdn: this.lookup.msisdn.trim(),
                        ticket_id: this.lookup.ticket_id.trim(),
                        sort_by: this.sortCol,
                        sort_dir: this.sortDir,
                        page,
                    });
                    const res = await fetch(@json(route('crm.entry.lookup')) + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json' }
                    });
                    this.lookingUp = false;
                    const data = await res.json();
                    if (!res.ok) {
                        window.crmToast(data.message || 'Lookup failed', 'error');
                        return;
                    }
                    this.history = data.data;
                    this.historyMeta = data.meta;
                    if (data.prefill) {
                        this.form.customer_name = data.prefill.customer_name || '';
                        this.form.account_msisdn = data.prefill.account_msisdn || '';
                    }
                },

                async submitCall() {
                    const msisdn = this.lookup.msisdn.trim() || this.form.account_msisdn.trim();
                    const ticketId = this.lookup.ticket_id.trim();
                    if (!msisdn && !ticketId) {
                        window.crmToast('Please, Enter MSISDN or Ticket ID!', 'error');
                        return;
                    }

                    const required = [
                        ['service_type_id', 'Service Type'],
                        ['call_type', 'Call Type'],
                        ...(this.form.call_type === 'Query Management' ? [['channel', 'Channel']] : []),
                        ['call_reason_id', 'Call Reason'],
                        ['category_id', 'Category'],
                        ['fcr', 'FCR'],
                        ...(this.form.fcr === 'No' ? [['fcr_down_reason_id', 'FCR Down Reason']] : []),
                        ['gender', 'Gender'],
                        ['mood', "Customer's Mood"],
                        ['status', 'Status'],
                        ...(this.form.status === 'Not Solved' ? [['remark', 'Remarks / Comments']] : []),
                    ];

                    for (const [key, label] of required) {
                        if (!String(this.form[key] || '').trim()) {
                            window.crmToast(`Please, Select ${label}!`, 'error');
                            document.getElementById('f_' + key)?.focus();
                            return;
                        }
                    }

                    this.submitting = true;
                    const fd = new FormData();
                    fd.append('msisdn', this.lookup.msisdn.trim());
                    fd.append('ticket_id', ticketId);
                    for (const [k, val] of Object.entries(this.form)) {
                        if (val !== '') fd.append(k, val);
                    }
                    this.formFiles.forEach(f => fd.append('attachments[]', f));

                    const res = await fetch(@json(route('crm.entry.store')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: fd
                    });
                    const data = await res.json();
                    this.submitting = false;

                    if (!res.ok) {
                        const err = data.message || Object.values(data.errors || {}).flat()[0] || 'Validation failed';
                        window.crmToast(err, 'error');
                        return;
                    }

                    this.successBanner = data.message;
                    this.form = blankForm();
                    this.formFiles = [];
                    this.lookup = { msisdn: '', ticket_id: '' };
                    this.history = [];
                    this.historyMeta = { current_page: 1, last_page: 1, total: 0 };
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                resetAll() {
                    this.form = blankForm();
                    this.formFiles = [];
                    this.lookup = { msisdn: '', ticket_id: '' };
                    this.history = [];
                    this.historyMeta = { current_page: 1, last_page: 1, total: 0 };
                },

                async openCase(id) {
                    const res = await fetch(`/crm/cases/${id}`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return window.crmToast('Failed to load case', 'error');
                    const data = await res.json();
                    this.modalCase = data.case;
                    this.modalLogs = data.logs;
                    this.modalNote = '';
                    this.modalFiles = [];
                    this.modalEdit = {
                        service_type_id: String(data.case.service_type_id),
                        call_type: data.case.call_type,
                        channel: data.case.channel || '',
                        call_reason_id: String(data.case.call_reason_id),
                        category_id: String(data.case.category_id),
                        fcr: data.case.fcr,
                        fcr_down_reason_id: data.case.fcr_down_reason_id ? String(data.case.fcr_down_reason_id) : '',
                        gender: data.case.gender,
                        mood: data.case.mood,
                        operator_name: data.case.operator_name || '',
                    };
                },

                async actOnCase(action) {
                    if (!this.modalNote.trim()) {
                        window.crmToast('Please type a note / remark first', 'error');
                        return;
                    }

                    const fd = new FormData();
                    fd.append('action', action);
                    fd.append('remark', this.modalNote.trim());
                    fd.append('version', this.modalCase.version);

                    if (this.modalEdit.service_type_id) {
                        for (const [k, val] of Object.entries(this.modalEdit)) {
                            if (val !== '') fd.append(k, val);
                        }
                    }
                    this.modalFiles.forEach(f => fd.append('attachments[]', f));

                    const res = await fetch(`/crm/cases/${this.modalCase.id}/act`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: fd
                    });
                    const data = await res.json();

                    if (!res.ok) {
                        window.crmToast(data.message || 'Action failed', 'error');
                        if (res.status === 409) {
                            await this.openCase(this.modalCase.id);
                        }
                        return;
                    }

                    window.crmToast(data.message);
                    if (action === 'escalate_urgent') {
                        await this.openCase(this.modalCase.id);
                    } else {
                        this.modalCase = null;
                    }
                    if (this.lookup.msisdn.trim() || this.lookup.ticket_id.trim()) {
                        await this.runLookup(this.historyMeta.current_page);
                    }
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
