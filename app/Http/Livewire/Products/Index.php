<?php

namespace App\Livewire\Products;

use Livewire\Component;
use App\Models\Product;

class Index extends Component
{
    public $products;
    public $name, $price, $stock, $productId;
    public $editMode = false;

    protected $rules = [
        'name' => 'required|string|max:255',
        'price' => 'required|numeric|min:0',
        'stock' => 'required|integer|min:0',
    ];

    public function mount()
    {
        $this->loadProducts();
    }

    public function loadProducts()
    {
        $this->products = Product::latest()->get();
    }

    public function resetForm()
    {
        $this->name = '';
        $this->price = '';
        $this->stock = '';
        $this->productId = null;
        $this->editMode = false;
    }

    public function save()
    {
        $this->validate();

        if ($this->editMode && $this->productId) {
            // update
            $product = Product::find($this->productId);
            $product->update([
                'name' => $this->name,
                'price' => $this->price,
                'stock' => $this->stock,
            ]);
            session()->flash('message', 'Produk berhasil diperbarui.');
        } else {
            // create
            Product::create([
                'name' => $this->name,
                'price' => $this->price,
                'stock' => $this->stock,
            ]);
            session()->flash('message', 'Produk berhasil ditambahkan.');
        }

        $this->resetForm();
        $this->loadProducts();
    }

    public function edit($id)
    {
        $product = Product::find($id);
        $this->productId = $product->id;
        $this->name = $product->name;
        $this->price = $product->price;
        $this->stock = $product->stock;
        $this->editMode = true;
    }

    public function delete($id)
    {
        Product::find($id)?->delete();
        session()->flash('message', 'Produk berhasil dihapus.');
        $this->loadProducts();
    }

    public function render()
    {
        return view('livewire.products.index');
    }
}
