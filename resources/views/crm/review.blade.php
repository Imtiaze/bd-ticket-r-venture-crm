<x-crm-layout title="Review">
    <div x-data="reviewApp()" class="space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 px-5 py-3.5 shadow-sm flex items-center justify-between">
            <span class="text-xs text-slate-500">Agent-solved cases, completed feedback calls, and resolved Bus Cancel tickets awaiting decision</span>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs" x-text="rows.length + ' awaiting'"></span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-normal">Case / Ticket</th>
                            <th class="px-4 py-3 text-left font-normal">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-normal">MSISDN</th>
                            <th class="px-4 py-3 text-left font-normal">Service / Category</th>
                            <th class="px-4 py-3 text-left font-normal">Origin</th>
                            <th class="px-4 py-3 text-left font-normal">Submitted By</th>
                            <th class="px-4 py-3 text-left font-normal">Agent Remark</th>
                            <th class="px-4 py-3 text-left font-normal">Time</th>
                            <th class="px-4 py-3 text-right font-normal">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="9" class="px-4 py-10 text-center text-slate-400">No cases awaiting review.</td></tr>
                        </template>
                        <template x-for="row in rows" :key="row.item_type + '-' + row.id">
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3 font-mono font-medium text-slate-900 whitespace-nowrap">
                                    <span x-text="row.number"></span>
                                    <span x-show="row.item_type === 'bc'" class="ml-1 px-2 py-0.5 rounded bg-violet-100 text-violet-800 text-[10px] font-normal">Bus Cancel</span>
                                </td>
                                <td class="px-4 py-3" x-text="row.ticket_id || '-'"></td>
                                <td class="px-4 py-3" x-text="row.msisdn"></td>
                                <td class="px-4 py-3 text-xs" x-text="row.service_type + ' / ' + row.category"></td>
                                <td class="px-4 py-3 text-xs font-semibold" x-text="row.origin"></td>
                                <td class="px-4 py-3" x-text="row.submitted_by"></td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-xs text-xs text-slate-600" x-text="row.remark"></td>
                                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap" x-text="row.time_dhaka"></td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" @click="openItem(row)" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 text-white text-xs font-medium rounded-lg">Review</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Review Modal -->
        <div x-show="active" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6 space-y-4" x-if="active">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-lg font-medium font-mono text-slate-900" x-text="active.title"></h3>
                    <button type="button" @click="active = null" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <div class="max-h-60 overflow-y-auto space-y-2">
                    <template x-for="log in logs" :key="log.id">
                        <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 flex justify-between gap-2 text-xs">
                            <div>
                                <div class="font-medium text-slate-900" x-text="log.action"></div>
                                <div class="text-slate-700 whitespace-pre-wrap mt-0.5" x-text="log.remark"></div>
                            </div>
                            <div class="text-right text-slate-500 shrink-0">
                                <div class="font-semibold" x-text="log.user_name"></div>
                                <div x-text="log.created_at_dhaka"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <textarea x-model="note" rows="2" placeholder="Optional note (required when sending back)..." class="w-full rounded-xl border-slate-200 text-sm"></textarea>

                <!-- Case Decisions -->
                <template x-if="active.item_type === 'case'">
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="decideCase('close')" class="px-4 py-2 bg-emerald-600 text-white text-xs font-medium rounded-xl">Close</button>
                            <button type="button" @click="decideCase('send_to_feedback')" class="px-4 py-2 bg-blue-600 text-white text-xs font-medium rounded-xl">Send to Feedback</button>
                            <button type="button" @click="decideCase('transfer_to_backend')" class="px-4 py-2 bg-amber-600 text-white text-xs font-medium rounded-xl">Transfer to Backend</button>
                            <select x-model="assignAgentId" class="rounded-xl border-slate-200 text-xs py-2">
                                <option value="">-- Online Agent --</option>
                                <template x-for="ag in onlineAgents" :key="ag.id">
                                    <option :value="ag.id" x-text="ag.name"></option>
                                </template>
                            </select>
                            <button type="button" @click="decideCase('assign_agent')" class="px-4 py-2 bg-indigo-600 text-white text-xs font-medium rounded-xl">Assign Agent</button>
                        </div>
                        <button type="button" @click="active = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close window</button>
                    </div>
                </template>

                <!-- Bus Cancel Decisions -->
                <template x-if="active.item_type === 'bc'">
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="decideBc('close')" class="px-4 py-2 bg-emerald-600 text-white text-xs font-medium rounded-xl">Close</button>
                            <button type="button" @click="decideBc('send_back')" class="px-4 py-2 bg-amber-600 text-white text-xs font-medium rounded-xl">Send back to Ongoing</button>
                        </div>
                        <button type="button" @click="active = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close window</button>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function reviewApp() {
            return {
                rows: [],
                onlineAgents: [],
                active: null,
                logs: [],
                note: '',
                assignAgentId: '',

                init() { this.fetchList(); },

                async fetchList() {
                    const res = await fetch(@json(route('crm.review.list')), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.rows = data.data;
                    this.onlineAgents = data.online_agents;
                },

                async openItem(row) {
                    const url = row.item_type === 'case' ? `/crm/cases/${row.id}` : `/crm/bus-cancel/${row.id}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.active = {
                        item_type: row.item_type,
                        id: row.id,
                        title: row.number + (row.item_type === 'bc' ? ' (Bus Cancel)' : ''),
                        version: row.item_type === 'case' ? data.case.version : data.ticket.version,
                    };
                    this.logs = data.logs;
                    this.note = '';
                    this.assignAgentId = '';
                },

                async decideCase(action) {
                    if (action === 'assign_agent' && !this.assignAgentId) {
                        return window.crmToast('Please select an online agent first', 'error');
                    }
                    const res = await fetch(`/crm/review/cases/${this.active.id}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            action,
                            remark: this.note.trim(),
                            agent_id: this.assignAgentId || null,
                            version: this.active.version,
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Failed', 'error');
                    window.crmToast(data.message);
                    this.active = null;
                    this.fetchList();
                },

                async decideBc(action) {
                    if (action === 'send_back' && !this.note.trim()) {
                        return window.crmToast('Remark is required when sending back', 'error');
                    }
                    const res = await fetch(`/crm/review/bus-cancel/${this.active.id}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ action, remark: this.note.trim() })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Failed', 'error');
                    window.crmToast(data.message);
                    this.active = null;
                    this.fetchList();
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
