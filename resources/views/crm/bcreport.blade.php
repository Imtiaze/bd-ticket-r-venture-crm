<x-crm-layout title="Bus Cancel Report">
    <div x-data="bcReportApp()" class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <input type="text" x-model="q" @input.debounce.300ms="fetchList(1)" placeholder="Search Ticket ID / CRM ID / MSISDN..." class="w-64 rounded-xl border-slate-200 text-sm">
                <select x-model="status" @change="fetchList(1)" class="rounded-xl border-slate-200 text-sm">
                    <option value="">All Statuses</option>
                    <option value="New">New</option>
                    <option value="Ongoing">Ongoing</option>
                    <option value="With Backend">With Backend</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>
            <a href="{{ route('crm.bcreport.export') }}" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm">
                Download (Excel .xlsx)
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-3 text-left font-semibold">CRM Ticket ID</th>
                            <th class="px-3 py-3 text-left font-semibold">Ticket ID</th>
                            <th class="px-3 py-3 text-left font-semibold">Instruction</th>
                            <th class="px-3 py-3 text-left font-semibold">Posted By / At</th>
                            <th class="px-3 py-3 text-left font-semibold">Status</th>
                            <th class="px-3 py-3 text-left font-semibold">Agent</th>
                            <th class="px-3 py-3 text-left font-semibold">Resolved By / At</th>
                            <th class="px-3 py-3 text-left font-semibold">Closed By / At</th>
                            <th class="px-3 py-3 text-left font-semibold">Last Remark</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="9" class="px-4 py-10 text-center text-slate-400 text-sm">No Bus Cancel records found.</td></tr>
                        </template>
                        <template x-for="r in rows" :key="r.id">
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-3 py-2.5 font-mono font-semibold text-slate-900" x-text="r.crm_ticket_id"></td>
                                <td class="px-3 py-2.5 font-mono font-semibold" x-text="r.ticket_id"></td>
                                <td class="px-3 py-2.5 max-w-xs whitespace-pre-wrap" x-text="r.instruction"></td>
                                <td class="px-3 py-2.5"><div x-text="r.posted_by"></div><div class="text-slate-500" x-text="r.posted_at"></div></td>
                                <td class="px-3 py-2.5 font-semibold" x-text="r.status"></td>
                                <td class="px-3 py-2.5" x-text="r.agent"></td>
                                <td class="px-3 py-2.5"><div x-text="r.resolved_by"></div><div class="text-slate-500" x-text="r.resolved_at"></div></td>
                                <td class="px-3 py-2.5"><div x-text="r.closed_by"></div><div class="text-slate-500" x-text="r.closed_at"></div></td>
                                <td class="px-3 py-2.5 max-w-xs whitespace-pre-wrap" x-text="r.last_remark"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function bcReportApp() {
            return {
                q: '',
                status: '',
                rows: [],
                init() { this.fetchList(1); },
                async fetchList(page = 1) {
                    const params = new URLSearchParams({ q: this.q, status: this.status, page });
                    const res = await fetch(@json(route('crm.bcreport.data')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.rows = data.data;
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
