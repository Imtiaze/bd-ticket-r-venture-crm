<x-crm-layout title="Feedback Calls">
    <div x-data="feedbackApp()" class="space-y-5">
        <!-- Header & Bulk Assign Bar (TL / Admin) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Feedback Calls</h2>
                <p class="text-xs text-slate-500">Cases solved by Backend awaiting customer callback.</p>
            </div>
            <div x-show="!masked && (role === 'TL' || role === 'Admin') && selectedIds.length > 0" x-cloak class="flex items-center gap-2">
                <select x-model="bulkAgentId" class="rounded-xl border-slate-200 text-xs">
                    <option value="">-- Select Online Agent --</option>
                    <template x-for="ag in onlineAgents" :key="ag.id">
                        <option :value="ag.id" x-text="ag.name"></option>
                    </template>
                </select>
                <button type="button" @click="bulkAssign()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl">
                    Assign Selected (<span x-text="selectedIds.length"></span>)
                </button>
            </div>
        </div>

        <!-- Feedback Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th x-show="!masked && (role === 'TL' || role === 'Admin')" class="px-4 py-3 text-left">
                                <input type="checkbox" @change="toggleAll($event)" class="rounded border-slate-300">
                            </th>
                            <th class="px-4 py-3 text-left font-semibold">Case</th>
                            <th class="px-4 py-3 text-left font-semibold">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-semibold">MSISDN</th>
                            <th class="px-4 py-3 text-left font-semibold">Service</th>
                            <th x-show="!masked" class="px-4 py-3 text-left font-semibold">Complaint By</th>
                            <th x-show="!masked" class="px-4 py-3 text-left font-semibold">Solved By</th>
                            <th class="px-4 py-3 text-left font-semibold">Solving Remark</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="10" class="px-4 py-10 text-center text-slate-400">No feedback calls waiting.</td></tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr :class="row.is_ongoing ? 'bg-emerald-50/70 dark:bg-emerald-950/20' : (row.is_mine ? 'bg-amber-50/70 dark:bg-amber-950/20' : 'hover:bg-slate-50/80')">
                                <td x-show="!masked && (role === 'TL' || role === 'Admin')" class="px-4 py-3">
                                    <input type="checkbox" :value="row.id" x-model="selectedIds" class="rounded border-slate-300">
                                </td>
                                <td class="px-4 py-3 font-mono font-semibold text-slate-900 whitespace-nowrap">
                                    <span x-text="row.case_number"></span>
                                    <span x-show="row.is_mine" class="ml-1 px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-bold">YOUR CASE</span>
                                </td>
                                <td class="px-4 py-3" x-text="row.ticket_id || '-'"></td>
                                <td class="px-4 py-3" x-text="row.msisdn"></td>
                                <td class="px-4 py-3" x-text="row.service_type"></td>
                                <td x-show="!masked" class="px-4 py-3" x-text="row.complaint_by"></td>
                                <td x-show="!masked" class="px-4 py-3" x-text="row.solved_by"></td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-xs text-xs text-slate-600" x-text="row.dept_remark"></td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold" :class="row.is_ongoing ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800'" x-text="row.status"></span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button" @click="openCase(row.id)" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold rounded-lg">Track</button>
                                    <template x-if="!masked">
                                        <span class="inline-flex items-center gap-1">
                                            <select :id="'fb_ag_' + row.id" class="rounded-lg border-slate-200 text-xs py-1">
                                                <option value="">-- Online Agent --</option>
                                                <template x-for="ag in onlineAgents" :key="ag.id">
                                                    <option :value="ag.id" x-text="ag.name"></option>
                                                </template>
                                            </select>
                                            <button type="button" @click="assignSingle(row.id)" class="px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg">Assign</button>
                                        </span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Case Track Modal -->
        <div x-show="modalCase" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6 space-y-4" x-if="modalCase">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-bold font-mono text-slate-900" x-text="modalCase.case_number"></h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800" x-text="modalCase.display_status"></span>
                    </div>
                    <button type="button" @click="modalCase = null" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <div class="max-h-60 overflow-y-auto space-y-2">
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

                <template x-if="!masked">
                    <div class="space-y-3 pt-2 border-t border-slate-200">
                        <textarea x-model="modalNote" rows="2" placeholder="Type remark..." class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                        <div class="flex flex-wrap justify-between gap-2">
                            <div class="flex flex-wrap gap-2">
                                <button x-show="role === 'Agent'" type="button" @click="actOnCase('note')" class="px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl">Save Remarks</button>
                                <button x-show="role === 'TL' || role === 'Admin'" type="button" @click="actOnCase('fb_close')" class="px-4 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl">Mark Solved (Close)</button>
                                <button type="button" @click="actOnCase('reopen')" class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl">Reopen</button>
                            </div>
                            <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Close window</button>
                        </div>
                    </div>
                </template>
                <template x-if="masked">
                    <div class="flex justify-end pt-2 border-t border-slate-200">
                        <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold">Close window</button>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function feedbackApp() {
            return {
                masked: false,
                role: '{{ auth()->user()->primaryRoleName() }}',
                onlineAgents: [],
                rows: [],
                selectedIds: [],
                bulkAgentId: '',
                modalCase: null,
                modalLogs: [],
                modalNote: '',

                init() {
                    this.fetchList();
                },

                async fetchList() {
                    const res = await fetch(@json(route('crm.feedback.list')), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.masked = data.masked;
                    this.role = data.role;
                    this.onlineAgents = data.online_agents;
                    this.rows = data.data;
                    this.selectedIds = [];
                },

                toggleAll(e) {
                    this.selectedIds = e.target.checked ? this.rows.map(r => r.id) : [];
                },

                async assignSingle(caseId) {
                    const agentId = document.getElementById('fb_ag_' + caseId)?.value;
                    if (!agentId) return window.crmToast('Select an online agent first', 'error');
                    await this.postAssign([caseId], agentId);
                },

                async bulkAssign() {
                    if (!this.bulkAgentId) return window.crmToast('Select an online agent first', 'error');
                    await this.postAssign(this.selectedIds, this.bulkAgentId);
                },

                async postAssign(caseIds, agentId) {
                    const res = await fetch(@json(route('crm.feedback.assign')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ case_ids: caseIds, agent_id: agentId })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Assign failed', 'error');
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
