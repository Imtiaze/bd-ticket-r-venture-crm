<x-crm-layout title="Pending Calls (Not Solved)">
    <div x-data="pendingCallsApp()" class="space-y-5">
        <!-- Urgent Escalation Banner (TL, Admin, Backend) -->
        <template x-if="urgentBanners.length > 0">
            <div class="bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 rounded-2xl p-4 space-y-2.5 shadow-sm">
                <div class="flex items-center gap-2 text-rose-800 dark:text-rose-200 text-xs font-medium uppercase tracking-wider">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-600 animate-ping"></span>
                    <span>Urgent Escalation Alert</span>
                </div>
                <div class="space-y-2">
                    <template x-for="u in urgentBanners" :key="u.id">
                        <div class="bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-900 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="text-xs space-y-0.5">
                                <div class="font-medium text-slate-900">
                                    <span class="font-mono text-rose-600" x-text="u.case_number"></span>
                                    <span class="text-slate-500 font-normal" x-text="' · MSISDN: ' + u.msisdn + (u.ticket_id ? ' · Ticket: ' + u.ticket_id : '')"></span>
                                </div>
                                <div class="text-slate-600" x-text="u.urgent_reason"></div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="openCase(u.id)" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium rounded-lg">Open</button>
                                <button type="button" @click="ackUrgent(u.id)" class="px-3 py-1.5 border border-slate-200 bg-white hover:bg-slate-50 text-xs font-medium rounded-lg">Acknowledge</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <!-- Clickable Header SLA Counters -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <button
                type="button"
                @click="setAgeFilter('')"
                :class="filters.age_filter === '' ? 'ring-2 ring-amber-500' : ''"
                class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-4 text-left transition hover:shadow-sm"
            >
                <div class="text-xs font-semibold text-amber-800 dark:text-amber-300">Total Pending</div>
                <div class="text-3xl font-semibold text-amber-900 dark:text-amber-200 mt-1" x-text="counters.total_pending">0</div>
            </button>

            <button
                type="button"
                @click="setAgeFilter(filters.age_filter === 'within' ? '' : 'within')"
                :class="filters.age_filter === 'within' ? 'ring-2 ring-emerald-500' : ''"
                class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl p-4 text-left transition hover:shadow-sm"
            >
                <div class="text-xs font-semibold text-emerald-800 dark:text-emerald-300" x-text="'Within ' + counters.sla_hours + ' Hours'">Within 24 Hours</div>
                <div class="text-3xl font-semibold text-emerald-900 dark:text-emerald-200 mt-1" x-text="counters.within_hours">0</div>
            </button>

            <button
                type="button"
                @click="setAgeFilter(filters.age_filter === 'over' ? '' : 'over')"
                :class="filters.age_filter === 'over' ? 'ring-2 ring-rose-500' : ''"
                class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 rounded-2xl p-4 text-left transition hover:shadow-sm"
            >
                <div class="text-xs font-semibold text-rose-800 dark:text-rose-300" x-text="'Over ' + counters.sla_hours + ' Hours'">Over 24 Hours</div>
                <div class="text-3xl font-semibold text-rose-900 dark:text-rose-200 mt-1" x-text="counters.over_hours">0</div>
            </button>
        </div>

        <!-- Persistent Filters Bar -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-4 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <!-- Multi-Select Service Type -->
                <div class="md:col-span-3 relative" @click.outside="svcOpen = false">
                    <label class="block text-xs font-normal text-slate-600 dark:text-slate-400 mb-1.5 truncate">Service Type (Multi-select)</label>
                    <button
                        type="button"
                        @click="svcOpen = !svcOpen"
                        class="cursor-pointer w-full h-9 flex items-center justify-between gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900 hover:bg-white dark:hover:bg-slate-800 px-3 text-sm text-left transition"
                    >
                        <span class="truncate text-slate-700 font-normal" x-text="serviceFilterLabel()"></span>
                        <svg :class="svcOpen ? 'rotate-180' : ''" class="w-4 h-4 text-slate-400 transition-transform duration-150 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div
                        x-show="svcOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        class="absolute z-30 left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl p-2 space-y-1"
                    >
                        @foreach($serviceTypes as $st)
                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer text-xs font-normal text-slate-700">
                                <input
                                    type="checkbox"
                                    value="{{ $st->id }}"
                                    :checked="filters.service_type_ids.includes('{{ $st->id }}')"
                                    @change="toggleService('{{ $st->id }}')"
                                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                >
                                <span>{{ $st->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Status Select -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-normal text-slate-600 dark:text-slate-400 mb-1.5 truncate">Status</label>
                    <x-ui.select
                        model="filters.status"
                        placeholder="All (Not Solved + Ongoing)"
                        :options="[
                            ['value' => '', 'label' => 'All (Not Solved + Ongoing)'],
                            ['value' => 'Not Solved', 'label' => 'Not Solved'],
                            ['value' => 'Ongoing', 'label' => 'Ongoing'],
                        ]"
                    />
                </div>

                <!-- Search -->
                <div class="md:col-span-5">
                    <label class="block text-xs font-normal text-slate-600 dark:text-slate-400 mb-1.5 truncate">Search (Ticket ID / MSISDN / Account No / Case)</label>
                    <input
                        type="text"
                        x-model="filters.q"
                        @input.debounce.300ms="saveAndFetch(1)"
                        placeholder="Type to search..."
                        class="w-full h-9 px-3 rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900 focus:bg-white dark:focus:bg-slate-800 text-sm placeholder:text-slate-400/80 placeholder:font-light"
                    >
                </div>

                <div class="md:col-span-1">
                    <button type="button" @click="clearFilters()" class="cursor-pointer w-full h-9 px-3 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium rounded-xl transition flex items-center justify-center">
                        Clear
                    </button>
                </div>
            </div>
        </div>

        <!-- Pending Cases Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3 text-xs text-slate-500">
                    <span class="font-normal text-slate-800 text-sm">Pending Queue</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span> 0–<span x-text="sla.yellow_minutes">15</span>m</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span> <span x-text="sla.yellow_minutes">15</span>–<span x-text="sla.red_minutes">30</span>m</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> <span x-text="sla.red_minutes">30</span>m+</span>
                </div>
                <span class="text-xs text-slate-500" x-text="meta.total + ' pending case(s)'"></span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-normal">Case</th>
                            <th class="px-4 py-3 text-left font-normal">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-normal">MSISDN</th>
                            <th class="px-4 py-3 text-left font-normal">Service</th>
                            <th class="px-4 py-3 text-left font-normal">Category</th>
                            <th class="px-4 py-3 text-left font-normal">Status</th>
                            <th class="px-4 py-3 text-left font-normal">Age</th>
                            <th class="px-4 py-3 text-left font-normal">Agent</th>
                            <th class="px-4 py-3 text-left font-normal">Last Update</th>
                            <th class="px-4 py-3 text-right font-normal">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="10" class="px-4 py-10 text-center text-slate-400">No pending calls matching filters.</td></tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr :class="slaRowClass(row)" class="transition">
                                <td class="px-4 py-3 font-mono font-medium text-slate-900 whitespace-nowrap">
                                    <span x-show="row.is_urgent" class="px-1.5 py-0.5 mr-1 rounded bg-rose-600 text-white text-[10px] font-normal">URGENT</span>
                                    <span x-text="row.case_number"></span>
                                </td>
                                <td class="px-4 py-3 text-slate-700" x-text="row.ticket_id || '-'"></td>
                                <td class="px-4 py-3 text-slate-700" x-text="row.msisdn"></td>
                                <td class="px-4 py-3 text-slate-700" x-text="row.service_type"></td>
                                <td class="px-4 py-3 text-slate-700" x-text="row.category"></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-normal" :class="row.status === 'Ongoing' ? 'bg-amber-200/80 text-amber-900' : 'bg-rose-200/80 text-rose-900'" x-text="row.status"></span>
                                </td>
                                <td class="px-4 py-3 font-medium whitespace-nowrap" x-text="liveMinutes(row) + ' min'"></td>
                                <td class="px-4 py-3 text-slate-700" x-text="row.agent_name"></td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div class="font-medium" x-text="row.last_updated_by"></div>
                                    <div x-text="row.last_updated_at"></div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" @click="openCase(row.id)" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-medium rounded-lg">
                                        {{ auth()->user()->primaryRoleName() === 'Client' ? 'View' : 'Open' }}
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div x-show="meta.last_page > 1" class="px-5 py-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" :disabled="meta.current_page <= 1" @click="fetchList(meta.current_page - 1)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-medium disabled:opacity-40">Prev</button>
                <span class="text-xs text-slate-600 font-normal" x-text="'Page ' + meta.current_page + ' of ' + meta.last_page"></span>
                <button type="button" :disabled="meta.current_page >= meta.last_page" @click="fetchList(meta.current_page + 1)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold disabled:opacity-40">Next</button>
            </div>
        </div>

        <!-- Case View & Action Modal -->
        <div x-show="modalCase" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] overflow-y-auto" x-if="modalCase">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 sticky top-0 z-10">
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-lg font-medium font-mono text-slate-900" x-text="modalCase.case_number"></h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-normal bg-slate-200 text-slate-800" x-text="modalCase.display_status"></span>
                        <span x-show="modalCase.is_urgent" class="px-2.5 py-0.5 rounded-full text-xs font-normal bg-rose-600 text-white">URGENT</span>
                    </div>
                    <button type="button" @click="modalCase = null" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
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
                                <div class="border border-slate-200 rounded-xl p-3.5 bg-white flex flex-col sm:flex-row sm:justify-between gap-2">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                                            <span class="text-xs font-normal text-slate-900" x-text="log.action"></span>
                                        </div>
                                        <div class="text-sm text-slate-700 whitespace-pre-wrap pl-4" x-text="log.remark"></div>
                                        <div x-show="log.attachments && log.attachments.length" class="flex flex-wrap gap-2 pt-1 pl-4">
                                            <template x-for="att in log.attachments" :key="att.id">
                                                <a :href="att.url" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-xs text-blue-700 font-medium" x-text="att.name"></a>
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

                    <template x-if="!modalCase.is_read_only">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-normal text-slate-700 mb-1.5">Note / Remark <span class="text-rose-600">*</span></label>
                                <textarea
                                    x-model="modalNote"
                                    @paste="handlePaste($event)"
                                    rows="3"
                                    placeholder="Type your remark here (you can paste an image), then click an action below"
                                    class="w-full rounded-xl border-slate-200 text-sm"
                                ></textarea>
                                <div class="mt-2 flex flex-wrap items-center gap-2.5">
                                    <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-dashed border-slate-300 bg-slate-50 text-xs font-normal text-slate-700">
                                        <span>Attach Files</span>
                                        <input type="file" multiple class="hidden" @change="addFiles($event)">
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
                                        <button type="button" @click="actOnCase('mark_solved')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-xl">Mark Solved</button>
                                    </template>
                                    <template x-if="modalCase.can_ongoing">
                                        <button type="button" @click="actOnCase('ongoing')" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-medium rounded-xl" x-text="modalCase.status === 'Ongoing' ? 'Update Ongoing' : 'Ongoing'"></button>
                                    </template>
                                    <template x-if="modalCase.can_solved_no_feedback">
                                        <button type="button" @click="actOnCase('solved_no_feedback')" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-medium rounded-xl">Mark Solved - no feedback needed</button>
                                    </template>
                                    <template x-if="modalCase.can_send_to_backend">
                                        <button type="button" @click="actOnCase('send_to_backend')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-xl">Send to Backend</button>
                                    </template>
                                </div>
                                <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 bg-white text-slate-700 text-xs font-medium rounded-xl">Close window</button>
                            </div>
                        </div>
                    </template>

                    <template x-if="modalCase.is_read_only">
                        <div class="flex justify-end pt-3 border-t border-slate-200">
                            <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 bg-white text-slate-700 text-xs font-medium rounded-xl">Close window</button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function pendingCallsApp() {
            const saved = (() => {
                try { return JSON.parse(localStorage.getItem('crm_pending_filters') || '{}'); } catch { return {}; }
            })();

            return {
                svcOpen: false,
                filters: {
                    service_type_ids: saved.service_type_ids || [],
                    status: saved.status || '',
                    age_filter: saved.age_filter || '',
                    q: saved.q || '',
                },
                sla: @json($sla),
                counters: { total_pending: 0, within_hours: 0, over_hours: 0, sla_hours: {{ $sla['sla_hours'] }} },
                urgentBanners: [],
                rows: [],
                meta: { current_page: 1, last_page: 1, total: 0 },
                nowMs: Date.now(),

                modalCase: null,
                modalLogs: [],
                modalNote: '',
                modalFiles: [],

                init() {
                    this.$watch('filters.status', () => this.saveAndFetch(1));
                    this.fetchList(1);

                    // Auto-refresh every 30s without resetting filters
                    setInterval(() => this.fetchList(this.meta.current_page), 30000);
                    // Live SLA minute tick every 15s
                    setInterval(() => { this.nowMs = Date.now(); }, 15000);
                },

                serviceFilterLabel() {
                    const count = this.filters.service_type_ids.length;
                    return count ? `${count} Service Type(s) selected` : 'All Service Types';
                },

                toggleService(id) {
                    const idx = this.filters.service_type_ids.indexOf(id);
                    if (idx >= 0) this.filters.service_type_ids.splice(idx, 1);
                    else this.filters.service_type_ids.push(id);
                    this.saveAndFetch(1);
                },

                setAgeFilter(val) {
                    this.filters.age_filter = val;
                    this.saveAndFetch(1);
                },

                clearFilters() {
                    this.filters = { service_type_ids: [], status: '', age_filter: '', q: '' };
                    this.saveAndFetch(1);
                },

                saveAndFetch(page = 1) {
                    localStorage.setItem('crm_pending_filters', JSON.stringify(this.filters));
                    this.fetchList(page);
                },

                liveMinutes(row) {
                    return Math.max(0, Math.floor((this.nowMs - row.hop_started_at_ms) / 60000));
                },

                slaRowClass(row) {
                    const mins = this.liveMinutes(row);
                    if (mins < this.sla.yellow_minutes) return 'bg-emerald-50/60 dark:bg-emerald-950/20 hover:bg-emerald-50 dark:hover:bg-emerald-950/30';
                    if (mins < this.sla.red_minutes) return 'bg-amber-50/80 dark:bg-amber-950/25 hover:bg-amber-100/70 dark:hover:bg-amber-950/35';
                    return 'bg-rose-50/80 dark:bg-rose-950/25 hover:bg-rose-100/70 dark:hover:bg-rose-950/35';
                },

                async fetchList(page = 1) {
                    const params = new URLSearchParams({
                        status: this.filters.status,
                        age_filter: this.filters.age_filter,
                        q: this.filters.q.trim(),
                        page,
                    });
                    this.filters.service_type_ids.forEach(id => params.append('service_type_ids[]', id));

                    const res = await fetch(@json(route('crm.pending.list')) + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.counters = data.counters;
                    this.urgentBanners = data.urgent_banners;
                    this.sla = data.sla;
                    this.rows = data.data;
                    this.meta = data.meta;
                    this.nowMs = Date.now();
                },

                async openCase(id) {
                    const res = await fetch(`/crm/cases/${id}`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return window.crmToast('Failed to load case', 'error');
                    const data = await res.json();
                    this.modalCase = data.case;
                    this.modalLogs = data.logs;
                    this.modalNote = '';
                    this.modalFiles = [];
                },

                async ackUrgent(id) {
                    const res = await fetch(`/crm/cases/${id}/ack-urgent`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        }
                    });
                    if (res.ok) {
                        window.crmToast('Urgent alert acknowledged');
                        this.fetchList(this.meta.current_page);
                    }
                },

                addFiles(event) {
                    for (const file of event.target.files) {
                        if (file.size <= 25 * 1024 * 1024) this.modalFiles.push(file);
                    }
                    event.target.value = '';
                },

                handlePaste(event) {
                    const items = event.clipboardData?.items || [];
                    for (const item of items) {
                        if (item.type.startsWith('image/')) {
                            const file = item.getAsFile();
                            if (file) {
                                this.modalFiles.push(new File([file], `pasted-${Date.now()}.png`, { type: file.type }));
                                window.crmToast('Screenshot attached from clipboard');
                            }
                        }
                    }
                },

                async actOnCase(action) {
                    if (!this.modalNote.trim()) {
                        return window.crmToast('Please type a note / remark first', 'error');
                    }
                    const fd = new FormData();
                    fd.append('action', action);
                    fd.append('remark', this.modalNote.trim());
                    fd.append('version', this.modalCase.version);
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
                        if (res.status === 409) await this.openCase(this.modalCase.id);
                        return;
                    }
                    window.crmToast(data.message);
                    this.modalCase = null;
                    await this.fetchList(this.meta.current_page);
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
