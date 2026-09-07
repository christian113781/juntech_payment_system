<?php

namespace App\Livewire\Admin\JobOrder;

use App\Models\JobRequest;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Job Orders'])]
class Index extends Component
{
    public string $search = '';
    public string $priorityFilter = 'All';

    public int $perPage = 25;

    public int $currentPage = 1;
    public bool $showCreateModal = false;
    public bool $showEditModal = false;
    public ?int $editingJobRequestId = null;
    public ?int $deleteJobRequestId = null;

    public ?int $viewingJobRequestId = null;
    public string $name = '';
    public string $contact = '';
    public string $address = '';
    public string $issueType = '';
    public string $description = '';
    public string $priority = 'Normal';
    public string $status = 'New';

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function updatedSearch(): void
    {
        $this->currentPage = 1;
    }

    public function updatedPriorityFilter(): void
    {
        $this->currentPage = 1;
    }

    public function previousPage(): void
    {
        if ($this->currentPage > 1) {
            $this->currentPage--;
        }
    }

    public function nextPage(): void
    {
        $this->currentPage++;
    }

    public function goToPage(int $page): void
    {
        $this->currentPage = max(1, $page);
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetForm();
    }

    public function openEditModal(int $jobRequestId): void
    {
        $jobRequest = JobRequest::findOrFail($jobRequestId);

        $this->resetValidation();
        $this->editingJobRequestId = $jobRequest->id;
        $this->name = $jobRequest->name;
        $this->contact = $jobRequest->contact ?? '';
        $this->address = $jobRequest->address;
        $this->issueType = $jobRequest->issue_type;
        $this->description = $jobRequest->description;
        $this->priority = $jobRequest->priority;
        $this->status = $jobRequest->status;
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->resetForm();
    }

    public function openViewModal(int $jobRequestId): void
    {
        JobRequest::findOrFail($jobRequestId);
        $this->viewingJobRequestId = $jobRequestId;
    }

    public function closeViewModal(): void
    {
        $this->viewingJobRequestId = null;
    }

    public function saveJobRequest(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'issueType' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['required', 'in:Low,Normal,High,Urgent'],
            'status' => ['required', 'in:New,In Progress,Resolved'],
        ];

        if (trim($this->contact) !== '') {
            $rules['contact'] = ['numeric'];
        }

        $validated = $this->validate($rules);

        $attributes = [
            'name' => trim($validated['name']),
            'contact' => trim($validated['contact'] ?? '') ?: null,
            'address' => trim($validated['address']),
            'issue_type' => trim($validated['issueType']),
            'description' => trim($validated['description']),
            'priority' => $validated['priority'],
            'status' => $validated['status'],
        ];

        if ($this->showEditModal && $this->editingJobRequestId) {
            JobRequest::findOrFail($this->editingJobRequestId)->update($attributes);
            $message = 'Job request updated successfully.';
        } else {
            $attributes['received_at'] = now();
            JobRequest::create($attributes);
            $message = 'Job request created successfully.';
        }

        $this->closeCreateModal();
        $this->closeEditModal();
        session()->flash('success', $message);
        $this->dispatch('toast', message: $message);
    }

    public function openDeleteModal(int $jobRequestId): void
    {
        $this->deleteJobRequestId = $jobRequestId;
    }

    public function closeDeleteModal(): void
    {
        $this->deleteJobRequestId = null;
    }

    public function confirmDelete(): void
    {
        if ($this->deleteJobRequestId) {
            JobRequest::whereKey($this->deleteJobRequestId)->delete();
            $message = 'Job request deleted successfully.';
            session()->flash('success', $message);
            $this->dispatch('toast', message: $message);
        }

        $this->closeDeleteModal();
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingJobRequestId', 'name', 'contact', 'address', 'issueType', 'description',
        ]);
        $this->priority = 'Normal';
        $this->status = 'New';
        $this->resetValidation();
    }

    public function render()
    {
        $query = JobRequest::query()->latest('received_at');

        if (trim($this->search) !== '') {
            $search = '%' . trim($this->search) . '%';
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', $search)
                    ->orWhere('contact', 'like', $search)
                    ->orWhere('address', 'like', $search)
                    ->orWhere('issue_type', 'like', $search)
                    ->orWhere('description', 'like', $search);
            });
        }

        if ($this->priorityFilter !== 'All') {
            $query->where('priority', $this->priorityFilter);
        }

        $totalRequests = (clone $query)->count();
        $totalPages = max(1, (int) ceil($totalRequests / $this->perPage));
        $this->currentPage = min($this->currentPage, $totalPages);
        $printJobRequests = (clone $query)->get();
        $jobRequests = $query->forPage($this->currentPage, $this->perPage)->get();
        $startItem = $totalRequests === 0 ? 0 : (($this->currentPage - 1) * $this->perPage) + 1;
        $endItem = min($this->currentPage * $this->perPage, $totalRequests);

        return view('livewire.admin.job-order.index', [
            'jobRequests' => $jobRequests,
            'printJobRequests' => $printJobRequests,
            'totalRequests' => JobRequest::count(),
            'filteredRequests' => $totalRequests,
            'currentPage' => $this->currentPage,
            'totalPages' => $totalPages,
            'startItem' => $startItem,
            'endItem' => $endItem,
            'newRequests' => JobRequest::where('status', 'New')->count(),
            'urgentRequests' => JobRequest::whereIn('priority', ['High', 'Urgent'])->count(),
            'resolvedRequests' => JobRequest::where('status', 'Resolved')->count(),
            'deleteJobRequest' => $this->deleteJobRequestId ? JobRequest::find($this->deleteJobRequestId) : null,
            'viewingJobRequest' => $this->viewingJobRequestId ? JobRequest::find($this->viewingJobRequestId) : null,
        ]);
    }
}
