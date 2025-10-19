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

    // modal confirming
    public $confirming = false;

    // simpan kembalian agar mudah diakses di blade dan saat menyimpan payment
    public $change = 0;

    // tambahkan listener agar $refresh memanggil method refreshData
    protected $listeners = [
        '$refresh' => 'refreshData',
    ];

    public function getTotalProperty()
    {
        return collect($this->cart)->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    public function getChangeProperty()
    {
        $payment = (float) $this->paymentAmount;
        $total = (float) $this->total;

        if ($this->paymentType !== 'cash') {
            return 0;
        }

        return max(0, $payment - $total);
    }

    // hapus atau ubah method updatedPaymentType => gunakan setPaymentType publik
    public function setPaymentType($value)
    {
        // set property secara eksplisit
        $this->paymentType = $value;

        if ($value === 'qr') {
            $this->paymentAmount = (float) $this->total;
        } else {
            // kembalikan ke editable ketika bukan qr
            $this->paymentAmount = 0;
        }

        // sinkron helper dan hitung ulang tampilan
        $this->updateQrPaymentAmount();
        $this->refreshData();
    }

    /**
     * Jika cart berubah (qty/add/remove) dan saat ini paymentType = 'qr',
     * update juga paymentAmount agar selalu menyamai total.
     */
    public function updatedCart()
    {
        $this->updateQrPaymentAmount();
    }

    public function updatedPaymentAmount($value)
    {
        // nothing
    }

    protected function updateQrPaymentAmount()
    {
        if ($this->paymentType === 'qr') {
            // pastikan selalu sinkron ketika QR
            $this->paymentAmount = (float) $this->total;
        }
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

        // update paymentAmount jika sedang QR
        $this->updateQrPaymentAmount();

        $this->dispatch('cart-updated');
    }

    public function removeFromCart($productId)
    {
        unset($this->cart[$productId]);

        // update paymentAmount jika sedang QR
        $this->updateQrPaymentAmount();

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

        // update paymentAmount jika sedang QR
        $this->updateQrPaymentAmount();

        $this->dispatch('cart-updated');
    }

    /**
     * Tahap 1: user menekan tombol Checkout -> buka modal konfirmasi.
     */
    public function confirmCheckout()
    {
        if (empty($this->cart)) {
            $this->dispatch('alert', type: 'error', message: 'Keranjang kosong!');
            return;
        }

        if ($this->paymentType === 'cash' && (float)$this->paymentAmount < $this->total) {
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

        // hitung kembalian lalu tampilkan modal
        $this->change = $this->paymentType === 'cash'
            ? max(0, (float) $this->paymentAmount - (float) $this->total)
            : 0;

        $this->confirming = true;
    }

    public function cancelConfirm()
    {
        $this->confirming = false;
    }

    /**
     * Tahap 2: user mengkonfirmasi di modal -> finalisasi transaksi.
     */
    public function finalizeCheckout()
    {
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
                'meta' => $this->paymentType === 'cash' ? ['change' => $this->change] : [],
            ]);

            $this->reset(['cart', 'paymentAmount']);
            $this->confirming = false;
            $this->change = 0;

            DB::commit();

            $this->dispatch('alert', type: 'success', message: 'Transaksi berhasil disimpan!');
            $this->dispatch('cart-updated');
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->dispatch('alert', type: 'error', message: 'Checkout gagal: '.$e->getMessage());
        }
    }

    // method yang dipanggil ketika $refresh event diterima
    public function refreshData()
    {
        // hitung ulang kembalian untuk tampilan
        $this->change = $this->paymentType === 'cash'
            ? max(0, (float) $this->paymentAmount - (float) $this->total)
            : 0;

        // jika masih di mode QR, pastikan paymentAmount selalu sama dengan total
        if ($this->paymentType === 'qr') {
            $this->paymentAmount = (float) $this->total;
        }
    }

    public function render()
    {
        $products = Product::where('stock', '>', 0)->get();
        $total = $this->total;

        // Hitung change untuk blade (tetap jangan ubah paymentAmount di sini)
        $change = $this->paymentType === 'cash'
            ? max(0, (float) $this->paymentAmount - (float) $total)
            : 0;

        $this->change = $change;

        return view('livewire.pos.checkout', compact('products', 'total', 'change'));
    }
}
