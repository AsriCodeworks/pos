<?php

namespace App\Livewire\Pos;

use Livewire\Component;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use App\Models\Shift;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class Checkout extends Component
{
    public $cart = [];
    public $paymentType = 'cash';
    public $paymentAmount = 0;

    public function getTotalProperty()
    {
        return collect($this->cart)->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    public function updatedPaymentType($value)
    {
        // Payment amount tetap bisa diisi manual
    }

    public function updatedPaymentAmount($value)
    {
        // Payment amount tetap bisa diisi manual
    }

    public function addToCart($productId)
    {
        $product = Product::findOrFail($productId);

        if ($product->stock < 1) {
            $this->dispatch('alert', type: 'error', message: 'Produk habis!');
            return;
        }

        if (isset($this->cart[$productId])) {
            if ($this->cart[$productId]['quantity'] + 1 > $product->stock) {
                $this->dispatch('alert', type: 'error', message: 'Stok tidak mencukupi!');
                return;
            }
            $this->cart[$productId]['quantity']++;
        } else {
            $this->cart[$productId] = [
                'name' => $product->name,
                'price' => $product->price,
                'quantity' => 1,
            ];
        }

        $this->dispatch('cart-updated');
    }

    public function removeFromCart($productId)
    {
        unset($this->cart[$productId]);
        $this->dispatch('cart-updated');
    }

    public function updateQuantity($productId, $quantity)
    {
        $product = Product::findOrFail($productId);

        if ($quantity < 1) {
            $this->removeFromCart($productId);
            return;
        }

        if ($quantity > $product->stock) {
            $this->dispatch('alert', type: 'error', message: 'Stok tidak mencukupi!');
            return;
        }

        $this->cart[$productId]['quantity'] = $quantity;
        $this->dispatch('cart-updated');
    }

    public function checkout()
    {
        if (empty($this->cart)) {
            $this->dispatch('alert', type: 'error', message: 'Keranjang kosong!');
            return;
        }

        if ($this->paymentType === 'cash' && $this->paymentAmount < $this->total) {
            $this->dispatch('alert', type: 'error', message: 'Nominal pembayaran kurang dari total!');
            return;
        }

        foreach ($this->cart as $productId => $item) {
            $product = Product::findOrFail($productId);
            if ($item['quantity'] > $product->stock) {
                $this->dispatch('alert', type: 'error', message: "Stok produk {$product->name} tidak cukup!");
                return;
            }
        }

        DB::beginTransaction();

        try {
            $user = Auth::user();
            if (!$user) {
                throw new \Exception('User tidak ditemukan!');
            }

            $shift = Shift::where('user_id', $user->id)
                ->whereNull('ended_at')
                ->first();

            if (!$shift) {
                throw new \Exception('Shift kasir belum dimulai!');
            }

            $sale = Sale::create([
                'invoice_no' => 'INV-' . now()->format('YmdHis'),
                'user_id' => $user->id,
                'shift_id' => $shift->id,
                'sub_total' => $this->total,
                'tax' => 0,
                'discount' => 0,
                'total' => $this->total,
                'status' => 'paid',
                'notes' => 'Checkout via POS',
                'meta' => ['payment_type' => $this->paymentType],
            ]);

            foreach ($this->cart as $productId => $item) {
                $product = Product::findOrFail($productId);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $productId,
                    'name' => $product->name,
                    'unit_price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'discount' => 0,
                    'tax' => 0,
                    'line_total' => $item['price'] * $item['quantity'],
                ]);

                $product->decrement('stock', $item['quantity']);
            }

            Payment::create([
                'sale_id' => $sale->id,
                'user_id' => $user->id,
                'method' => $this->paymentType,
                'amount' => $this->paymentAmount ?: $this->total,
                'reference' => null,
                'meta' => [],
            ]);

            $this->reset(['cart', 'paymentAmount']);

            DB::commit();

            $this->dispatch('alert', type: 'success', message: 'Transaksi berhasil disimpan!');
            $this->dispatch('cart-updated');
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->dispatch('alert', type: 'error', message: 'Checkout gagal: '.$e->getMessage());
        }
    }

    public function render()
    {
        $products = Product::where('stock', '>', 0)->get();
        $total = $this->total;

        return view('livewire.pos.checkout', compact('products', 'total'));
    }
}
