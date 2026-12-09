<x-crm-layout title="Case Track View">
    <div x-data="caseTrackApp()" class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 mb-3">Case Track View</h2>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-5">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Search (min 3 chars: Ticket ID / MSISDN / Case No)</label>
                    <input type="text" x-model="q" @keydown.enter.prevent="search()" placeholder="e.g. BT-104 or 01711..." class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                    <input type="text" x-ref="fromPicker" x-model="from" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                    <input type="text" x-ref="toPicker" x-model="to" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div class="md:col-span-3 flex gap-2">
                    <button type="button" @click="search()" class="flex-1 py-2.5 bg-slate-900 dark:bg-blue-600 text-white text-xs font-bold rounded-xl">Search</button>
                    <button type="button" @click="q=''; from=''; to=''; rows=[]" class="px-4 py-2.5 border border-slate-200 rounded-xl text-xs font-semibold">Clear</button>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Type</th>
                            <th class="px-4 py-3 text-left font-semibold">Case / CRM ID</th>
                            <th class="px-4 py-3 text-left font-semibold">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-semibold">MSISDN</th>
                            <th class="px-4 py-3 text-left font-semibold">Customer / Instruction</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-center font-semibold">Steps</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="8" class="px-4 py-10 text-center text-slate-400">Run a search above to inspect case tracks.</td></tr>
                        </template>
                        <template x-for="r in rows" :key="r.type + '-' + r.id">
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700" x-text="r.type_label"></span></td>
                                <td class="px-4 py-3 font-mono font-semibold" x-text="r.crm_id"></td>
                                <td class="px-4 py-3" x-text="r.ticket_id"></td>
                                <td class="px-4 py-3" x-text="r.msisdn"></td>
                                <td class="px-4 py-3 max-w-xs truncate text-xs" x-text="r.summary"></td>
                                <td class="px-4 py-3 font-semibold" x-text="r.status"></td>
                                <td class="px-4 py-3 text-center font-bold" x-text="r.steps"></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button" @click="openTrack(r)" class="px-3 py-1 bg-blue-50 text-blue-700 text-xs font-semibold rounded-lg">View Track</button>
                                    <a :href="'/crm/case-track/' + r.type + '/' + r.id + '/excel'" class="px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-lg">Excel</a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Track Modal -->
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6 space-y-4" x-if="modal">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-lg font-bold font-mono text-slate-900" x-text="modal.crm_id + ' · ' + modal.status"></h3>
                    <div class="flex items-center gap-2">
                        <a :href="'/crm/case-track/' + modal.type + '/' + modal.id + '/excel'" class="px-3 py-1.5 bg-emerald-600 text-white text-xs font-bold rounded-lg">Excel</a>
                        <button type="button" onclick="window.print()" class="px-3 py-1.5 bg-slate-800 text-white text-xs font-bold rounded-lg">PDF / Print</button>
                        <button type="button" @click="modal = null" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold">Close</button>
                    </div>
                </div>

                <div class="space-y-2 text-xs">
                    <template x-for="(l, idx) in logs" :key="l.id">
                        <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 flex justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-900" x-text="'Step ' + (logs.length - idx) + ': ' + l.action"></div>
                                <div class="whitespace-pre-wrap text-slate-700 mt-1" x-text="l.remark"></div>
                            </div>
                            <div class="text-right text-slate-500 shrink-0">
                                <div class="font-semibold" x-text="l.user_name + ' (' + l.user_role + ')'"></div>
                                <div x-text="l.created_at_dhaka"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function caseTrackApp() {
            return {
                q: '',
                from: '',
                to: '',
                rows: [],
                modal: null,
                logs: [],

                init() {
                    if (window.flatpickr) {
                        window.flatpickr(this.$refs.fromPicker, { dateFormat: 'Y-m-d', onChange: (_, s) => { this.from = s; } });
                        window.flatpickr(this.$refs.toPicker, { dateFormat: 'Y-m-d', onChange: (_, s) => { this.to = s; } });
                    }
                },

                async search() {
                    const params = new URLSearchParams({ q: this.q.trim(), from: this.from, to: this.to });
                    const res = await fetch(@json(route('crm.ctrack.search')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Search failed', 'error');
                    this.rows = data.data;
                },

                async openTrack(r) {
                    const url = r.type === 'case' ? `/crm/cases/${r.id}` : `/crm/bus-cancel/${r.id}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.modal = r;
                    this.logs = data.logs;
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
