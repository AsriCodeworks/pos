<?php

namespace App\Livewire\Products;

use Livewire\Component;
use App\Models\Product;

class Index extends Component
{
    public $name, $price, $stock;
    public $product_id;
    public $editMode = false;

    // 🔹 Load data saat komponen di-mount
    public function mount()
    {
        $this->resetInput();
    }

    // 🔹 Reset input form
    public function resetInput()
    {
        $this->name = '';
        $this->price = '';
        $this->stock = '';
        $this->product_id = null;
        $this->editMode = false;
    }

    // 🔹 Simpan produk baru atau update yang ada
    public function save()
    {
        $this->validate([
            'name' => 'required|min:3',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ]);

        if ($this->editMode) {
            // Update data
            $product = Product::find($this->product_id);
            $product->update([
                'name' => $this->name,
                'price' => $this->price,
                'stock' => $this->stock,
            ]);
            session()->flash('message', 'Produk berhasil diperbarui!');
        } else {
            // Simpan data baru
            Product::create([
                'name' => $this->name,
                'price' => $this->price,
                'stock' => $this->stock,
            ]);
            session()->flash('message', 'Produk berhasil ditambahkan!');
        }

        $this->resetInput();
    }

    // 🔹 Edit produk —> tampilkan di form
    public function edit($id)
    {
        $product = Product::findOrFail($id);

        $this->product_id = $product->id;
        $this->name = $product->name;
        $this->price = (int) $product->price; // ubah ke integer
        $this->stock = $product->stock;

        $this->editMode = true;
    }

    // 🔹 Hapus produk
    public function delete($id)
    {
        Product::findOrFail($id)->delete();
        session()->flash('message', 'Produk berhasil dihapus!');
    }

    // 🔹 Batalkan mode edit
    public function cancel()
    {
        $this->resetInput();
    }

    public function render()
    {
        return view('livewire.products.index', [
            'products' => Product::latest()->get()
        ]);
    }
}
