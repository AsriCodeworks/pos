<x-app-layout>
    <style>[x-cloak]{display:none!important;}</style>
    <script>
        if (typeof window.Alpine === 'undefined') {
            const s = document.createElement('script');
            s.src = 'https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js';
            s.defer = true;
            document.head.appendChild(s);
        }
    </script>

    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <header class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-2xl font-semibold text-gray-800">Summary Shift #{{ $shift->id }}</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Cashier: {{ optional($shift->user)->name ?? 'User #'.$shift->user_id }}
                    • Start: {{ optional($shift->started_at)->timezone($tz)->format('d M Y H:i') ?? '-' }}
                    • End: {{ optional($shift->ended_at)->timezone($tz)->format('d M Y H:i') ?? '—' }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <form method="get" class="flex items-center gap-2" role="search" aria-label="Per page selector">
                    <label class="sr-only">Per page</label>
                    <select name="perPage" onchange="this.form.submit()" class="border rounded px-2 py-1 text-sm bg-white">
                        @foreach([5,10,25,50] as $opt)
                            <option value="{{ $opt }}" @if((int)($perPage ?? 10) === $opt) selected @endif>{{ $opt }}</option>
                        @endforeach
                    </select>
                </form>

                <a href="{{ url()->previous() }}" onclick="event.preventDefault(); history.back();" class="inline-flex items-center px-3 py-1.5 bg-gray-100 rounded text-sm hover:bg-gray-200">Back</a>
            </div>
        </header>

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
            <div class="bg-white border rounded-lg p-4">
                <div class="text-xs text-gray-500">Total Sales</div>
                <div class="mt-2 text-xl font-semibold text-gray-800">Rp {{ number_format($totalSalesAmount,0,',','.') }}</div>
                <div class="text-sm text-gray-400 mt-1">{{ $transactionCount }} transaksi</div>
            </div>

            <div class="bg-white border rounded-lg p-4">
                <div class="text-xs text-gray-500">Total Payments</div>
                <div class="mt-2 text-xl font-semibold text-gray-800">Rp {{ number_format($paymentsTotal,0,',','.') }}</div>
                <div class="text-sm text-gray-400 mt-1">Change: Rp {{ number_format($changeTotal,0,',','.') }}</div>
            </div>

            <div class="bg-white border rounded-lg p-4">
                <div class="text-xs text-gray-500">By Payment Method</div>
                <ul class="mt-2 space-y-1 text-sm text-gray-700">
                    @forelse($byMethod as $method => $data)
                        <li class="flex justify-between">
                            <span class="capitalize">{{ $method }}</span>
                            <span class="font-medium">Rp {{ number_format($data['amount'],0,',','.') }} <span class="text-xs text-gray-400">({{ $data['count'] }})</span></span>
                        </li>
                    @empty
                        <li class="text-gray-400">No payments</li>
                    @endforelse
                </ul>
            </div>
        </section>

        <section class="bg-white border rounded-lg p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-medium text-gray-800">Daftar Transaksi</h2>
                <div class="text-xs text-gray-500 hidden sm:block">Showing {{ $sales->firstItem() ?? 0 }} - {{ $sales->lastItem() ?? 0 }} of {{ $sales->total() ?? 0 }}</div>
            </div>

            <!-- mobile: card list -->
            <div class="space-y-3 md:hidden">
                @forelse($sales as $s)
                    <article x-data="{open:false}" x-cloak class="border rounded-lg p-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-gray-800 truncate">{{ $s->invoice_no ?? ($s->invoice_number ?? 'INV-'.$s->id) }}</div>
                                <div class="text-xs text-gray-500 mt-1">{{ optional($s->created_at)->timezone($tz)->format('d M Y H:i') }}</div>
                                <div class="text-sm text-gray-700 mt-2">Rp {{ number_format($s->total ?? 0,0,',','.') }}</div>
                            </div>

                            <button @click="open = !open" :aria-expanded="open.toString()" class="ml-2 inline-flex items-center px-3 py-1 rounded bg-indigo-600 text-white text-sm">
                                <span x-text="open ? 'Hide' : 'Details'"></span>
                            </button>
                        </div>

                        <div x-show="open" x-transition class="mt-3 text-sm text-gray-700">
                            <div class="font-medium mb-2">Items</div>
                            @forelse($s->items as $item)
                                <div class="flex justify-between border-t pt-2 mt-2">
                                    <div class="truncate">{{ $item->name ?? optional($item->product)->name ?? 'Product #'.$item->product_id }}</div>
                                    <div class="ml-4">Rp {{ number_format($item->line_total ?? $item->subtotal ?? (($item->unit_price ?? $item->price ?? 0) * ($item->quantity ?? $item->qty ?? 1)),0,',','.') }}</div>
                                </div>
                            @empty
                                <div class="text-gray-500">No items</div>
                            @endforelse

                            <div class="mt-3">
                                <div class="font-medium">Payments</div>
                                @if($s->payments && $s->payments->count())
                                    @foreach($s->payments as $p)
                                        <div class="flex justify-between text-sm mt-1">
                                            <div class="capitalize">{{ $p->method ?? 'cash' }}</div>
                                            <div class="font-medium">Rp {{ number_format($p->amount ?? data_get($p->meta,'amount',0),0,',','.') }}</div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="text-gray-500">No payments</div>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="text-center py-6 text-gray-500">Tidak ada transaksi pada shift ini.</div>
                @endforelse
            </div>

            <!-- desktop: table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm divide-y">
                    <thead>
                        <tr class="text-left text-xs text-gray-600">
                            <th class="px-4 py-2">Invoice</th>
                            <th class="px-4 py-2">Waktu</th>
                            <th class="px-4 py-2 text-right">Total</th>
                            <th class="px-4 py-2">Payments</th>
                            <th class="px-4 py-2 text-center">Details</th>
                        </tr>
                    </thead>

                    @forelse($sales as $s)
                        <tbody x-data="{open:false}" x-cloak class="bg-white">
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $s->invoice_no ?? ($s->invoice_number ?? 'INV-'.$s->id) }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ optional($s->created_at)->timezone($tz)->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($s->total ?? 0,0,',','.') }}</td>
                                <td class="px-4 py-3 text-sm">
                                    @if($s->payments && $s->payments->count())
                                        @foreach($s->payments as $p)
                                            <div class="flex justify-between">
                                                <div class="capitalize">{{ $p->method ?? 'cash' }}</div>
                                                <div class="font-medium">Rp {{ number_format($p->amount ?? data_get($p->meta,'amount',0),0,',','.') }}</div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="text-gray-400">No payments</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button @click="open = !open" :aria-expanded="open.toString()" class="px-3 py-1 rounded bg-indigo-600 text-white text-sm">Details</button>
                                </td>
                            </tr>

                            <tr x-show="open" x-cloak>
                                <td colspan="5" class="p-4 bg-gray-50">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div class="md:col-span-2">
                                            <div class="font-medium text-gray-700 mb-2">Items</div>
                                            <div class="border rounded">
                                                <table class="w-full text-sm">
                                                    <thead class="bg-white">
                                                        <tr class="text-left text-xs text-gray-600">
                                                            <th class="px-3 py-2">Product</th>
                                                            <th class="px-3 py-2">Unit</th>
                                                            <th class="px-3 py-2 text-center">Qty</th>
                                                            <th class="px-3 py-2 text-right">Line Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($s->items as $item)
                                                            <tr class="border-t">
                                                                <td class="px-3 py-2">{{ $item->name ?? optional($item->product)->name ?? 'Product #'.$item->product_id }}</td>
                                                                <td class="px-3 py-2">Rp {{ number_format($item->unit_price ?? $item->price ?? 0,0,',','.') }}</td>
                                                                <td class="px-3 py-2 text-center">{{ $item->quantity ?? $item->qty ?? 1 }}</td>
                                                                <td class="px-3 py-2 text-right font-medium">Rp {{ number_format($item->line_total ?? $item->subtotal ?? (($item->unit_price ?? $item->price ?? 0) * ($item->quantity ?? $item->qty ?? 1)),0,',','.') }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="4" class="px-3 py-2 text-gray-500">No items</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="font-medium text-gray-700 mb-2">Payments</div>
                                            <div class="border rounded p-3 text-sm">
                                                @if($s->payments && $s->payments->count())
                                                    @foreach($s->payments as $p)
                                                        <div class="flex justify-between mb-1">
                                                            <div class="capitalize">{{ $p->method ?? 'cash' }}</div>
                                                            <div class="font-medium">Rp {{ number_format($p->amount ?? data_get($p->meta,'amount',0),0,',','.') }}</div>
                                                        </div>
                                                        <div class="text-xs text-gray-500 mb-2">Change: Rp {{ number_format(data_get($p->meta,'change', data_get($p->meta,'kembalian',0)),0,',','.') }} @if($p->reference) • Ref: {{ $p->reference }} @endif</div>
                                                    @endforeach
                                                @else
                                                    <div class="text-gray-500">No payments recorded</div>
                                                @endif
                                            </div>

                                            <div class="text-right mt-3">
                                                <div class="text-sm text-gray-600">Subtotal</div>
                                                <div class="text-lg font-semibold">Rp {{ number_format($s->sub_total ?? $s->subTotal ?? $s->items->sum(fn($i) => $i->subtotal ?? (($i->unit_price ?? $i->price ?? 0) * ($i->quantity ?? $i->qty ?? 1))),0,',','.') }}</div>
                                                <div class="mt-1 text-xl font-bold">Rp {{ number_format($s->total ?? 0,0,',','.') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Tidak ada transaksi pada shift ini.</td></tr>
                    @endforelse
                </table>
            </div>

            <div class="mt-4 flex items-center justify-between">
                <div class="text-sm text-gray-600">Showing {{ $sales->firstItem() ?? 0 }} - {{ $sales->lastItem() ?? 0 }} of {{ $sales->total() ?? 0 }}</div>
                <div>{{ $sales->links() }}</div>
            </div>
        </section>
    </div>
</x-app-layout>