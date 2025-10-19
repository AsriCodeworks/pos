<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <style>[x-cloak]{display:none!important;}</style>
    <script>
        if (typeof window.Alpine === 'undefined') {
            const s = document.createElement('script');
            s.src = 'https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js';
            s.defer = true;
            document.head.appendChild(s);
        }
    </script>

    <!-- Toolbar: mobile-first, sticky on scroll -->
    <div class="mb-4">
        <div class="sticky top-4 z-30 bg-white/95 backdrop-blur-sm border border-transparent rounded-lg p-3 shadow-sm flex flex-col sm:flex-row sm:items-center gap-3">
            <!-- Back button -->
            <div class="flex items-center mr-2">
                <a href="{{ url()->previous() }}" onclick="event.preventDefault(); history.back();" class="inline-flex items-center px-3 py-2 bg-gray-100 rounded-lg text-sm hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-200" aria-label="Kembali">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    Back
                </a>
            </div>

            <div class="flex-1 min-w-0">
                <h2 class="text-base font-semibold text-gray-800 truncate">User / Shift Sales Summary</h2>
                <p class="text-xs text-gray-500 truncate">Filter by user & periode — waktu ditampilkan {{ $tz ?? 'UTC+8' }}</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                <label for="user-select" class="sr-only">Pilih user</label>
                <select id="user-select" wire:model="userId" wire:change="onFilterChanged"
                    class="w-full sm:w-56 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>

                <select wire:model="period" wire:change="onFilterChanged"
                    class="w-full sm:w-36 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="day">Harian</option>
                    <option value="week">Mingguan</option>
                    <option value="month">Bulanan</option>
                    <option value="all">Semua</option>
                </select>

                <select wire:model="perPage" wire:change="onFilterChanged"
                    class="w-full sm:w-28 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="5">5</option>
                    <option value="10">10</option>
                    <option value="25">25</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Summary cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white border rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-xs text-gray-500">Total</div>
                    <div class="text-lg sm:text-2xl font-semibold text-gray-900 mt-1">Rp {{ number_format($shifts->getCollection()->sum(fn($s) => $s->agg['totalSales']),0,',','.') }}</div>
                    <div class="text-xs text-gray-500 mt-1">{{ $shifts->getCollection()->sum(fn($s) => $s->agg['transactions']) }} transaksi</div>
                </div>
                <div class="ml-3 text-indigo-600 bg-indigo-50 rounded-full w-10 h-10 flex items-center justify-center text-lg shadow-inner">Rp</div>
            </div>
        </div>

        <div class="bg-white border rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-xs text-gray-500">Payments</div>
                    <div class="text-lg sm:text-2xl font-semibold text-gray-900 mt-1">Rp {{ number_format($shifts->getCollection()->sum(fn($s) => $s->agg['paymentsTotal']),0,',','.') }}</div>
                    <div class="text-xs text-gray-500 mt-1">Change: Rp {{ number_format($shifts->getCollection()->sum(fn($s) => $s->agg['changeTotal']),0,',','.') }}</div>
                </div>
                <div class="ml-3 text-green-600 bg-green-50 rounded-full w-10 h-10 flex items-center justify-center text-lg">💳</div>
            </div>
        </div>

        <div class="bg-white border rounded-xl p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-xs text-gray-500">Shifts shown</div>
                    <div class="text-lg sm:text-2xl font-semibold text-gray-900 mt-1">{{ $shifts->total() }}</div>
                    <div class="text-xs text-gray-500 mt-1">User: {{ optional($users->firstWhere('id', $selectedUser))->name ?? '—' }}</div>
                </div>
                <div class="ml-3 text-orange-600 bg-orange-50 rounded-full w-10 h-10 flex items-center justify-center text-lg">👤</div>
            </div>
        </div>
    </div>

    <!-- Mobile list (default) -->
    <div class="space-y-3 md:hidden">
        @forelse($shifts as $shift)
            <article x-data="{ open:false }" x-cloak class="border rounded-2xl p-4 bg-white shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <div class="text-sm font-medium text-gray-800">Shift #{{ $shift->id }}</div>
                            <div class="text-xs text-gray-400 truncate">{{ optional($shift->started_at)->timezone($tz)->format('d M Y H:i') }}</div>
                        </div>

                        <div class="mt-3 text-sm text-gray-700">
                            <div class="flex items-baseline justify-between">
                                <div class="text-xs text-gray-500">Sales</div>
                                <div class="text-sm font-semibold">Rp {{ number_format($shift->agg['totalSales'] ?? 0,0,',','.') }}</div>
                            </div>
                            <div class="flex items-baseline justify-between mt-1">
                                <div class="text-xs text-gray-500">Payments</div>
                                <div class="text-xs text-gray-600">Rp {{ number_format($shift->agg['paymentsTotal'] ?? 0,0,',','.') }}</div>
                            </div>
                        </div>

                        <div class="mt-2 text-xs text-gray-500">{{ $shift->agg['transactions'] ?? 0 }} transaksi • Change Rp {{ number_format($shift->agg['changeTotal'] ?? 0,0,',','.') }}</div>
                    </div>

                    <div class="flex flex-col items-end gap-2">
                        <a href="{{ route('shifts.summary', $shift->id) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300" aria-label="View shift {{ $shift->id }}">View</a>

                        <button @click="open = !open" :aria-expanded="open.toString()" class="text-xs text-gray-600 hover:text-gray-800 focus:outline-none">
                            <span x-text="open ? 'Hide details' : 'Details'"></span>
                        </button>
                    </div>
                </div>

                <div x-show="open" x-transition class="mt-3 text-sm text-gray-700 border-t pt-3">
                    <div class="font-medium mb-2">Items (sample)</div>
                    @if(isset($shift->items_preview) && count($shift->items_preview))
                        @foreach($shift->items_preview as $it)
                            <div class="flex justify-between py-2 border-b last:border-b-0">
                                <div class="truncate text-sm">{{ $it['name'] ?? 'Product #'.$it['product_id'] }}</div>
                                <div class="ml-3 text-sm font-medium">Rp {{ number_format($it['line_total'] ?? 0,0,',','.') }}</div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-gray-500">Detail transaksi tersedia di halaman shift.</div>
                    @endif
                </div>
            </article>
        @empty
            <div class="text-center py-6 text-gray-500">No shifts found for this user / period.</div>
        @endforelse
    </div>

    <!-- Desktop / tablet table -->
    <div class="hidden md:block bg-white border rounded-xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs text-gray-600 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Shift ID</th>
                        <th class="px-4 py-3 text-left">Start</th>
                        <th class="px-4 py-3 text-left">End</th>
                        <th class="px-4 py-3 text-right">Starting</th>
                        <th class="px-4 py-3 text-right">Total Sales</th>
                        <th class="px-4 py-3 text-right">Payments</th>
                        <th class="px-4 py-3 text-right">Change</th>
                        <th class="px-4 py-3 text-center">Tx</th>
                        <th class="px-4 py-3 text-center">Actions</th>
                    </tr>
                </thead>

                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($shifts as $shift)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">{{ $shift->id }}</td>
                            <td class="px-4 py-3">{{ optional($shift->started_at)->timezone($tz)->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $shift->ended_at ? optional($shift->ended_at)->timezone($tz)->format('d M Y H:i') : '-' }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($shift->starting_balance ?? 0,0,',','.') }}</td>
                            <td class="px-4 py-3 text-right font-medium">Rp {{ number_format($shift->agg['totalSales'] ?? 0,0,',','.') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($shift->agg['paymentsTotal'] ?? 0,0,',','.') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($shift->agg['changeTotal'] ?? 0,0,',','.') }}</td>
                            <td class="px-4 py-3 text-center">{{ $shift->agg['transactions'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('shifts.summary', $shift->id) }}" class="inline-flex items-center px-3 py-1 bg-indigo-600 text-white text-sm rounded-lg">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-gray-500">No shifts found for this user / period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t flex items-center justify-between">
            <div class="text-sm text-gray-600">Showing {{ $shifts->firstItem() ?? 0 }} - {{ $shifts->lastItem() ?? 0 }} of {{ $shifts->total() ?? 0 }}</div>
            <div>{{ $shifts->links() }}</div>
        </div>
    </div>
</div>