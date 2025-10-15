<div>
    <x-app-layout>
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
        <form wire:submit.prevent="checkout" class="mt-6 space-y-3">
            <p class="font-bold text-gray-800 text-lg">
                Total: <span class="text-blue-600">Rp {{ number_format($total, 0, ',', '.') }}</span>
            </p>

            <div>
                <label class="block text-gray-600 text-sm font-medium mb-1">Payment Type:</label>
                <select wire:model="paymentType"
                        class="border rounded-lg p-2 w-full focus:ring focus:ring-blue-200 focus:outline-none">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="qr">QR</option>
                    <option value="transfer">Transfer</option>
                </select>
            </div>

            <div>
                <label class="block text-gray-600 text-sm font-medium mb-1">Payment Amount:</label>
                <input type="number" 
                       wire:model="paymentAmount"
                       class="border rounded-lg p-2 w-full focus:ring focus:ring-blue-200 focus:outline-none"
                       placeholder="Enter payment amount">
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
    </x-app-layout>
</div>
