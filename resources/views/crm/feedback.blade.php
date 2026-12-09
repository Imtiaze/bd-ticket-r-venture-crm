<x-crm-layout title="Feedback Calls">
    <div x-data="feedbackApp()" class="space-y-4">
        <!-- Compact Toolbar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 px-5 py-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="text-xs text-slate-500">Cases solved by Backend awaiting customer callback</span>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs" x-text="rows.length + ' case(s)'"></span>
            </div>
            <div x-show="!masked && (role === 'TL' || role === 'Admin') && selectedIds.length > 0" x-cloak class="flex items-center gap-2">
                <select x-model="bulkAgentId" class="rounded-xl border-slate-200 text-xs font-normal py-1.5">
                    <option value="">-- Select Online Agent --</option>
                    <template x-for="ag in onlineAgents" :key="ag.id">
                        <option :value="ag.id" x-text="ag.name"></option>
                    </template>
                </select>
                <button type="button" @click="bulkAssign()" class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-xl">
                    Assign Selected (<span x-text="selectedIds.length"></span>)
                </button>
            </div>
        </div>

        <!-- Feedback Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-visible">
            <div class="overflow-x-auto">
                <table class="min-w-full text-[13px] font-normal">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th x-show="!masked && (role === 'TL' || role === 'Admin')" class="px-4 py-3 text-left">
                                <input type="checkbox" @change="toggleAll($event)" class="rounded border-slate-300">
                            </th>
                            <th class="px-4 py-3 text-left font-normal whitespace-nowrap">Case</th>
                            <th class="px-4 py-3 text-left font-normal whitespace-nowrap">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-normal whitespace-nowrap">MSISDN</th>
                            <th class="px-4 py-3 text-left font-normal whitespace-nowrap">Service</th>
                            <th x-show="!masked" class="px-4 py-3 text-left font-normal whitespace-nowrap">Complaint By</th>
                            <th x-show="!masked" class="px-4 py-3 text-left font-normal whitespace-nowrap">Solved By</th>
                            <th class="px-4 py-3 text-left font-normal">Solving Remark</th>
                            <th class="px-4 py-3 text-left font-normal whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right font-normal whitespace-nowrap">Action</th>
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
                                <td class="px-4 py-3 font-mono text-slate-900 whitespace-nowrap">
                                    <span x-text="row.case_number"></span>
                                    <span x-show="row.is_mine" class="ml-1.5 px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-medium">YOUR CASE</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-700" x-text="row.ticket_id || '-'"></td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-700" x-text="row.msisdn"></td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-700" x-text="row.service_type"></td>
                                <td x-show="!masked" class="px-4 py-3 whitespace-nowrap text-slate-700" x-text="row.complaint_by"></td>
                                <td x-show="!masked" class="px-4 py-3 whitespace-nowrap text-slate-700" x-text="row.solved_by"></td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-xs text-xs text-slate-600" x-text="row.dept_remark"></td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium" :class="row.is_ongoing ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800'" x-text="row.status"></span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openCase(row.id)" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs rounded-lg transition">Track</button>
                                        <template x-if="!masked">
                                            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                                <button
                                                    type="button"
                                                    @click="open = !open"
                                                    class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg inline-flex items-center gap-1 transition"
                                                >
                                                    <span>Assign</span>
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                </button>
                                                <div
                                                    x-show="open"
                                                    x-cloak
                                                    x-transition:enter="transition ease-out duration-100"
                                                    x-transition:enter-start="opacity-0 scale-95"
                                                    x-transition:enter-end="opacity-100 scale-100"
                                                    class="absolute right-0 mt-1.5 w-48 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl p-1.5 z-30 text-left"
                                                >
                                                    <div class="px-2.5 py-1 text-[10px] uppercase tracking-wider text-slate-400">Online Agents</div>
                                                    <template x-if="onlineAgents.length === 0">
                                                        <div class="px-2.5 py-2 text-xs text-slate-400">No agents online</div>
                                                    </template>
                                                    <template x-for="ag in onlineAgents" :key="ag.id">
                                                        <button
                                                            type="button"
                                                            @click="open = false; postAssign([row.id], ag.id)"
                                                            class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                                            x-text="ag.name"
                                                        ></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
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
                        <h3 class="text-base font-medium font-mono text-slate-900" x-text="modalCase.case_number"></h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800" x-text="modalCase.display_status"></span>
                    </div>
                    <button type="button" @click="modalCase = null" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <div class="max-h-60 overflow-y-auto space-y-2">
                    <template x-for="log in modalLogs" :key="log.id">
                        <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 flex justify-between gap-2 text-xs">
                            <div>
                                <div class="font-medium text-slate-900" x-text="log.action"></div>
                                <div class="text-slate-600 whitespace-pre-wrap mt-0.5" x-text="log.remark"></div>
                            </div>
                            <div class="text-right text-slate-500 shrink-0">
                                <div x-text="log.user_name"></div>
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
                                <button x-show="role === 'Agent'" type="button" @click="actOnCase('note')" class="px-4 py-2 bg-slate-800 text-white text-xs font-medium rounded-xl">Save Remarks</button>
                                <button x-show="role === 'TL' || role === 'Admin'" type="button" @click="actOnCase('fb_close')" class="px-4 py-2 bg-emerald-600 text-white text-xs font-medium rounded-xl">Mark Solved (Close)</button>
                                <button type="button" @click="actOnCase('reopen')" class="px-4 py-2 bg-indigo-600 text-white text-xs font-medium rounded-xl">Reopen</button>
                            </div>
                            <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs">Close window</button>
                        </div>
                    </div>
                </template>
                <template x-if="masked">
                    <div class="flex justify-end pt-2 border-t border-slate-200">
                        <button type="button" @click="modalCase = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs">Close window</button>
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
                    window.addEventListener('crm:presence-changed', () => this.fetchList());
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
