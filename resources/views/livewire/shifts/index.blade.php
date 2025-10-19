<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <!-- Status Message -->
    @if(session()->has('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-800 rounded">
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div class="mb-4 p-4 bg-red-100 text-red-800 rounded">
            {{ session('error') }}
        </div>
    @endif

    <!-- Card: Shift Actions -->
    <div class="bg-white shadow rounded-lg p-6 mb-6">
        @if(!$activeShift)
            <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4">
                <input type="number" wire:model="starting_balance" placeholder="Saldo awal"
                       class="border rounded px-3 py-2 w-full sm:w-64 focus:outline-none focus:ring focus:border-blue-300">
                <button wire:click="startShift"
                        class="mt-2 sm:mt-0 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow">
                    Mulai Shift
                </button>
            </div>
        @else
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-medium">Shift sedang berjalan sejak: <span class="text-blue-600">{{ $activeShift->started_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }}</span></p>
                    <p>Saldo Awal: <strong>{{ number_format($activeShift->starting_balance) }}</strong></p>
                </div>
                <div class="flex items-center gap-3">
                    <button wire:click="endShift"
                            class="mt-2 sm:mt-0 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded shadow">
                        Tutup Shift
                    </button>
                </div>
            </div>
        @endif
    </div>

    <!-- Card: Riwayat Shift -->
    <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-medium">Riwayat Shift</h3>

            @role('admin')
                <div class="flex items-center space-x-2">
                    <a href="{{ route('shifts.user.summary') }}"
                       class="inline-flex items-center gap-2 px-3 py-2 bg-indigo-600 text-white rounded shadow hover:bg-indigo-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18M3 17h18"/></svg>
                        <span class="text-sm">User Summaries</span>
                    </a>
                </div>
            @endrole
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mulai</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Selesai</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo Awal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($shifts as $shift)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">{{ $shift->id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $shift->started_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $shift->ended_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ number_format($shift->starting_balance) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                    {{ $shift->status == 'open' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                    {{ ucfirst($shift->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-500">Belum ada shift</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
