<?php

namespace App\Livewire\Admin\CustomerRequest;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Customer Requests'])]
class Index extends Component
{
    public function addToJobOrders(array $request): void
    {
        $validated = validator($request, [
            'name' => ['required', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'issueType' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['nullable', 'in:Low,Normal,High,Urgent'],
        ])->validate();

        \App\Models\JobRequest::create([
            'name' => trim($validated['name']),
            'contact' => trim((string) ($validated['contact'] ?? '')) ?: null,
            'address' => trim($validated['address']),
            'issue_type' => trim($validated['issueType']),
            'description' => trim($validated['description']),
            'priority' => $validated['priority'] ?? 'Normal',
            'status' => 'New',
            'received_at' => now(),
        ]);

        $this->dispatch('toast', message: 'Request added to Job Orders.');
    }

    public function render()
    {
        return view('livewire.admin.customer-request.index');
    }
}
