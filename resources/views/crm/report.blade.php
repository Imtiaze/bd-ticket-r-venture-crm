<x-crm-layout title="Call Entry Report">
    <div x-data="callEntryReportApp()" class="space-y-5">
        <!-- Filters Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Call Entry Report</h2>
                <p class="text-xs text-slate-500">Every new entry, reopen, send to Backend, agent Mark Solved, and feedback close is a separate row (see Entry Type) with the agent's own remark.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                    <input type="text" x-ref="fromPicker" x-model="filters.from" placeholder="YYYY-MM-DD" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                    <input type="text" x-ref="toPicker" x-model="filters.to" placeholder="YYYY-MM-DD" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Call Type</label>
                    <x-ui.select
                        model="filters.call_type"
                        placeholder="All Call Types"
                        :options="collect([['value' => '', 'label' => 'All Call Types']])->merge(collect($callTypes)->map(fn($ct) => ['value' => $ct, 'label' => $ct]))"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Call Reason</label>
                    <x-ui.select
                        model="filters.call_reason_id"
                        placeholder="All Call Reasons"
                        :options="collect([['value' => '', 'label' => 'All Call Reasons']])->merge($callReasons->map(fn($r) => ['value' => $r->id, 'label' => $r->name]))"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category</label>
                    <x-ui.select
                        model="filters.category_name"
                        placeholder="All Categories"
                        :options="collect([['value' => '', 'label' => 'All Categories']])->merge($categories->map(fn($c) => ['value' => $c->name, 'label' => $c->name]))"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <x-ui.select
                        model="filters.status"
                        placeholder="All Statuses"
                        :options="collect([['value' => '', 'label' => 'All Statuses']])->merge(collect($statuses)->map(fn($s) => ['value' => $s, 'label' => $s]))"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Agent</label>
                    <x-ui.select
                        model="filters.agent_id"
                        placeholder="All Agents"
                        :options="collect([['value' => '', 'label' => 'All Agents']])->merge($agents->map(fn($a) => ['value' => $a->id, 'label' => $a->name]))"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Search Text</label>
                    <input type="text" x-model="filters.q" @keydown.enter.prevent="fetchReport(1)" placeholder="MSISDN / Ticket ID / Remarks" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <button type="button" @click="fetchReport(1)" class="px-6 py-2 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    Filter
                </button>
                <button type="button" @click="clearFilters()" class="px-5 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold rounded-xl">
                    Clear
                </button>
                <a :href="exportUrl()" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    Download (Excel .xlsx)
                </a>
            </div>
        </div>

        <!-- Report Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <span class="text-sm font-bold text-slate-900">Report Rows</span>
                <span class="text-xs text-slate-500" x-text="meta.total + ' row(s)'"></span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-3 text-left font-semibold">Date Time</th>
                            <th class="px-3 py-3 text-left font-semibold">Ticket Number</th>
                            <th class="px-3 py-3 text-left font-semibold">Entry Type</th>
                            <th class="px-3 py-3 text-left font-semibold">MSISDN</th>
                            <th class="px-3 py-3 text-left font-semibold">Ticket ID</th>
                            <th class="px-3 py-3 text-left font-semibold">Service</th>
                            <th class="px-3 py-3 text-left font-semibold">Call Type</th>
                            <th class="px-3 py-3 text-left font-semibold">Reason</th>
                            <th class="px-3 py-3 text-left font-semibold">Category</th>
                            <th class="px-3 py-3 text-left font-semibold">Remarks</th>
                            <th class="px-3 py-3 text-left font-semibold">Agent</th>
                            <th class="px-3 py-3 text-left font-semibold">FCR</th>
                            <th class="px-3 py-3 text-left font-semibold">Mood</th>
                            <th class="px-3 py-3 text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="14" class="px-4 py-10 text-center text-slate-400 text-sm">No report rows found.</td></tr>
                        </template>
                        <template x-for="r in rows" :key="r.id">
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-3 py-2.5 whitespace-nowrap text-slate-600" x-text="r.date_time"></td>
                                <td class="px-3 py-2.5 font-mono font-semibold text-slate-900" x-text="r.case_number"></td>
                                <td class="px-3 py-2.5"><span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold" x-text="r.entry_type"></span></td>
                                <td class="px-3 py-2.5" x-text="r.msisdn"></td>
                                <td class="px-3 py-2.5" x-text="r.ticket_id || '-'"></td>
                                <td class="px-3 py-2.5" x-text="r.service_type"></td>
                                <td class="px-3 py-2.5" x-text="r.call_type + (r.channel ? ' / ' + r.channel : '')"></td>
                                <td class="px-3 py-2.5" x-text="r.call_reason"></td>
                                <td class="px-3 py-2.5" x-text="r.category"></td>
                                <td class="px-3 py-2.5 whitespace-pre-wrap max-w-xs" x-text="r.remark"></td>
                                <td class="px-3 py-2.5 font-medium" x-text="r.agent"></td>
                                <td class="px-3 py-2.5" x-text="r.fcr"></td>
                                <td class="px-3 py-2.5" x-text="r.mood"></td>
                                <td class="px-3 py-2.5 font-semibold" x-text="r.status"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div x-show="meta.last_page > 1" class="px-5 py-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" :disabled="meta.current_page <= 1" @click="fetchReport(meta.current_page - 1)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold disabled:opacity-40">Prev</button>
                <span class="text-xs text-slate-600 font-medium" x-text="'Page ' + meta.current_page + ' of ' + meta.last_page"></span>
                <button type="button" :disabled="meta.current_page >= meta.last_page" @click="fetchReport(meta.current_page + 1)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold disabled:opacity-40">Next</button>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function callEntryReportApp() {
            return {
                filters: {
                    from: '',
                    to: '',
                    call_type: '',
                    call_reason_id: '',
                    category_name: '',
                    status: '',
                    agent_id: '',
                    q: '',
                },
                rows: [],
                meta: { current_page: 1, last_page: 1, total: 0 },

                init() {
                    if (window.flatpickr) {
                        window.flatpickr(this.$refs.fromPicker, { dateFormat: 'Y-m-d', allowInput: true });
                        window.flatpickr(this.$refs.toPicker, { dateFormat: 'Y-m-d', allowInput: true });
                    }
                    this.fetchReport(1);
                },

                queryParams(page = null) {
                    const params = new URLSearchParams();
                    for (const [k, v] of Object.entries(this.filters)) {
                        if (String(v || '').trim() !== '') params.append(k, String(v).trim());
                    }
                    if (page !== null) params.append('page', page);
                    return params.toString();
                },

                exportUrl() {
                    const qs = this.queryParams();
                    return @json(route('crm.report.export')) + (qs ? '?' + qs : '');
                },

                clearFilters() {
                    this.filters = { from: '', to: '', call_type: '', call_reason_id: '', category_name: '', status: '', agent_id: '', q: '' };
                    this.fetchReport(1);
                },

                async fetchReport(page = 1) {
                    const res = await fetch(@json(route('crm.report.data')) + '?' + this.queryParams(page), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.rows = data.data;
                    this.meta = data.meta;
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
