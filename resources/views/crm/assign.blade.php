<x-crm-layout title="Assign Call">
    <div x-data="assignCallApp()" class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    Assign Call
                    <span class="text-xs font-normal text-slate-500">({{ auth()->user()->primaryRoleName() === 'Agent' ? 'My feedback / assigned calls' : 'All assigned calls' }})</span>
                </h2>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Case</th>
                            <th class="px-4 py-3 text-left font-semibold">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-semibold">MSISDN</th>
                            <th class="px-4 py-3 text-left font-semibold">Customer</th>
                            <th class="px-4 py-3 text-left font-semibold">Currently With</th>
                            <th class="px-4 py-3 text-left font-semibold">Assigned By / At</th>
                            <th class="px-4 py-3 text-left font-semibold">Last Remark</th>
                            <th class="px-4 py-3 text-left font-semibold">Track</th>
                            <th class="px-4 py-3 text-right font-semibold">Reassign</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="9" class="px-4 py-10 text-center text-slate-400">Nothing assigned.</td></tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3 font-mono font-semibold text-slate-900 whitespace-nowrap">
                                    <span x-show="row.is_urgent" class="px-1.5 py-0.5 mr-1 rounded bg-rose-600 text-white text-[10px]">URGENT</span>
                                    <span x-text="row.case_number"></span>
                                </td>
                                <td class="px-4 py-3" x-text="row.ticket_id || '-'"></td>
                                <td class="px-4 py-3" x-text="row.msisdn"></td>
                                <td class="px-4 py-3" x-text="row.customer_name || '-'"></td>
                                <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-bold" x-text="row.assigned_to_name"></span></td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div x-text="row.assigned_by"></div>
                                    <div x-text="row.assigned_at_dhaka"></div>
                                </td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-xs text-xs text-slate-600" x-text="row.last_remark"></td>
                                <td class="px-4 py-3">
                                    <button type="button" @click="openCase(row.id)" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-lg">Open</button>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <select :id="'ra_' + row.id" class="rounded-lg border-slate-200 text-xs py-1">
                                        <option value="">-- Online Agent --</option>
                                        <template x-for="ag in onlineAgents.filter(a => a.id !== row.assigned_to_id)" :key="ag.id">
                                            <option :value="ag.id" x-text="ag.name"></option>
                                        </template>
                                    </select>
                                    <button type="button" @click="reassign(row.id)" class="px-3 py-1 border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold rounded-lg">Reassign</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Assigned Case Modal -->
        <div x-show="modalCase" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6 space-y-4" x-if="modalCase">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-lg font-bold font-mono text-slate-900" x-text="modalCase.case_number + ' · Assigned'"></h3>
                    <button type="button" @click="modalCase = null" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <div class="max-h-56 overflow-y-auto space-y-2">
                    <template x-for="log in modalLogs" :key="log.id">
                        <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 flex justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold text-slate-900" x-text="log.action"></div>
                                <div class="text-slate-700 whitespace-pre-wrap mt-0.5" x-text="log.remark"></div>
                            </div>
                            <div class="text-right text-slate-500 shrink-0">
                                <div class="font-semibold" x-text="log.user_name"></div>
                                <div x-text="log.created_at_dhaka"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <textarea x-model="modalNote" rows="3" placeholder="Type callback remark..." class="w-full rounded-xl border-slate-200 text-sm"></textarea>

                <div class="flex flex-wrap justify-between gap-2 pt-2 border-t border-slate-200">
                    <div class="flex flex-wrap gap-2">
                        <button x-show="role === 'Agent'" type="button" @click="actOnCase('note')" class="px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl">Save Remarks</button>
                        <button type="button" @click="actOnCase('mark_solved')" class="px-4 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl">Mark Solved</button>
                        <button type="button" @click="actOnCase('send_to_backend')" class="px-4 py-2 bg-amber-600 text-white text-xs font-bold rounded-xl">Send to Backend</button>
                    </div>
                    <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Close window</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function assignCallApp() {
            return {
                role: '{{ auth()->user()->primaryRoleName() }}',
                onlineAgents: [],
                rows: [],
                modalCase: null,
                modalLogs: [],
                modalNote: '',

                init() { this.fetchList(); },

                async fetchList() {
                    const res = await fetch(@json(route('crm.assign.list')), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.onlineAgents = data.online_agents;
                    this.rows = data.data;
                },

                async reassign(id) {
                    const agentId = document.getElementById('ra_' + id)?.value;
                    if (!agentId) return window.crmToast('Select an online agent first', 'error');
                    const res = await fetch(`/crm/assign-call/${id}/reassign`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ agent_id: agentId })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Reassign failed', 'error');
                    window.crmToast(data.message);
                    this.fetchList();
                },

                async openCase(id) {
                    const res = await fetch(`/crm/cases/${id}`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.modalCase = data.case;
                    this.modalLogs = data.logs;
                    this.modalNote = '';
                },

                async actOnCase(action) {
                    if (!this.modalNote.trim()) return window.crmToast('Please type a remark first', 'error');
                    const res = await fetch(`/crm/cases/${this.modalCase.id}/act`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ action, remark: this.modalNote.trim(), version: this.modalCase.version })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Failed', 'error');
                    window.crmToast(data.message);
                    this.modalCase = null;
                    this.fetchList();
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
