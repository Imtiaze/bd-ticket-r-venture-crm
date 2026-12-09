<x-crm-layout title="Agent Dashboard">
    <div x-data="agentDashApp()" class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                <input type="text" x-ref="fromPicker" x-model="from" class="rounded-xl border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                <input type="text" x-ref="toPicker" x-model="to" class="rounded-xl border-slate-200 text-sm">
            </div>
            <button type="button" @click="fetchData()" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 text-white text-xs font-bold rounded-xl">Apply</button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-blue-700 dark:text-blue-300">Total Call</div>
                <div class="text-3xl font-extrabold text-blue-900 dark:text-blue-100 mt-1" x-text="kpis.total_call">0</div>
            </div>
            <div class="bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-indigo-700 dark:text-indigo-300">Inbound</div>
                <div class="text-3xl font-extrabold text-indigo-900 dark:text-indigo-100 mt-1" x-text="kpis.inbound">0</div>
            </div>
            <div class="bg-cyan-50 dark:bg-cyan-950/40 border border-cyan-200 dark:border-cyan-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-cyan-700 dark:text-cyan-300">Outbound</div>
                <div class="text-3xl font-extrabold text-cyan-900 dark:text-cyan-100 mt-1" x-text="kpis.outbound">0</div>
            </div>
            <div class="bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-sky-700 dark:text-sky-300">Inbox</div>
                <div class="text-3xl font-extrabold text-sky-900 dark:text-sky-100 mt-1" x-text="kpis.inbox">0</div>
            </div>
            <div class="bg-violet-50 dark:bg-violet-950/40 border border-violet-200 dark:border-violet-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-violet-700 dark:text-violet-300">Comment</div>
                <div class="text-3xl font-extrabold text-violet-900 dark:text-violet-100 mt-1" x-text="kpis.comment">0</div>
            </div>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">Solved</div>
                <div class="text-3xl font-extrabold text-emerald-900 dark:text-emerald-100 mt-1" x-text="kpis.solved">0</div>
            </div>
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-rose-700 dark:text-rose-300">Not Solved</div>
                <div class="text-3xl font-extrabold text-rose-900 dark:text-rose-100 mt-1" x-text="kpis.not_solved">0</div>
            </div>
            <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-5">
                <div class="text-xs font-semibold text-amber-700 dark:text-amber-300">Pending (Assigned)</div>
                <div class="text-3xl font-extrabold text-amber-900 dark:text-amber-100 mt-1" x-text="kpis.pending_assigned">0</div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function agentDashApp() {
            return {
                from: '{{ $today }}',
                to: '{{ $today }}',
                kpis: { total_call: 0, inbound: 0, outbound: 0, inbox: 0, comment: 0, solved: 0, not_solved: 0, pending_assigned: 0 },

                init() {
                    if (window.flatpickr) {
                        window.flatpickr(this.$refs.fromPicker, { dateFormat: 'Y-m-d', defaultDate: this.from, onChange: (_, s) => { this.from = s; } });
                        window.flatpickr(this.$refs.toPicker, { dateFormat: 'Y-m-d', defaultDate: this.to, onChange: (_, s) => { this.to = s; } });
                    }
                    this.fetchData();
                },

                async fetchData() {
                    const params = new URLSearchParams({ from: this.from, to: this.to });
                    const res = await fetch(@json(route('crm.adash.data')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.kpis = data.kpis;
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
