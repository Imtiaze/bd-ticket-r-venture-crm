<x-crm-layout title="Bus Cancel Update">
    <div x-data="busCancelApp()" class="space-y-5">
        <!-- Post New Bus Cancel Card (Backend / TL / Admin) -->
        <div x-show="['Backend','TL','Admin'].includes(role)" x-cloak class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-medium text-slate-900">Bus Cancel Update</h2>
                    <p class="text-xs text-slate-500">Post one or multiple Ticket IDs (separated by new line, comma, or space) with cancellation instructions.</p>
                </div>
                <button type="button" @click="postOpen = !postOpen" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-xl">
                    <span x-text="postOpen ? 'Hide Form' : '+ Submit New Update'"></span>
                </button>
            </div>

            <div x-show="postOpen" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-normal mb-1">Ticket IDs <span class="text-rose-600">*</span></label>
                    <textarea x-model="postForm.ticket_ids" rows="3" placeholder="BT-1001, BT-1002 or one per line" class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-normal mb-1">Instruction <span class="text-rose-600">*</span></label>
                    <textarea x-model="postForm.instruction" rows="3" placeholder="Cancellation & refund instruction..." class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                </div>
                <div class="md:col-span-2 flex justify-end">
                    <button type="button" @click="submitPost()" class="px-6 py-2 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 text-white text-xs font-medium rounded-xl">Publish</button>
                </div>
            </div>
        </div>

        <!-- Search & Open Tasks -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <input type="text" x-model="q" @input.debounce.300ms="fetchList(1)" placeholder="Search Ticket ID (any status)..." class="w-full sm:w-80 rounded-xl border-slate-200 text-sm">
            <span class="text-xs text-slate-500" x-text="meta.total + ' ticket(s)'"></span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-visible">
            <div class="overflow-x-auto">
                <table class="min-w-full text-[13px] font-normal">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-normal">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-normal">Instruction</th>
                            <th class="px-4 py-3 text-left font-normal">Posted By / At</th>
                            <th class="px-4 py-3 text-left font-normal">Status</th>
                            <th class="px-4 py-3 text-left font-normal">Currently With</th>
                            <th class="px-4 py-3 text-right font-normal">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">No open Bus Cancel tasks.</td></tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr :class="row.is_urgent ? 'bg-rose-50/70 dark:bg-rose-950/25' : 'hover:bg-slate-50/80'">
                                <td class="px-4 py-3 font-mono font-medium text-slate-900 whitespace-nowrap">
                                    <span x-show="row.is_urgent" class="px-1.5 py-0.5 mr-1 rounded bg-rose-600 text-white text-[10px]">URGENT</span>
                                    <span x-text="row.ticket_id"></span>
                                </td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-md text-xs text-slate-700" x-text="row.instruction"></td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <div x-text="row.posted_by"></div>
                                    <div x-text="row.posted_at"></div>
                                </td>
                                <td class="px-4 py-3"><span class="px-2.5 py-0.5 rounded-full text-xs font-normal bg-slate-200 text-slate-800" x-text="row.status"></span></td>
                                <td class="px-4 py-3" x-text="row.assigned_to"></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button" @click="openTicket(row.id)" class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-medium rounded-lg">Open</button>
                                    <template x-if="row.status === 'New' && role === 'Agent'">
                                        <button type="button" @click="startTask(row.id, null)" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg">Start (Ongoing)</button>
                                    </template>
                                    <template x-if="row.status === 'New' && ['Agent','TL','Admin'].includes(role)">
                                        <div class="relative inline-block" x-data="{ open: false }" @click.outside="open = false">
                                            <button type="button" @click="open = !open" class="px-2.5 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs rounded-lg inline-flex items-center gap-1">
                                                <span>Assign</span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <div x-show="open" x-cloak class="absolute right-0 mt-1.5 w-48 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl p-1.5 z-30 text-left">
                                                <div class="px-2.5 py-1 text-[10px] uppercase tracking-wider text-slate-400">Online Agents</div>
                                                <template x-if="onlineAgents.length === 0">
                                                    <div class="px-2.5 py-2 text-xs text-slate-400">No agents online</div>
                                                </template>
                                                <template x-for="ag in onlineAgents" :key="ag.id">
                                                    <button type="button" @click="open = false; startTask(row.id, ag.id)" class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800" x-text="ag.name"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Ticket Modal -->
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl p-6 space-y-4" x-if="modal">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-base font-medium font-mono text-slate-900" x-text="modal.ticket_id + ' · ' + modal.status"></h3>
                    <button type="button" @click="modal = null" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>
                <div class="text-xs bg-slate-50 p-3 rounded-xl border border-slate-200 whitespace-pre-wrap" x-text="modal.instruction"></div>
                <div class="max-h-52 overflow-y-auto space-y-2 text-xs">
                    <template x-for="l in logs" :key="l.id">
                        <div class="border border-slate-200 rounded-xl p-2.5 flex justify-between">
                            <div><b x-text="l.action"></span><div class="whitespace-pre-wrap text-slate-600" x-text="l.remark"></div></div>
                            <div class="text-right text-slate-500"><div x-text="l.user_name"></div><div x-text="l.created_at_dhaka"></div></div>
                        </div>
                    </template>
                </div>
                <template x-if="!modal.is_read_only && (modal.can_close || modal.can_resolve)">
                    <div class="space-y-3 pt-2 border-t border-slate-200">
                        <textarea x-model="note" rows="2" placeholder="Remark..." class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                        <div class="flex justify-between">
                            <div class="flex gap-2">
                                <button x-show="modal.can_resolve && role !== 'Agent'" type="button" @click="act('resolve')" class="px-4 py-2 bg-emerald-600 text-white text-xs font-medium rounded-xl">Submit Resolved</button>
                                <button x-show="modal.can_close" type="button" @click="act('close')" class="px-4 py-2 bg-slate-800 text-white text-xs font-medium rounded-xl">Close</button>
                            </div>
                            <button type="button" @click="modal = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close window</button>
                        </div>
                    </div>
                </template>
                <template x-if="modal.is_read_only || (!modal.can_close && !modal.can_resolve)">
                    <div class="flex justify-end pt-2 border-t border-slate-200">
                        <button type="button" @click="modal = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close window</button>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function busCancelApp() {
            return {
                role: '{{ auth()->user()->primaryRoleName() }}',
                postOpen: false,
                postForm: { ticket_ids: '', instruction: '' },
                q: '',
                rows: [],
                onlineAgents: [],
                meta: { current_page: 1, last_page: 1, total: 0 },
                modal: null,
                logs: [],
                note: '',

                init() {
                    this.fetchList(1);
                    window.addEventListener('crm:presence-changed', () => this.fetchList(this.meta.current_page));
                },

                async fetchList(page = 1) {
                    const params = new URLSearchParams({ q: this.q, page });
                    const res = await fetch(@json(route('crm.buscancel.list')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.rows = data.data;
                    this.onlineAgents = data.online_agents;
                    this.meta = data.meta;
                },

                async submitPost() {
                    const res = await fetch(@json(route('crm.buscancel.store')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.postForm)
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Failed', 'error');
                    window.crmToast(data.message);
                    this.postForm = { ticket_ids: '', instruction: '' };
                    this.postOpen = false;
                    this.fetchList(1);
                },

                async assignRow(id) {
                    const ag = document.getElementById('bc_ag_' + id)?.value;
                    if (!ag) return window.crmToast('Select an online agent first', 'error');
                    await this.startTask(id, ag);
                },

                async startTask(id, agentId) {
                    const res = await fetch(`/crm/bus-cancel/${id}/start`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ agent_id: agentId })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Failed', 'error');
                    window.crmToast(data.message);
                    this.fetchList(this.meta.current_page);
                },

                async openTicket(id) {
                    const res = await fetch(`/crm/bus-cancel/${id}`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.modal = data.ticket;
                    this.logs = data.logs;
                    this.note = '';
                },

                async act(action) {
                    if (!this.note.trim()) return window.crmToast('Please type a remark first', 'error');
                    const res = await fetch(`/crm/bus-cancel/${this.modal.id}/act`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ action, remark: this.note.trim(), version: this.modal.version })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Failed', 'error');
                    window.crmToast(data.message);
                    this.modal = null;
                    this.fetchList(this.meta.current_page);
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
