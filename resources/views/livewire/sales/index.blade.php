<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <!-- Judul dan Filter -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
        <h2 class="text-xl font-bold mb-2 sm:mb-0">Daftar Penjualan</h2>
        <div class="flex items-center space-x-2">
            <label for="filter" class="font-medium">Filter Waktu:</label>
            <select wire:model="filter" id="filter"
                    class="border rounded px-3 py-2 focus:outline-none focus:ring focus:border-blue-300">
                <option value="day">Harian</option>
                <option value="week">Mingguan</option>
                <option value="month">Bulanan</option>
            </select>
        </div>
    </div>

    <!-- Total Sales -->
    <div class="mb-6 p-4 bg-blue-50 text-blue-700 font-semibold rounded shadow flex flex-col md:flex-row md:items-center md:space-x-8">
        <p>Total Penjualan: Rp {{ number_format($totalSales, 0, ',', '.') }}</p>
        <p>Cash: {{ $cashCount }} transaksi (Rp {{ number_format($cashTotal, 0, ',', '.') }})</p>
        <p>QR: {{ $qrCount }} transaksi (Rp {{ number_format($qrTotal, 0, ',', '.') }})</p>
    </div>

    <!-- Table -->
    <div class="bg-white shadow rounded-lg p-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Type</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($sales as $sale)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">{{ $sale->id }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">Rp {{ number_format($sale->total, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            {{ isset($sale->meta['payment_type']) ? ucfirst($sale->meta['payment_type']) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-center text-gray-500">Belum ada data penjualan</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
