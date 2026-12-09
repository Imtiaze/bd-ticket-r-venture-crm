<x-crm-layout title="Daily Call Center Report">
    <div x-data="dcrApp()" class="space-y-5">
        <!-- Upload Card (TL & Admin) -->
        @if($canUpload)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daily Call Center Report Upload</h2>
                    <p class="text-xs text-slate-500">Upload .xlsx or .csv matching the template. Existing dates are updated; MTD rows are recalculated automatically.</p>
                </div>
                <a href="{{ route('crm.dcr.sample') }}" class="px-4 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold rounded-xl">
                    Download Sample File
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <input type="file" x-ref="fileInput" accept=".xlsx,.csv,.txt" class="text-xs">
                <button type="button" @click="uploadFile()" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl">Upload</button>
            </div>

            <div x-show="uploads.length > 0" class="text-[11px] text-slate-500 pt-1">
                Last upload: <strong x-text="uploads[0]?.filename"></strong> by <span x-text="uploads[0]?.user"></span> (<span x-text="uploads[0]?.new_days + ' new, ' + uploads[0]?.updated_days + ' updated'"></span>) at <span x-text="uploads[0]?.at"></span>
            </div>
        </div>
        @endif

        <!-- Period Filter & Download -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Period</label>
                    <select x-model="period" @change="fetchData()" class="rounded-xl border-slate-200 text-sm">
                        <option value="last_day">Last Day (Yesterday)</option>
                        <option value="last_7">Last 7 Days</option>
                        <option value="last_15">Last 15 Days</option>
                        <option value="this_month">This Month</option>
                        <option value="last_month">Last Month</option>
                        <option value="custom">Custom Range</option>
                    </select>
                </div>
                <div x-show="period === 'custom'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">From</label>
                    <input type="text" x-ref="fromPicker" x-model="from" class="rounded-xl border-slate-200 text-sm">
                </div>
                <div x-show="period === 'custom'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">To</label>
                    <input type="text" x-ref="toPicker" x-model="to" class="rounded-xl border-slate-200 text-sm">
                </div>
                <button type="button" @click="fetchData()" class="px-5 py-2.5 bg-slate-900 dark:bg-blue-600 text-white text-xs font-bold rounded-xl">Apply</button>
            </div>
            <a :href="exportUrl()" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl">
                Download (Excel .xlsx)
            </a>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3.5 text-xs">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4"><div class="text-slate-500">IVR Hit</div><div class="text-xl font-extrabold text-slate-900 mt-1" x-text="mtd.ivr_hit">0</div></div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4"><div class="text-slate-500">Offered / Answered</div><div class="text-xl font-extrabold text-slate-900 mt-1" x-text="mtd.call_offered + ' / ' + mtd.call_answered">0 / 0</div></div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4"><div class="text-slate-500">ACR% / SL%</div><div class="text-xl font-extrabold text-emerald-700 mt-1" x-text="mtd.acr_pct + '% / ' + mtd.service_level_pct + '%'">0%</div></div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4"><div class="text-slate-500">IB AHT / Wait</div><div class="text-xl font-extrabold text-slate-900 mt-1" x-text="mtd.ib_aht + ' / ' + mtd.ib_wait">00:00</div></div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4"><div class="text-slate-500">Attempted / Connect%</div><div class="text-xl font-extrabold text-blue-700 mt-1" x-text="mtd.attempted_call + ' / ' + mtd.connect_pct + '%'">0</div></div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4"><div class="text-slate-500">OB AHT</div><div class="text-xl font-extrabold text-slate-900 mt-1" x-text="mtd.ob_aht">00:00</div></div>
        </div>

        <!-- Combo Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Call Offered vs ACR%</h3>
                <div class="h-64"><canvas x-ref="ibChart"></canvas></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Attempted Calls vs Connect%</h3>
                <div class="h-64"><canvas x-ref="obChart"></canvas></div>
            </div>
        </div>

        <!-- Daily Table with MTD on Top -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-3 text-left font-semibold whitespace-nowrap">Date</th>
                        <th class="px-3 py-3 text-right font-semibold">IVR Hit</th>
                        <th class="px-3 py-3 text-right font-semibold">Offered</th>
                        <th class="px-3 py-3 text-right font-semibold">Answered</th>
                        <th class="px-3 py-3 text-right font-semibold">ABN%</th>
                        <th class="px-3 py-3 text-right font-semibold">ACR%</th>
                        <th class="px-3 py-3 text-right font-semibold">SL%</th>
                        <th class="px-3 py-3 text-right font-semibold">IB AHT</th>
                        <th class="px-3 py-3 text-right font-semibold">Attempted</th>
                        <th class="px-3 py-3 text-right font-semibold">Connected</th>
                        <th class="px-3 py-3 text-right font-semibold">Connect%</th>
                        <th class="px-3 py-3 text-right font-semibold">OB AHT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr class="bg-blue-50/70 dark:bg-blue-950/30 font-bold">
                        <td class="px-3 py-2.5 whitespace-nowrap">MTD (Range)</td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.ivr_hit"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.call_offered"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.call_answered"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.abn_pct + '%'"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.acr_pct + '%'"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.service_level_pct + '%'"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.ib_aht"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.attempted_call"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.connect_call"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.connect_pct + '%'"></td>
                        <td class="px-3 py-2.5 text-right" x-text="mtd.ob_aht"></td>
                    </tr>
                    <template x-for="r in rows" :key="r.date">
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-2 whitespace-nowrap font-medium" x-text="r.date"></td>
                            <td class="px-3 py-2 text-right" x-text="r.ivr_hit"></td>
                            <td class="px-3 py-2 text-right" x-text="r.call_offered"></td>
                            <td class="px-3 py-2 text-right" x-text="r.call_answered"></td>
                            <td class="px-3 py-2 text-right" x-text="r.abn_pct + '%'"></td>
                            <td class="px-3 py-2 text-right" x-text="r.acr_pct + '%'"></td>
                            <td class="px-3 py-2 text-right" x-text="r.service_level_pct + '%'"></td>
                            <td class="px-3 py-2 text-right" x-text="r.ib_aht"></td>
                            <td class="px-3 py-2 text-right" x-text="r.attempted_call"></td>
                            <td class="px-3 py-2 text-right" x-text="r.connect_call"></td>
                            <td class="px-3 py-2 text-right" x-text="r.connect_pct + '%'"></td>
                            <td class="px-3 py-2 text-right" x-text="r.ob_aht"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    @push('scripts')
    <script>
        function dcrApp() {
            let ibChart = null;
            let obChart = null;

            return {
                period: 'this_month',
                from: '',
                to: '',
                mtd: {},
                rows: [],
                uploads: [],

                init() {
                    if (window.flatpickr) {
                        window.flatpickr(this.$refs.fromPicker, { dateFormat: 'Y-m-d', onChange: (_, s) => { this.from = s; } });
                        window.flatpickr(this.$refs.toPicker, { dateFormat: 'Y-m-d', onChange: (_, s) => { this.to = s; } });
                    }
                    this.fetchData();
                },

                exportUrl() {
                    const params = new URLSearchParams({ period: this.period, from: this.from, to: this.to });
                    return @json(route('crm.dcr.export')) + '?' + params.toString();
                },

                async fetchData() {
                    const params = new URLSearchParams({ period: this.period, from: this.from, to: this.to });
                    const res = await fetch(@json(route('crm.dcr.data')) + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.mtd = data.mtd;
                    this.rows = data.rows;
                    this.uploads = data.uploads;
                    this.renderCharts();
                },

                async uploadFile() {
                    const file = this.$refs.fileInput?.files[0];
                    if (!file) return window.crmToast('Select a file first', 'error');
                    const fd = new FormData();
                    fd.append('file', file);
                    const res = await fetch(@json(route('crm.dcr.upload')), {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: fd
                    });
                    const data = await res.json();
                    if (!res.ok) return window.crmToast(data.message || 'Upload failed', 'error');
                    window.crmToast(data.message);
                    this.$refs.fileInput.value = '';
                    this.fetchData();
                },

                renderCharts() {
                    if (!window.Chart) return;
                    const labels = this.rows.map(r => r.date);
                    if (ibChart) ibChart.destroy();
                    ibChart = new window.Chart(this.$refs.ibChart, {
                        data: {
                            labels,
                            datasets: [
                                { type: 'bar', label: 'Call Offered', data: this.rows.map(r => r.call_offered), backgroundColor: '#3b82f6', yAxisID: 'y' },
                                { type: 'line', label: 'ACR %', data: this.rows.map(r => r.acr_pct), borderColor: '#10b981', yAxisID: 'y1' },
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false, scales: { y: { position: 'left' }, y1: { position: 'right', grid: { drawOnChartArea: false } } } }
                    });

                    if (obChart) obChart.destroy();
                    obChart = new window.Chart(this.$refs.obChart, {
                        data: {
                            labels,
                            datasets: [
                                { type: 'bar', label: 'Attempted Calls', data: this.rows.map(r => r.attempted_call), backgroundColor: '#6366f1', yAxisID: 'y' },
                                { type: 'line', label: 'Connect %', data: this.rows.map(r => r.connect_pct), borderColor: '#f59e0b', yAxisID: 'y1' },
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false, scales: { y: { position: 'left' }, y1: { position: 'right', grid: { drawOnChartArea: false } } } }
                    });
                }
            };
        }
    </script>
    @endpush
</x-crm-layout>
