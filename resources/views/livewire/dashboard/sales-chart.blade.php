<div class="p-4 bg-white rounded-lg shadow-md w-full">
    <h3 class="text-xl font-bold mb-4 text-gray-700">Sales Performance</h3>

    <!-- Filter Controls -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:gap-4 gap-3 mb-4">
        <div class="flex flex-col w-full sm:w-auto">
            <label class="text-sm font-semibold text-gray-600 mb-1">Period:</label>
            <select wire:model="period"
                class="border border-gray-300 rounded-md p-2 focus:ring-2 focus:ring-blue-400 focus:outline-none w-full">
                <option value="daily">Daily</option>
                <option value="weekly">Weekly</option>
                <option value="monthly">Monthly</option>
            </select>
        </div>

        <div class="flex flex-col w-full sm:w-auto">
            <label class="text-sm font-semibold text-gray-600 mb-1">Start Date:</label>
            <input type="date" wire:model="startDate"
                class="border border-gray-300 rounded-md p-2 focus:ring-2 focus:ring-blue-400 focus:outline-none w-full">
        </div>

        <div class="flex flex-col w-full sm:w-auto">
            <label class="text-sm font-semibold text-gray-600 mb-1">End Date:</label>
            <input type="date" wire:model="endDate"
                class="border border-gray-300 rounded-md p-2 focus:ring-2 focus:ring-blue-400 focus:outline-none w-full">
        </div>
    </div>

    <!-- Chart Container -->
    <div class="relative w-full overflow-x-auto">
        <canvas id="salesChart" class="w-full max-h-[350px]"></canvas>
    </div>

    <!-- Top Products -->
    <div class="mt-6">
        <h4 class="text-lg font-semibold text-gray-700 mb-2">Top 5 Products</h4>
        <ul class="list-disc list-inside text-gray-600 space-y-1">
            @foreach($topProducts as $item)
                <li>{{ $item->product->name }} — {{ $item->total_sold }} sold</li>
            @endforeach
        </ul>
    </div>

    <!-- Chart.js Script -->
    <script>
        document.addEventListener('livewire:load', function () {
            const ctx = document.getElementById('salesChart').getContext('2d');

            if (window.salesChart) {
                window.salesChart.destroy();
            }

            window.salesChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: @json($chartData['labels']),
                    datasets: [{
                        label: 'Total Sales',
                        data: @json($chartData['totals']),
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: true } },
                    scales: { y: { beginAtZero: true } }
                }
            });

            Livewire.hook('message.processed', (message, component) => {
                window.salesChart.data.labels = @json($chartData['labels']);
                window.salesChart.data.datasets[0].data = @json($chartData['totals']);
                window.salesChart.update();
            });
        });
    </script>
</div>
