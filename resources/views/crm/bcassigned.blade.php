<x-crm-layout title="Assigned Bus Cancel (Ongoing)">
    <div x-data="bcAssignedApp()" class="space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 px-5 py-3.5 shadow-sm flex items-center justify-between">
            <span class="text-xs text-slate-500">Ongoing bus cancellation tasks currently assigned to agents</span>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs" x-text="rows.length + ' ongoing'"></span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-visible">
            <div class="overflow-x-auto">
                <table class="min-w-full text-[13px] font-normal">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-normal">Ticket ID</th>
                            <th class="px-4 py-3 text-left font-normal">Instruction</th>
                            <th class="px-4 py-3 text-left font-normal">Agent</th>
                            <th class="px-4 py-3 text-left font-normal">Started At</th>
                            <th class="px-4 py-3 text-left font-normal">Last Remark</th>
                            <th class="px-4 py-3 text-right font-normal">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="rows.length === 0">
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">No ongoing Bus Cancel tasks.</td></tr>
                        </template>
                        <template x-for="row in rows" :key="row.id">
                            <tr :class="row.is_urgent ? 'bg-rose-50/70 dark:bg-rose-950/25' : 'hover:bg-slate-50/80'">
                                <td class="px-4 py-3 font-mono font-medium text-slate-900 whitespace-nowrap">
                                    <span x-show="row.is_urgent" class="px-1.5 py-0.5 mr-1 rounded bg-rose-600 text-white text-[10px]">URGENT</span>
                                    <span x-text="row.ticket_id"></span>
                                </td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-sm text-xs" x-text="row.instruction"></td>
                                <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-normal" x-text="row.assigned_to_name"></span></td>
                                <td class="px-4 py-3 text-xs text-slate-600" x-text="row.started_at"></td>
                                <td class="px-4 py-3 whitespace-pre-wrap max-w-xs text-xs text-slate-600" x-text="row.last_remark"></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                    <button type="button" @click="openTicket(row.id)" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-medium rounded-lg">View / Work</button>
                                    <template x-if="['Agent','TL','Admin'].includes(role)">
                                        <div class="relative inline-block" x-data="{ open: false }" @click.outside="open = false">
                                            <button type="button" @click="open = !open" class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs inline-flex items-center gap-1">
                                                <span>Reassign</span>
                                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                            <div x-show="open" x-cloak class="absolute right-0 mt-1.5 w-48 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl p-1.5 z-30 text-left">
                                                <div class="px-2.5 py-1 text-[10px] uppercase tracking-wider text-slate-400">Online Agents</div>
                                                <template x-if="onlineAgents.filter(a => a.id !== row.assigned_to_id).length === 0">
                                                    <div class="px-2.5 py-2 text-xs text-slate-400">No other agents online</div>
                                                </template>
                                                <template x-for="ag in onlineAgents.filter(a => a.id !== row.assigned_to_id)" :key="ag.id">
                                                    <button type="button" @click="open = false; reassignTo(row.id, ag.id)" class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800" x-text="ag.name"></button>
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

        <!-- Ongoing Bus Cancel Modal -->
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] overflow-y-auto p-6 space-y-4" x-if="modal">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-lg font-medium font-mono text-slate-900" x-text="modal.ticket_id + ' · ' + (modal.crm_ticket_id || 'Bus Cancel')"></h3>
                    <button type="button" @click="modal = null" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <div class="text-xs bg-slate-50 p-3 rounded-xl border border-slate-200 whitespace-pre-wrap" x-text="modal.instruction"></div>

                <div class="max-h-48 overflow-y-auto space-y-2 text-xs">
                    <template x-for="l in logs" :key="l.id">
                        <div class="border border-slate-200 rounded-xl p-2.5 flex justify-between">
                            <div><b x-text="l.action"></span><div class="whitespace-pre-wrap text-slate-600" x-text="l.remark"></div></div>
                            <div class="text-right text-slate-500"><div x-text="l.user_name"></div><div x-text="l.created_at_dhaka"></div></div>
                        </div>
                    </template>
                </div>

                <!-- Agent Entry Details Block -->
                <div x-show="modal.needs_entry_details" class="border border-blue-200 bg-blue-50/40 rounded-xl p-4 space-y-3 text-xs">
                    <h4 class="font-medium uppercase tracking-wider text-blue-900">Update Entry Details (required before saving)</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-normal mb-1">MSISDN *</label>
                            <input type="text" x-model="entry.msisdn" placeholder="01XXXXXXXXX" class="w-full rounded-lg border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block font-normal mb-1">Service Type *</label>
                            <select x-model="entry.service_type_id" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                @foreach($serviceTypes as $st) <option value="{{ $st->id }}">{{ $st->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-normal mb-1">Call Type *</label>
                            <select x-model="entry.call_type" @change="entry.category_id = ''" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                @foreach($callTypes as $ct) <option value="{{ $ct }}">{{ $ct }}</option> @endforeach
                            </select>
                        </div>
                        <div x-show="entry.call_type === 'Query Management'">
                            <label class="block font-normal mb-1">Channel *</label>
                            <select x-model="entry.channel" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                @foreach($channels as $ch) <option value="{{ $ch }}">{{ $ch }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-normal mb-1">Call Reason *</label>
                            <select x-model="entry.call_reason_id" @change="entry.category_id = ''" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                @foreach($callReasons as $cr) <option value="{{ $cr->id }}">{{ $cr->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-normal mb-1">Category *</label>
                            <select x-model="entry.category_id" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                <template x-for="cat in filteredCats()" :key="cat.id">
                                    <option :value="String(cat.id)" x-text="cat.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block font-normal mb-1">FCR *</label>
                            <select x-model="entry.fcr" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                        <div x-show="entry.fcr === 'No'">
                            <label class="block font-normal mb-1">FCR Down Reason *</label>
                            <select x-model="entry.fcr_down_reason_id" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                @foreach($fcrDownReasons as $fdr) <option value="{{ $fdr->id }}">{{ $fdr->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-normal mb-1">Gender *</label>
                            <select x-model="entry.gender" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                @foreach($genders as $g) <option value="{{ $g }}">{{ $g }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-normal mb-1">Customer's Mood *</label>
                            <select x-model="entry.mood" class="w-full rounded-lg border-slate-200 text-xs">
                                <option value="">Select</option>
                                @foreach($moods as $m) <option value="{{ $m }}">{{ $m }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-normal mb-1">Operator Name</label>
                            <input type="text" x-model="entry.operator_name" class="w-full rounded-lg border-slate-200 text-xs">
                        </div>
                    </div>
                </div>

                <template x-if="!modal.is_read_only">
                    <div class="space-y-3 pt-2 border-t border-slate-200">
                        <textarea x-model="note" rows="2" placeholder="Remark / customer feedback..." class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                        <div class="flex flex-wrap justify-between gap-2">
                            <div class="flex flex-wrap gap-2">
                                <button x-show="role === 'Agent'" type="button" @click="act('save_remark')" class="px-4 py-2 bg-slate-800 text-white text-xs font-medium rounded-xl">Save remark</button>
                                <button x-show="modal.can_send_to_backend" type="button" @click="act('send_to_backend')" class="px-4 py-2 bg-amber-600 text-white text-xs font-medium rounded-xl">Send to Backend</button>
                                <button x-show="modal.can_resolve" type="button" @click="act('resolve')" class="px-4 py-2 bg-emerald-600 text-white text-xs font-medium rounded-xl">Submit Resolved</button>
                                <button x-show="role === 'Agent' && !modal.is_urgent" type="button" @click="act('escalate_urgent')" class="px-4 py-2 bg-rose-600 text-white text-xs font-medium rounded-xl">Escalate (Urgent)</button>
                            </div>
                            <button type="button" @click="modal = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close window</button>
                        </div>
                    </div>
                </template>
                <template x-if="modal.is_read_only">
                    <div class="flex justify-end pt-2 border-t border-slate-200">
                        <button type="button" @click="modal = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close window</button>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function bcAssignedApp() {
            const allCats = {{ Js::from($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'call_type' => $c->call_type, 'call_reason_id' => $c->call_reason_id])->values()) }};
            return {
                allCats,
                role: '{{ auth()->user()->primaryRoleName() }}',
                rows: [],
                onlineAgents: [],
                modal: null,
                logs: [],
                note: '',
                entry: {},

                init() { this.fetchList(); },

                filteredCats() {
                    return this.allCats.filter(c => c.call_type === this.entry.call_type && String(c.call_reason_id) === String(this.entry.call_reason_id));
                },

                async fetchList() {
                    const res = await fetch(@json(route('crm.bcassigned.list')), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.rows = data.data;
                    this.onlineAgents = data.online_agents;
                },

                async reassignTo(id, ag) {
                    const res = await fetch(`/crm/bus-cancel/${id}/reassign`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ agent_id: ag })
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Failed', 'error');
                    window.crmToast(data.message);
                    this.fetchList();
                },

                async openTicket(id) {
                    const res = await fetch(`/crm/bus-cancel/${id}`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.modal = data.ticket;
                    this.logs = data.logs;
                    this.note = '';
                    this.entry = {
                        msisdn: data.ticket.msisdn || '',
                        service_type_id: data.ticket.service_type_id ? String(data.ticket.service_type_id) : '',
                        call_type: data.ticket.call_type || '',
                        channel: data.ticket.channel || '',
                        call_reason_id: data.ticket.call_reason_id ? String(data.ticket.call_reason_id) : '',
                        category_id: data.ticket.category_id ? String(data.ticket.category_id) : '',
                        fcr: data.ticket.fcr || '',
                        fcr_down_reason_id: data.ticket.fcr_down_reason_id ? String(data.ticket.fcr_down_reason_id) : '',
                        gender: data.ticket.gender || '',
                        mood: data.ticket.mood || '',
                        operator_name: data.ticket.operator_name || '',
                    };
                },

                async act(action) {
                    if (!this.note.trim()) return window.crmToast('Please type a remark first', 'error');
                    const payload = { action, remark: this.note.trim(), version: this.modal.version, ...this.entry };
                    const res = await fetch(`/crm/bus-cancel/${this.modal.id}/act`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Validation failed', 'error');
                    window.crmToast(data.message);
                    this.modal = null;
                    this.fetchList();
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
