<div class="bg-white shadow rounded-lg p-4">
    <h3 class="font-semibold text-lg mb-3 text-gray-700 flex items-center gap-1">
        🛍️ Products
    </h3>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
        @foreach($products as $product)
            <div 
                class="border border-gray-200 rounded-lg p-3 cursor-pointer hover:bg-blue-50 hover:shadow-sm transition"
                wire:click="addToCart({{ $product->id }})">
                <h4 class="font-medium text-gray-800 text-sm truncate">{{ $product->name }}</h4>
                <p class="text-gray-500 text-xs">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                <p class="text-gray-400 text-xs">Stock: {{ $product->stock }}</p>
            </div>
        @endforeach
    </div>
</div>
