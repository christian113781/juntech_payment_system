<?php

namespace App\Livewire\Admin\JobOrder;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Job Orders'])]
class Index extends Component
{
    public function render()
    {
        return view('livewire.admin.job-order.index');
    }
}
