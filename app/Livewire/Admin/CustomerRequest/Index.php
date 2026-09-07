<?php

namespace App\Livewire\Admin\CustomerRequest;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Customer Requests'])]
class Index extends Component
{
    public function render()
    {
        return view('livewire.admin.customer-request.index');
    }
}
