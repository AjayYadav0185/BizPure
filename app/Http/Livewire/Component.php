<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Customer;
use App\Models\Vendor;
use App\Models\JarLedger;
use App\Services\JarService;

class BaseComponent extends Component
{
    use WithFileUploads;

    public $customer;

    public function mount()
    {
        $this->customer = auth()->user() ? auth()->user->vendor->customers->first() : null;
    }
}
