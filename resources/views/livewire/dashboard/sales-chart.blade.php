<div class="p-4 bg-white rounded-lg shadow-md w-full">
    <h3 class="text-xl font-bold mb-4 text-gray-700">Sales Performance</h3>

    <div class="flex flex-col sm:flex-row sm:items-end sm:gap-4 gap-3 mb-4">
        <div class="flex flex-col w-full sm:w-auto">
            <label class="text-sm font-semibold text-gray-600 mb-1">Period:</label>
            <select wire:model="period" wire:change="setPeriod($event.target.value)" class="border rounded-md p-2 w-full">
                <option value="daily">Daily</option>
                <option value="weekly">Weekly</option>
                <option value="monthly">Monthly</option>
            </select>
        </div>

        <div class="flex flex-col w-full sm:w-auto">
            <label class="text-sm font-semibold text-gray-600 mb-1">Start Date:</label>
            <input type="date" wire:model="startDate" wire:change="onStartDateChange($event.target.value)" class="border rounded-md p-2 w-full">
        </div>

        <div class="flex flex-col w-full sm:w-auto">
            <label class="text-sm font-semibold text-gray-600 mb-1">End Date:</label>
            <input type="date" wire:model="endDate" wire:change="onEndDateChange($event.target.value)" class="border rounded-md p-2 w-full">
        </div>
    </div>

    <div class="relative w-full overflow-x-auto">
        <!-- tambahkan data-period agar JS bisa menyesuaikan ukuran/scale -->
        <canvas id="salesChart" height="220" data-period="{{ $period }}" style="width:100%;"></canvas>
    </div>

    <script type="application/json" id="sales-chart-data">
        {!! json_encode($chartData) !!}
    </script>

    <!-- Top Products (improved UI) -->
    <div class="mt-6">
        <h4 class="text-lg font-semibold text-gray-700 mb-4">Top 5 Products</h4>
        @php $maxSold = $topProducts->max('total_sold') ?? 1; @endphp
        <div class="grid gap-3">
            @foreach($topProducts as $item)
                <div class="flex items-center gap-4 bg-gray-50 p-3 rounded shadow-sm">
                    <div class="w-12 h-12 flex items-center justify-center rounded-md bg-white border">
                        @if(optional($item->product)->image)
                            <img src="{{ optional($item->product)->image }}" alt="{{ $item->product->name }}" class="w-full h-full object-cover rounded">
                        @else
                            <span class="text-xl text-gray-400">🍪</span>
                        @endif
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-baseline">
                            <div class="text-sm font-medium text-gray-800 truncate">{{ $item->product->name ?? '—' }}</div>
                            <div class="text-sm font-semibold text-gray-700 ml-4">{{ $item->total_sold }} sold</div>
                        </div>

                        <div class="mt-2 h-2 bg-gray-200 rounded overflow-hidden">
                            <div class="h-2 bg-gradient-to-r from-green-400 to-blue-500"
                                 style="width: {{ round(($item->total_sold / max(1, $maxSold)) * 100, 2) }}%"></div>
                        </div>

                        <div class="mt-1 text-xs text-gray-500">{{ round(($item->total_sold / max(1, $maxSold)) * 100, 1) }}% of top</div>
                    </div>
                </div>
            @endforeach

            @if($topProducts->isEmpty())
                <div class="text-sm text-gray-500">No product data available.</div>
            @endif
        </div>
    </div>

    <!-- load Chart.js dari CDN (view mandiri) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        (function () {
            function readData() {
                const el = document.getElementById('sales-chart-data');
                if (!el) return { labels: [], totals: [] };
                try {
                    const raw = (el.textContent || el.innerText || '').trim();
                    return raw ? JSON.parse(raw) : { labels: [], totals: [] };
                } catch (e) {
                    console.error('sales-chart: JSON parse error', e);
                    return { labels: [], totals: [] };
                }
            }

            function formatCurrency(value) {
                return 'Rp' + Number(value).toLocaleString('id-ID');
            }

            function createOrUpdate() {
                const data = readData();
                const canvas = document.getElementById('salesChart');
                if (!canvas) return;
                const ctx = canvas.getContext('2d');

                if (typeof Chart === 'undefined') {
                    return setTimeout(createOrUpdate, 150);
                }

                if (window.salesChart) {
                    try { window.salesChart.destroy(); } catch (e) { /* ignore */ }
                    window.salesChart = null;
                }

                const labels = Array.isArray(data.labels) ? data.labels : [];
                const totals = Array.isArray(data.totals) ? data.totals : [];

                // periode
                const period = (canvas.dataset.period || '').toLowerCase();

                // gunakan tinggi yang wajar (samakan dengan daily agar tidak memaksa scroll besar)
                const desiredHeight = 220;
                canvas.height = desiredHeight;

                // compute reasonable Y max with smaller headroom / fewer steps for weekly/monthly
                const maxVal = totals.length ? Math.max(...totals) : 0;
                const headroomPct = 0.12; // konsisten headroom
                const suggested = Math.max(1, Math.ceil(maxVal * (1 + headroomPct)));

                // jumlah langkah vertikal yang diinginkan (daily sedikit lebih banyak)
                const stepCount = (period === 'daily') ? 5 : 4;

                // determine a "nice" step magnitude (1,2,5 * power of 10)
                let approxStep = Math.ceil(suggested / stepCount);
                const magnitude = Math.pow(10, Math.floor(Math.log10(Math.max(1, approxStep))));
                const candidates = [1,2,5].map(n => n * magnitude);
                let niceStep = candidates.find(c => c >= approxStep) || (10 * magnitude);

                // final yMax aligned to niceStep * stepCount (keputusan ini menjaga jumlah tick seragam)
                const finalYMax = Math.max(niceStep * stepCount, niceStep);

                // adjust bar thickness to avoid very tall/skinny bars on many labels
                const containerWidth = canvas.clientWidth || (labels.length * 50);
                const computedBarThickness = Math.min(48, Math.max(10, Math.floor(containerWidth / Math.max(labels.length * 1.6, 1))));

                window.salesChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Total Sales',
                            data: totals,
                            backgroundColor: labels.map((_,i) => 'rgba(59,130,246,0.85)'),
                            borderColor: 'rgba(59,130,246,1)',
                            borderWidth: 0,
                            borderRadius: 8,
                            barThickness: computedBarThickness,
                            maxBarThickness: 48
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 600, easing: 'easeOutQuart' },
                        scales: {
                            x: { 
                                grid: { display: false },
                                ticks: { color: '#6b7280' }
                            },
                            y: {
                                beginAtZero: true,
                                max: finalYMax,
                                ticks: {
                                    stepSize: niceStep,
                                    maxTicksLimit: stepCount + 1,
                                    callback: function(v){ return v >= 1000 ? v.toLocaleString('id-ID') : v; },
                                    color: '#6b7280'
                                },
                                grid: { color: 'rgba(15,23,42,0.04)' }
                            }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const v = context.raw ?? context.parsed?.y ?? 0;
                                        return formatCurrency(v);
                                    }
                                }
                            }
                        }
                    }
                });
            }

            function scheduleCreate() {
                requestAnimationFrame(() => setTimeout(createOrUpdate, 20));
            }

            document.addEventListener('livewire:load', scheduleCreate);
            document.addEventListener('DOMContentLoaded', scheduleCreate);

            if (window.Livewire && Livewire.hook) {
                Livewire.hook('message.processed', function () {
                    scheduleCreate();
                });
            } else {
                let last = JSON.stringify(readData());
                setInterval(function () {
                    const cur = JSON.stringify(readData());
                    if (cur !== last) { last = cur; scheduleCreate(); }
                }, 1000);
            }

            console.debug('sales-chart: init (Chart loaded?)', typeof Chart !== 'undefined');
        })();
    </script>
</div>
