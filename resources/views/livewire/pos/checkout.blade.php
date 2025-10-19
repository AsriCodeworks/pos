<div>
    <div class="p-4 sm:p-6 lg:p-8">
        <h2 class="text-2xl font-bold mb-6 text-gray-800 flex items-center gap-2">
            🧾 POS Checkout
        </h2>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Products List -->
            <x-pos.products :products="$products" />

            <!-- Cart Section -->
            <div class="bg-white shadow rounded-lg p-4">
                <h3 class="font-semibold text-lg mb-3 text-gray-700 flex items-center gap-1">
                    🛒 Cart
                </h3>

                @if(empty($cart))
                    <p class="text-gray-500 italic">Cart is empty.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm border border-gray-200">
                            <thead class="bg-gray-100 text-gray-700">
                                <tr>
                                    <th class="py-2 px-3">Product</th>
                                    <th class="py-2 px-3 text-center">Qty</th>
                                    <th class="py-2 px-3 text-right">Price</th>
                                    <th class="py-2 px-3 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cart as $id => $item)
                                    <tr class="border-t hover:bg-gray-50">
                                        <td class="py-2 px-3">{{ $item['name'] }}</td>
                                        <td class="py-2 px-3 text-center">
                                            <input 
                                                type="number"
                                                min="1"
                                                value="{{ $item['quantity'] }}"
                                                wire:change="updateQuantity({{ $id }}, $event.target.value)"
                                                class="border rounded w-16 text-center focus:ring focus:ring-blue-200 focus:outline-none">
                                        </td>
                                        <td class="py-2 px-3 text-right font-medium">
                                            Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-2 px-3 text-center">
                                            <button 
                                                wire:click="removeFromCart({{ $id }})"
                                                class="text-red-500 hover:text-red-600 text-sm font-semibold">
                                                ✕
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Payment Section -->
                    <form wire:submit.prevent="confirmCheckout" class="mt-6 space-y-3">
                        <p class="font-bold text-gray-800 text-lg">
                            Total: <span class="text-blue-600">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </p>

                        <div>
                            <label class="block text-gray-600 text-sm font-medium mb-1">Payment Type:</label>
                            <select name="paymentType"
                                    wire:model="paymentType"
                                    wire:change="setPaymentType($event.target.value)"
                                    class="border rounded-lg p-2 w-full focus:ring focus:ring-blue-200 focus:outline-none">
                                <option value="cash">Cash</option>
                                <option value="qr">QR</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-600 text-sm font-medium mb-1">Payment Amount:</label>
                            <input type="number"
                                   name="paymentAmount"
                                   wire:model="paymentAmount"
                                   @if($paymentType === 'qr') readonly @endif
                                   class="border rounded-lg p-2 w-full focus:ring focus:ring-blue-200 focus:outline-none {{ $paymentType === 'qr' ? 'bg-gray-100' : '' }}"

                                   placeholder="Masukkan jumlah pembayaran">
                            @if($paymentType === 'cash')
                                <p class="mt-2 text-sm font-semibold">
                                    Kembalian: <span class="text-green-600">Rp {{ number_format($change, 0, ',', '.') }}</span>
                                </p>
                            @endif
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-blue-700 transition disabled:opacity-50">
                                <span wire:loading.remove>✅ Checkout</span>
                                <span wire:loading>⏳ Processing...</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal konfirmasi -->
    @if($confirming)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="bg-white rounded-lg shadow-lg w-96 p-6">
                <h3 class="text-lg font-semibold mb-4">Konfirmasi Pembayaran</h3>

                <div class="space-y-2 text-sm text-gray-700">
                    <div>Total: <span class="font-semibold">Rp {{ number_format($total, 0, ',', '.') }}</span></div>
                    <div>Payment Type: <span class="font-semibold">{{ ucfirst($paymentType) }}</span></div>
                    <div>
                        Payment Amount:
                        <span class="font-semibold">
                            {{-- jika null tampilkan '-' agar tidak menampilkan 0 --}}
                            @if($paymentAmount === null || $paymentAmount === '')
                                -
                            @else
                                Rp {{ number_format((float)$paymentAmount, 0, ',', '.') }}
                            @endif
                        </span>
                    </div>
                    @if($paymentType === 'cash')
                        <div class="text-green-600 font-semibold">Kembalian: Rp {{ number_format($change, 0, ',', '.') }}</div>
                    @endif
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button wire:click="cancelConfirm" class="px-4 py-2 border rounded-md bg-white">Batal</button>
                    <button wire:click="finalizeCheckout" wire:loading.attr="disabled" class="px-4 py-2 bg-blue-600 text-white rounded-md">
                        <span wire:loading.remove>Konfirmasi & Selesai</span>
                        <span wire:loading>Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- tambah script kecil untuk menerima event dan memaksa input dikosongkan --}}
    <script>
        window.addEventListener('clear-payment-input', () => {
            const el = document.querySelector('input[name="paymentAmount"]');
            if (!el) return;
            el.value = '';
            el.dispatchEvent(new Event('input', { bubbles: true }));
        });

        window.addEventListener('reset-pos-form', () => {
            const inEl = document.querySelector('input[name="paymentAmount"]');
            if (inEl) {
                inEl.value = '';
                inEl.dispatchEvent(new Event('input', { bubbles: true }));
            }

            const sel = document.querySelector('select[name="paymentType"]');
            if (sel) {
                sel.value = 'cash';
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                sel.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    </script>
</div>
