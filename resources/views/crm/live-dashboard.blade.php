<x-crm-layout title="Live Dashboard">
    <div x-data="liveDashApp()" class="space-y-5">
        <!-- Filters Bar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs font-normal text-slate-700 mb-1">From Date</label>
                    <input type="text" x-ref="fromPicker" x-model="filters.from" class="rounded-xl border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-normal text-slate-700 mb-1">To Date</label>
                    <input type="text" x-ref="toPicker" x-model="filters.to" class="rounded-xl border-slate-200 text-sm">
                </div>
                @if(auth()->user()->primaryRoleName() !== 'Client')
                <div class="min-w-[200px]">
                    <label class="block text-xs font-normal text-slate-700 mb-1">Agent</label>
                    <select x-model="filters.agent_id" @change="fetchData()" class="w-full rounded-xl border-slate-200 text-sm">
                        <option value="">All Agents</option>
                        @foreach($agents as $ag)
                            <option value="{{ $ag->id }}">{{ $ag->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <button type="button" @click="fetchData()" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 text-white text-xs font-medium rounded-xl">Refresh</button>
            </div>
            <span class="text-xs text-slate-400">Auto-refreshes every 30s</span>
        </div>

        <!-- KPI Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-rose-700 dark:text-rose-300">Total Pending</div>
                <div class="text-2xl font-semibold text-rose-900 dark:text-rose-100 mt-1" x-text="kpis.total_pending">0</div>
            </div>
            <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">Total Resolved</div>
                <div class="text-2xl font-semibold text-emerald-900 dark:text-emerald-100 mt-1" x-text="kpis.total_resolved">0</div>
            </div>
            <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-amber-700 dark:text-amber-300">Total Not Solved</div>
                <div class="text-2xl font-semibold text-amber-900 dark:text-amber-100 mt-1" x-text="kpis.total_not_solved">0</div>
            </div>
            <div class="bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-sky-700 dark:text-sky-300">Ongoing (Backend)</div>
                <div class="text-2xl font-semibold text-sky-900 dark:text-sky-100 mt-1" x-text="kpis.ongoing">0</div>
            </div>
            <div class="bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-teal-700 dark:text-teal-300" x-text="'Within ' + slaHours + 'h'">Within 24h</div>
                <div class="text-2xl font-semibold text-teal-900 dark:text-teal-100 mt-1" x-text="kpis.within_hours">0</div>
            </div>
            <div class="bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-indigo-700 dark:text-indigo-300" x-text="'Over ' + slaHours + 'h'">Over 24h</div>
                <div class="text-2xl font-semibold text-indigo-900 dark:text-indigo-100 mt-1" x-text="kpis.over_hours">0</div>
            </div>
            <div class="bg-purple-50 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-purple-700 dark:text-purple-300">Feedback Required</div>
                <div class="text-2xl font-semibold text-purple-900 dark:text-purple-100 mt-1" x-text="kpis.feedback_required">0</div>
            </div>
            <div x-show="!isClient" class="bg-violet-50 dark:bg-violet-950/40 border border-violet-200 dark:border-violet-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-violet-700 dark:text-violet-300">Awaiting Review</div>
                <div class="text-2xl font-semibold text-violet-900 dark:text-violet-100 mt-1" x-text="kpis.awaiting_review">0</div>
            </div>
            <div class="bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-blue-700 dark:text-blue-300">Inbound</div>
                <div class="text-2xl font-semibold text-blue-900 dark:text-blue-100 mt-1" x-text="kpis.inbound">0</div>
            </div>
            <div class="bg-cyan-50 dark:bg-cyan-950/40 border border-cyan-200 dark:border-cyan-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-cyan-700 dark:text-cyan-300">Outbound</div>
                <div class="text-2xl font-semibold text-cyan-900 dark:text-cyan-100 mt-1" x-text="kpis.outbound">0</div>
            </div>
            <div class="bg-fuchsia-50 dark:bg-fuchsia-950/40 border border-fuchsia-200 dark:border-fuchsia-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-fuchsia-700 dark:text-fuchsia-300">Inbox / Comment</div>
                <div class="text-2xl font-semibold text-fuchsia-900 dark:text-fuchsia-100 mt-1" x-text="kpis.inbox + ' / ' + kpis.comment">0 / 0</div>
            </div>
            <div class="bg-lime-50 dark:bg-lime-950/40 border border-lime-200 dark:border-lime-800/60 rounded-2xl p-4">
                <div class="text-xs font-semibold text-lime-700 dark:text-lime-300">Bus Cancel Open</div>
                <div class="text-2xl font-semibold text-lime-900 dark:text-lime-100 mt-1" x-text="kpis.bc_open">0</div>
            </div>
        </div>

        <!-- Analytics Row: Call Distribution Donut + Online Agents + Top Categories -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Call Distribution Donut -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h3 class="text-sm font-medium text-slate-900 mb-3">Call Distribution</h3>
                <div class="h-52 flex items-center justify-center">
                    <canvas x-ref="donutCanvas"></canvas>
                </div>
            </div>

            <!-- Online Agents (Staff Only) -->
            <div x-show="!isClient" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-medium text-slate-900">Online Agents</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-normal" x-text="onlineAgents.length + ' Online'"></span>
                </div>
                <div class="max-h-52 overflow-y-auto divide-y divide-slate-100 text-xs">
                    <template x-if="onlineAgents.length === 0">
                        <p class="py-6 text-center text-slate-400">No agents currently online.</p>
                    </template>
                    <template x-for="ag in onlineAgents" :key="ag.id">
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="flex items-center gap-2 font-normal text-slate-800">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span x-text="ag.name"></span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-normal" :class="ag.tasks ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'" x-text="ag.tasks ? ag.tasks + ' task(s)' : 'Available'"></span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Top 10 Categories -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm" :class="isClient ? 'lg:col-span-2' : ''">
                <h3 class="text-sm font-medium text-slate-900 mb-3">Top 10 Categories</h3>
                <div class="space-y-2 text-xs">
                    <template x-if="lists.top_categories.length === 0"><p class="text-slate-400 py-4">No data.</p></template>
                    <template x-for="item in lists.top_categories" :key="item.name">
                        <div class="flex items-center gap-2">
                            <span class="w-36 truncate text-slate-700 font-normal" x-text="item.name"></span>
                            <div class="flex-1 bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                <div class="bg-blue-600 h-2.5 rounded-full" :style="'width:' + barPct(lists.top_categories, item.count) + '%'"></div>
                            </div>
                            <span class="w-8 text-right font-normal text-slate-900" x-text="item.count"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Secondary Lists: FCR Down, Top Complains, Query Mgmt Complains -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h3 class="text-sm font-medium text-slate-900 mb-3">FCR Down (FCR = No)</h3>
                <div class="space-y-2 text-xs">
                    <template x-if="lists.fcr_down.length === 0"><p class="text-slate-400 py-4">No data.</p></template>
                    <template x-for="item in lists.fcr_down" :key="item.name">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="truncate text-slate-700" x-text="item.name"></span>
                            <span class="font-normal text-amber-700" x-text="item.count"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h3 class="text-sm font-medium text-slate-900 mb-3">Top 10 Complain Categories</h3>
                <div class="space-y-2 text-xs">
                    <template x-if="lists.top_complains.length === 0"><p class="text-slate-400 py-4">No data.</p></template>
                    <template x-for="item in lists.top_complains" :key="item.name">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="truncate text-slate-700" x-text="item.name"></span>
                            <span class="font-normal text-rose-700" x-text="item.count"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h3 class="text-sm font-medium text-slate-900 mb-3">Top 10 Query Mgmt Complaints</h3>
                <div class="space-y-2 text-xs">
                    <template x-if="lists.top_qm_complains.length === 0"><p class="text-slate-400 py-4">No data.</p></template>
                    <template x-for="item in lists.top_qm_complains" :key="item.name">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="truncate text-slate-700" x-text="item.name"></span>
                            <span class="font-normal text-indigo-700" x-text="item.count"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Last 3 Months Category-Wise Comparison -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-medium text-slate-900">Last 3 Months — Category Comparison</h3>
                    <p class="text-xs text-slate-500">Current partial month compared with the same days of the previous month.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select x-model="filters.cmp_call_type" @change="fetchData()" class="rounded-xl border-slate-200 text-xs">
                        <option value="">All Call Types</option>
                        @foreach($callTypes as $ct) <option value="{{ $ct }}">{{ $ct }}</option> @endforeach
                    </select>
                    <select x-model="filters.cmp_reason_id" @change="fetchData()" class="rounded-xl border-slate-200 text-xs">
                        <option value="">All Reasons</option>
                        @foreach($callReasons as $cr) <option value="{{ $cr->id }}">{{ $cr->name }}</option> @endforeach
                    </select>
                    <input type="text" x-model="filters.cmp_q" @input.debounce.300ms="fetchData()" placeholder="Search category..." class="rounded-xl border-slate-200 text-xs">
                    <select x-model="chartSize" @change="renderThreeMonthChart()" class="rounded-xl border-slate-200 text-xs">
                        <option value="h-56">Chart: Small</option>
                        <option value="h-80">Chart: Medium</option>
                        <option value="h-[420px]">Chart: Large</option>
                    </select>
                    <a href="{{ route('crm.live.export-3m') }}" class="px-3.5 py-2 bg-emerald-600 text-white text-xs font-medium rounded-xl">Download .xlsx</a>
                </div>
            </div>

            <div :class="chartSize" class="w-full">
                <canvas x-ref="threeMonthCanvas"></canvas>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-normal">Category</th>
                            <th class="px-4 py-2.5 text-right font-normal" x-text="threeMonths.labels[0]">M-2</th>
                            <th class="px-4 py-2.5 text-right font-normal" x-text="threeMonths.labels[1]">M-1</th>
                            <th class="px-4 py-2.5 text-right font-normal" x-text="threeMonths.labels[2]">Current</th>
                            <th class="px-4 py-2.5 text-right font-normal">Change %</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="r in threeMonths.rows" :key="r.category">
                            <tr>
                                <td class="px-4 py-2 font-medium text-slate-800" x-text="r.category"></td>
                                <td class="px-4 py-2 text-right" x-text="r.m2"></td>
                                <td class="px-4 py-2 text-right" x-text="r.m1"></td>
                                <td class="px-4 py-2 text-right font-medium" x-text="r.m0"></td>
                                <td class="px-4 py-2 text-right font-medium" :class="r.change_pct >= 0 ? 'text-emerald-600' : 'text-rose-600'" x-text="(r.change_pct >= 0 ? '▲ +' : '▼ ') + r.change_pct + '%'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function liveDashApp() {
            let donutChart = null;
            let tmChart = null;

            return {
                isClient: {{ auth()->user()->primaryRoleName() === 'Client' ? 'true' : 'false' }},
                slaHours: 24,
                chartSize: 'h-56',
                filters: { from: '{{ $today }}', to: '{{ $today }}', agent_id: '', cmp_call_type: '', cmp_reason_id: '', cmp_q: '' },
                kpis: { total_pending: 0, total_resolved: 0, total_not_solved: 0, ongoing: 0, within_hours: 0, over_hours: 0, feedback_required: 0, awaiting_review: 0, inbound: 0, outbound: 0, inbox: 0, comment: 0, bc_open: 0 },
                onlineAgents: [],
                lists: { top_categories: [], fcr_down: [], top_complains: [], top_qm_complains: [] },
                threeMonths: { labels: ['', '', ''], rows: [] },

                init() {
                    if (window.flatpickr) {
                        window.flatpickr(this.$refs.fromPicker, { dateFormat: 'Y-m-d', defaultDate: this.filters.from, onChange: (_, s) => { this.filters.from = s; } });
                        window.flatpickr(this.$refs.toPicker, { dateFormat: 'Y-m-d', defaultDate: this.filters.to, onChange: (_, s) => { this.filters.to = s; } });
                    }
                    this.fetchData();
                    setInterval(() => this.fetchData(), 30000);
                },

                barPct(list, count) {
                    const max = Math.max(1, ...list.map(x => x.count));
                    return Math.round((count / max) * 100);
                },

                async fetchData() {
                    const params = new URLSearchParams(this.filters);
                    const res = await fetch(@json(route('crm.live.data')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.isClient = data.is_client;
                    this.slaHours = data.sla_hours;
                    this.kpis = data.kpis;
                    this.onlineAgents = data.online_agents;
                    this.lists = data.lists;
                    this.threeMonths = data.three_months;
                    this.renderCharts();
                },

                renderCharts() {
                    if (!window.Chart) return;
                    if (donutChart) donutChart.destroy();
                    donutChart = new window.Chart(this.$refs.donutCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: ['Inbound', 'Outbound', 'Query Mgmt'],
                            datasets: [{
                                data: [this.kpis.inbound, this.kpis.outbound, this.kpis.inbox + this.kpis.comment],
                                backgroundColor: ['#2563eb', '#10b981', '#8b5cf6'],
                                borderWidth: 0
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
                    });
                    this.renderThreeMonthChart();
                },

                renderThreeMonthChart() {
                    if (!window.Chart) return;
                    if (tmChart) tmChart.destroy();
                    const rows = this.threeMonths.rows.slice(0, 10);
                    tmChart = new window.Chart(this.$refs.threeMonthCanvas, {
                        type: 'bar',
                        data: {
                            labels: rows.map(r => r.category),
                            datasets: [
                                { label: this.threeMonths.labels[0], data: rows.map(r => r.m2), backgroundColor: '#94a3b8' },
                                { label: this.threeMonths.labels[1], data: rows.map(r => r.m1), backgroundColor: '#3b82f6' },
                                { label: this.threeMonths.labels[2], data: rows.map(r => r.m0), backgroundColor: '#10b981' },
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
