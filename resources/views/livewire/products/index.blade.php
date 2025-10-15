<div class="p-4">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Manajemen Produk</h2>

    {{-- Notifikasi --}}
    @if (session()->has('message'))
        <div class="bg-green-100 text-green-800 border border-green-300 p-3 mb-4 rounded-lg text-sm">
            {{ session('message') }}
        </div>
    @endif

    {{-- Form Tambah / Edit Produk --}}
    @php $formKey = $editMode ? 'edit-'.$product_id : 'create' @endphp
    <form wire:submit.prevent="save" wire:key="{{ $formKey }}" class="bg-white p-5 rounded-xl shadow-md space-y-4 mb-8">
        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Produk</label>
                <input type="text"
                    wire:model="name"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2.5 text-sm"
                    placeholder="{{ $editMode ? '' : 'Masukkan nama produk' }}">
                @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Harga</label>
                <input type="number"
                    wire:model="price"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2.5 text-sm"
                    placeholder="{{ $editMode ? '' : 'Masukkan harga' }}">
                @error('price') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Stok</label>
                <input type="number"
                    wire:model="stock"
                    class="w-full border-gray-300 focus:ring-blue-500 focus:border-blue-500 rounded-lg p-2.5 text-sm"
                    placeholder="{{ $editMode ? '' : 'Masukkan stok' }}">
                @error('stock') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg transition text-sm">
                {{ $editMode ? 'Perbarui Produk' : 'Tambah Produk' }}
            </button>

            @if ($editMode)
                <button type="button"
                    wire:click="cancel"
                    class="bg-gray-400 hover:bg-gray-500 text-white px-5 py-2 rounded-lg transition text-sm">
                    Batal
                </button>
            @endif
        </div>
    </form>

    {{-- Daftar Produk dalam Grid --}}
    @if ($products->count() > 0)
        <div class="grid sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach ($products as $product)
                <div class="border border-gray-200 rounded-xl shadow-sm p-4 flex flex-col justify-between bg-white hover:shadow-lg transition">
                    <div>
                        <h3 class="font-semibold text-lg text-gray-800">{{ $product->name }}</h3>
                        <p class="text-sm text-gray-500 mt-1">Harga: <span class="font-medium text-gray-700">Rp {{ number_format($product->price, 0, ',', '.') }}</span></p>
                        <p class="text-sm text-gray-500">Stok: <span class="font-medium text-gray-700">{{ $product->stock }}</span></p>
                    </div>

                    <div class="flex justify-end gap-2 mt-3">
                        <button wire:click="edit({{ $product->id }})"
                            class="bg-yellow-400 hover:bg-yellow-500 text-white text-sm px-3 py-1 rounded">
                            Edit
                        </button>
                        <button wire:click="delete({{ $product->id }})"
                            onclick="return confirm('Yakin ingin menghapus produk ini?')"
                            class="bg-red-500 hover:bg-red-600 text-white text-sm px-3 py-1 rounded">
                            Hapus
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-6 text-gray-500 bg-gray-50 rounded-lg border border-gray-200">
            Belum ada produk yang ditambahkan.
        </div>
    @endif
</div>
