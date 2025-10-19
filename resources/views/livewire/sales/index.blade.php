<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 gap-3">
        <h2 class="text-xl font-semibold text-gray-700">Daftar Penjualan</h2>

        <div class="flex items-center gap-3">
            <div class="text-sm text-gray-600">Filter:</div>
            <select wire:model="filter" wire:change="setFilter($event.target.value)"
                    class="border rounded-lg p-2 text-sm bg-white">
                <option value="day">Harian</option>
                <option value="week">Mingguan</option>
                <option value="month">Bulanan</option>
                <option value="all">Semua</option>
            </select>
        </div>
    </div>

    <!-- Summary widgets -->
    <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gradient-to-r from-white to-blue-50 shadow-sm rounded-lg p-4 flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500">Total</div>
                <div class="text-lg font-bold text-gray-800">Rp {{ number_format($totalSales ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="text-2xl">🧾</div>
        </div>

        <div class="bg-white shadow-sm rounded-lg p-4 flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500">Cash</div>
                <div class="text-lg font-semibold text-gray-800">{{ $cashCount ?? 0 }} trx</div>
                <div class="text-sm text-gray-500">Rp {{ number_format($cashTotal ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="text-2xl">💵</div>
        </div>

        <div class="bg-white shadow-sm rounded-lg p-4 flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500">QR</div>
                <div class="text-lg font-semibold text-gray-800">{{ $qrCount ?? 0 }} trx</div>
                <div class="text-sm text-gray-500">Rp {{ number_format($qrTotal ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="text-2xl">📱</div>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50 text-xs text-gray-700 uppercase">
                <tr>
                    <th class="px-6 py-3 text-left">ID</th>
                    <th class="px-6 py-3 text-left">Invoice</th>
                    <th class="px-6 py-3 text-left">Tanggal</th>
                    <th class="px-6 py-3 text-right">Total</th>
                    <th class="px-6 py-3 text-left">Payment</th>
                    <th class="px-6 py-3 text-center"> </th>
                </tr>
            </thead>

            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($sales as $sale)
                    <tr class="group hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $sale->id }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ $sale->invoice_no ?? ($sale->invoice_number ?? 'INV-'.$sale->id) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">{{ optional($sale->created_at)->timezone('Asia/Makassar')->format('d/m/Y H:i') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700 text-right font-medium">Rp {{ number_format($sale->total ?? 0, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700">
                            <span class="inline-flex items-center gap-2">
                                <span class="text-sm text-gray-500">{{ ucfirst(data_get($sale->meta, 'payment_type') ?? 'unknown') }}</span>
                                <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600">{{ $sale->items->count() }} items</span>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center text-sm">
                            <button wire:click="toggleDetails({{ $sale->id }})"
                                    class="inline-flex items-center px-3 py-1.5 border border-transparent rounded-md text-indigo-600 bg-indigo-50 hover:bg-indigo-100 transition"
                                    aria-expanded="{{ $openId === $sale->id ? 'true' : 'false' }}">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="{{ $openId === $sale->id ? 'M20 12H4' : 'M12 6v12m6-6H6' }}"></path>
                                </svg>
                                <span>{{ $openId === $sale->id ? 'Hide' : 'Details' }}</span>
                            </button>
                        </td>
                    </tr>

                    <!-- detail row (server-rendered, animated height) -->
                    <tr>
                        <td colspan="7" class="p-0 border-t-0">
                            <div class="overflow-hidden bg-gray-50 transition-[max-height] duration-300 ease-in-out"
                                 style="max-height: {{ $openId === $sale->id ? '1000px' : '0' }};">
                                <div class="p-6">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                        <!-- Items -->
                                        <div class="md:col-span-2">
                                            <div class="text-sm font-medium text-gray-600 mb-3">Items</div>
                                            <div class="bg-white rounded-lg border">
                                                <table class="w-full text-sm">
                                                    <thead>
                                                        <tr class="text-left text-xs text-gray-500">
                                                            <th class="px-4 py-3">Product</th>
                                                            <th class="px-4 py-3">Unit</th>
                                                            <th class="px-4 py-3 text-center">Qty</th>
                                                            <th class="px-4 py-3 text-right">Line Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($sale->items as $item)
                                                            <tr class="border-t">
                                                                <td class="px-4 py-3">{{ $item->name ?? optional($item->product)->name ?? 'Product #'.$item->product_id }}</td>
                                                                <td class="px-4 py-3">Rp {{ number_format($item->unit_price ?? $item->price ?? 0, 0, ',', '.') }}</td>
                                                                <td class="px-4 py-3 text-center">{{ $item->quantity ?? $item->qty ?? 1 }}</td>
                                                                <td class="px-4 py-3 text-right font-medium">Rp {{ number_format($item->line_total ?? $item->subtotal ?? (($item->unit_price ?? $item->price ?? 0) * ($item->quantity ?? $item->qty ?? 1)), 0, ',', '.') }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td class="px-4 py-3 text-sm text-gray-500" colspan="4">No items</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Payments & Summary -->
                                        <div>
                                            <div class="text-sm font-medium text-gray-600 mb-3">Payments</div>
                                            <div class="bg-white rounded-lg border p-4 mb-4">
                                                @if($sale->payments && $sale->payments->count())
                                                    <div class="space-y-3">
                                                        @foreach($sale->payments as $payment)
                                                            @php
                                                                $amount = $payment->amount ?? data_get($payment->meta, 'amount', 0);
                                                                $change = data_get($payment->meta, 'change', data_get($payment->meta, 'kembalian', 0));
                                                            @endphp
                                                            <div class="flex items-center justify-between">
                                                                <div class="text-sm text-gray-700">{{ ucfirst($payment->method ?? 'cash') }}</div>
                                                                <div class="text-sm font-medium text-gray-800">Rp {{ number_format($amount,0,',','.') }}</div>
                                                            </div>
                                                            <div class="text-xs text-gray-500">Change: Rp {{ number_format($change ?? 0,0,',','.') }} @if($payment->reference) • Ref: {{ $payment->reference }} @endif</div>
                                                            <hr class="my-2" />
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div class="text-sm text-gray-500">No payments recorded</div>
                                                @endif
                                            </div>

                                            <div class="bg-gradient-to-b from-white to-gray-50 rounded-lg p-4 text-right">
                                                <div class="text-sm text-gray-600">Subtotal</div>
                                                <div class="text-lg font-semibold text-gray-800">Rp {{ number_format($sale->sub_total ?? $sale->subTotal ?? 0,0,',','.') }}</div>
                                                <div class="text-sm text-gray-600 mt-2">Total</div>
                                                <div class="text-2xl font-bold text-gray-900">Rp {{ number_format($sale->total ?? 0,0,',','.') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-6 py-8 text-center text-sm text-gray-500" colspan="7">Tidak ada data penjualan untuk filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="p-4 border-t bg-white">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-500">Showing {{ $sales->firstItem() ?? 0 }} - {{ $sales->lastItem() ?? 0 }} of {{ $sales->total() ?? 0 }}</div>
                <div>
                    {{ $sales->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
