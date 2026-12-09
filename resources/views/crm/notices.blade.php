<x-crm-layout title="Notices & Campaigns">
    <div x-data="noticesApp()" class="space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 px-5 py-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="text-xs text-slate-500">Operational announcements and time-bound campaigns</span>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs" x-text="rows.length + ' item(s)'"></span>
            </div>
            <button x-show="isPublisher" x-cloak type="button" @click="openNew()" class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-xl">
                + Publish New
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-if="rows.length === 0">
                <div class="md:col-span-2 bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-400 text-sm">No notices or campaigns.</div>
            </template>
            <template x-for="n in rows" :key="n.id">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col justify-between space-y-3">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal bg-blue-50 text-blue-700" x-text="n.type"></span>
                                <span x-show="n.type === 'Campaign'" class="px-2 py-0.5 rounded-full text-[10px] font-normal bg-slate-100 text-slate-700" x-text="n.campaign_status"></span>
                                <span x-show="n.is_reminded" class="px-2 py-0.5 rounded-full text-[10px] font-normal bg-rose-600 text-white">Reminder</span>
                            </div>
                            <span class="text-[11px] text-slate-400" x-text="n.created_at_dhaka"></span>
                        </div>
                        <h3 class="text-sm font-medium text-slate-900" x-text="n.title"></h3>
                        <p class="text-xs text-slate-600 whitespace-pre-wrap line-clamp-3" x-text="n.details"></p>
                        <div x-show="n.type === 'Campaign'" class="text-[11px] text-slate-500" x-text="'Valid: ' + n.start_date + ' to ' + n.end_date"></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="viewItem = n" class="text-xs font-medium text-blue-600 hover:underline">View full details</button>
                        <div class="flex items-center gap-2">
                            <template x-if="!isPublisher && !n.is_acknowledged">
                                <button type="button" @click="acknowledge(n.id)" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg">Acknowledge</button>
                            </template>
                            <span x-show="!isPublisher && n.is_acknowledged" class="text-xs font-normal text-emerald-600">✓ Acknowledged</span>
                            <template x-if="isPublisher">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" @click="openPending(n)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-medium" x-text="'Ack: ' + n.acked_count + ' / ' + n.total_agents"></button>
                                    <button type="button" @click="destroyNotice(n.id)" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-medium">Delete</button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- View Full Details Modal -->
        <div x-show="viewItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl p-6 space-y-4" @click.outside="viewItem = null" x-if="viewItem">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-base font-medium text-slate-900" x-text="viewItem.title"></h3>
                    <button type="button" @click="viewItem = null" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>
                <div class="text-sm text-slate-700 whitespace-pre-wrap max-h-80 overflow-y-auto" x-text="viewItem.details"></div>
                <div x-show="viewItem.attachments?.length" class="flex flex-wrap gap-2">
                    <template x-for="att in viewItem.attachments" :key="att.id">
                        <a :href="att.url" target="_blank" class="px-3 py-1 rounded-lg bg-slate-100 text-xs text-blue-700 font-medium" x-text="att.name"></a>
                    </template>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <button x-show="!isPublisher && !viewItem.is_acknowledged" type="button" @click="acknowledge(viewItem.id); viewItem = null" class="px-4 py-2 bg-emerald-600 text-white text-xs font-medium rounded-xl">Acknowledge</button>
                    <button type="button" @click="viewItem = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close</button>
                </div>
            </div>
        </div>

        <!-- Publish Modal -->
        <div x-show="pubOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg p-6 space-y-3" @click.outside="pubOpen = false">
                <h3 class="text-base font-medium text-slate-900">Publish Notice / Campaign</h3>
                <div>
                    <label class="block text-xs font-normal mb-1">Type *</label>
                    <select x-model="form.type" class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="Notice">Notice</option>
                        <option value="Update">Update</option>
                        <option value="Campaign">Campaign</option>
                    </select>
                </div>
                <div x-show="form.type === 'Campaign'" class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-normal mb-1">Start Date *</label>
                        <input type="date" x-model="form.start_date" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-normal mb-1">End Date *</label>
                        <input type="date" x-model="form.end_date" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-normal mb-1">Title *</label>
                    <input type="text" x-model="form.title" class="w-full rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-normal mb-1">Details *</label>
                    <textarea x-model="form.details" rows="4" class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="pubOpen = false" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Cancel</button>
                    <button type="button" @click="publish()" class="px-5 py-2 bg-blue-600 text-white text-xs font-medium rounded-xl">Publish</button>
                </div>
            </div>
        </div>

        <!-- Pending Acknowledgements Modal -->
        <div x-show="pendingModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md p-6 space-y-4" @click.outside="pendingModal = null" x-if="pendingModal">
                <h3 class="text-base font-medium text-slate-900">Not Acknowledged (<span x-text="pendingUsers.length"></span>)</h3>
                <div class="max-h-60 overflow-y-auto divide-y divide-slate-100 text-xs">
                    <template x-if="pendingUsers.length === 0">
                        <p class="py-4 text-center text-emerald-600 font-semibold">All active agents have acknowledged!</p>
                    </template>
                    <template x-for="u in pendingUsers" :key="u.id">
                        <div class="py-2 flex justify-between">
                            <span class="font-normal" x-text="u.name"></span>
                            <span class="text-slate-500" x-text="u.username"></span>
                        </div>
                    </template>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-200">
                    <button x-show="pendingUsers.length > 0" type="button" @click="remind(pendingModal.id)" class="px-4 py-2 bg-amber-600 text-white text-xs font-medium rounded-xl">Notify Again</button>
                    <button type="button" @click="pendingModal = null" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-medium">Close</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function noticesApp() {
            return {
                isPublisher: false,
                rows: [],
                viewItem: null,
                pubOpen: false,
                form: { type: 'Notice', title: '', details: '', start_date: '', end_date: '' },
                pendingModal: null,
                pendingUsers: [],

                init() { this.fetchList(); },

                async fetchList() {
                    const res = await fetch(@json(route('crm.notice.list')), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.isPublisher = data.is_publisher;
                    this.rows = data.data;
                },

                openNew() {
                    this.form = { type: 'Notice', title: '', details: '', start_date: '', end_date: '' };
                    this.pubOpen = true;
                },

                async publish() {
                    const res = await fetch(@json(route('crm.notice.store')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.form)
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Validation failed', 'error');
                    window.crmToast(data.message);
                    this.pubOpen = false;
                    this.fetchList();
                },

                async acknowledge(id) {
                    const res = await fetch(`/crm/notices/${id}/acknowledge`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        window.crmToast('Acknowledged');
                        this.fetchList();
                    }
                },

                async openPending(n) {
                    const res = await fetch(`/crm/notices/${n.id}/pending-users`, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.pendingUsers = data.users;
                    this.pendingModal = n;
                },

                async remind(id) {
                    const res = await fetch(`/crm/notices/${id}/remind`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (res.ok) {
                        window.crmToast(data.message);
                        this.pendingModal = null;
                    }
                },

                async destroyNotice(id) {
                    if (!confirm('Delete this notice for everyone?')) return;
                    const res = await fetch(`/crm/notices/${id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        window.crmToast('Deleted');
                        this.fetchList();
                    }
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
