<?php

namespace App\Http\Livewire\Pos;

use Livewire\Component;

class Checkout extends Component
{
    public $cart = [];
    public $total = 0;
    public $paymentAmount = '';        // default empty string
    public $paymentType = 'cash';
    public $change = 0;
    public $confirming = false;
    public $formKey = 0; // used to force re-render

    public function render()
    {
        return view('livewire.pos.checkout');
    }

    // replace setPaymentType usage from wire:change with server-side hook
    public function updatedPaymentType($value)
    {
        $this->paymentType = $value;

        if ($value === 'qr') {
            $this->paymentAmount = $this->total > 0 ? (string) $this->total : '';
            $this->change = 0;
        } else {
            $this->paymentAmount = '';
            $this->change = 0;
        }

        $this->resetValidation();
    }

    public function updatedCart($value)
    {
        // cart became empty -> reset
        if (empty($this->cart)) {
            $this->paymentAmount = '';
            $this->paymentType = 'cash';
            $this->change = 0;
            $this->formKey++;
            $this->dispatchBrowserEvent('clear-payment-input');
            return;
        }

        // if this is the first item added, explicitly reset payment fields
        if (count($this->cart) === 1) {
            $this->paymentType = 'cash';
            $this->paymentAmount = '';
            $this->change = 0;
        } else {
            if ($this->paymentType === 'qr') {
                $this->paymentAmount = $this->total > 0 ? (string) $this->total : '';
            } else {
                $this->paymentAmount = '';
            }
        }

        // force Livewire to recreate form DOM
        $this->formKey++;
        $this->dispatchBrowserEvent('clear-payment-input');
    }

    public function finalizeCheckout()
    {
        // ...existing finalize logic (simpan sale, payment, dll.)...

        // reset properties
        $this->reset(['cart', 'total', 'paymentAmount', 'paymentType', 'change', 'confirming']);

        // force re-render of form in client
        $this->formKey++;

        $this->resetValidation();
        $this->dispatchBrowserEvent('clear-payment-input');
        $this->emit('checkoutCompleted');
    }

    public function cancelConfirm()
    {
        $this->confirming = false;
    }
}