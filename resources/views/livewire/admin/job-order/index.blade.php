<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">Job Requests</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Manage customer job requests</p>
        </div>
        <div class="flex items-center gap-2">
        <button type="button" onclick="window.print()"
            class="flex min-h-[44px] items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm transition-colors hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2m-2-4H8v7h8v-7z" /></svg>
            Print PDF
        </button>
        <button type="button" wire:click="openCreateModal" wire:loading.attr="disabled" wire:target="openCreateModal"
            class="flex min-h-[44px] items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-brand-700 disabled:cursor-wait disabled:opacity-70">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Add Job Order
        </button>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ([
            ['Total', $totalRequests, 'bg-brand-50', 'text-brand-600', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a3 3 0 006 0M9 5a3 3 0 013-3 3 3 0 013 3'],
            ['New', $newRequests, 'bg-amber-50', 'text-amber-500', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['High / Urgent', $urgentRequests, 'bg-red-50', 'text-red-500', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
            ['Resolved', $resolvedRequests, 'bg-emerald-50', 'text-emerald-600', 'M5 13l4 4L19 7'],
        ] as [$label, $value, $background, $color, $icon])
            <div class="stat-card flex items-center gap-3 rounded-2xl bg-white p-4 shadow-card dark:bg-gray-800">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl {{ $background }} dark:bg-opacity-10">
                    <svg class="h-5 w-5 {{ $color }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}" /></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $label }}</p>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $value }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <section class="print-area job-order-print" aria-label="Printable job order report">
        <h1 class="text-2xl font-bold">Job Orders</h1>
        <p class="mt-1 text-sm">Search: {{ $search !== '' ? $search : 'All' }} | Priority: {{ $priorityFilter }}</p>
        <table class="mt-5 w-full border-collapse text-xs">
            <thead>
                <tr class="border-b-2 border-gray-800 text-left">
                    <th class="px-2 py-2">Date</th>
                    <th class="px-2 py-2">Name</th>
                    <th class="px-2 py-2">Issue</th>
                    <th class="px-2 py-2">Address</th>
                    <th class="px-2 py-2">Description</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($printJobRequests as $jobRequest)
                    <tr class="border-b border-gray-300">
                        <td class="px-2 py-2">{{ $jobRequest->received_at->format('M d, Y') }}</td>
                        <td class="px-2 py-2">{{ $jobRequest->name }}</td>
                        <td class="px-2 py-2">{{ $jobRequest->issue_type }}</td>
                        <td class="px-2 py-2">{{ $jobRequest->address }}</td>
                        <td class="px-2 py-2">{{ $jobRequest->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-2 py-4">No job orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($showCreateModal || $showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div wire:key="job-request-modal-{{ $showEditModal ? 'edit-' . $editingJobRequestId : 'create' }}" class="max-h-[calc(100vh-2rem)] w-full max-w-xl overflow-y-auto rounded-[1.25rem] bg-white p-5 shadow-card dark:bg-gray-800">
                <div class="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">{{ $showEditModal ? 'Edit Job Order' : 'Add Job Order' }}</h2>
                        <p class="mt-1 text-xs text-gray-400">Enter the customer request details.</p>
                    </div>
                    <button type="button" wire:click="{{ $showEditModal ? 'closeEditModal' : 'closeCreateModal' }}" class="rounded-xl p-2 text-gray-400 hover:bg-gray-100" aria-label="Close dialog">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="job-name" class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Name *</label>
                        <input id="job-name" type="text" wire:model="name" placeholder="Enter customer name" class="field @error('name') error @enderror">
                        @error('name')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="job-contact" class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Contact</label>
                        <input id="job-contact" type="number" inputmode="numeric" min="0" step="1" wire:model="contact" placeholder="Optional contact number" class="field @error('contact') error @enderror">
                        @error('contact')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="job-address" class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Address *</label>
                        <input id="job-address" type="text" wire:model="address" placeholder="Enter customer address" class="field @error('address') error @enderror">
                        @error('address')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="job-issueType" class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Issue type *</label>
                        <select id="job-issueType" wire:model="issueType" class="field @error('issueType') error @enderror">
                            <option value="">Select issue type</option>
                            <option>No internet connection</option>
                            <option>Slow connection</option>
                            <option>Billing concern</option>
                            <option>Other</option>
                            <option>Vendo / voucher issue</option>
                        </select>
                        @error('issueType')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="job-priority" class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Priority</label>
                        <select id="job-priority" wire:model="priority" class="field"><option>Low</option><option>Normal</option><option>High</option><option>Urgent</option></select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="job-status" class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Status</label>
                        <select id="job-status" wire:model="status" class="field"><option>New</option><option>In Progress</option><option>Resolved</option></select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="job-description" class="mb-1.5 block text-xs font-semibold text-gray-600 dark:text-gray-300">Details *</label>
                        <textarea id="job-description" rows="4" wire:model="description" placeholder="Describe the customer's concern" class="field @error('description') error @enderror"></textarea>
                        @error('description')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="{{ $showEditModal ? 'closeEditModal' : 'closeCreateModal' }}" class="min-h-[44px] rounded-xl bg-gray-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-gray-800">Cancel</button>
                    <button type="button" wire:click="saveJobRequest" wire:loading.attr="disabled" wire:target="saveJobRequest" class="min-h-[44px] rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-70">
                        <span wire:loading.remove wire:target="saveJobRequest">{{ $showEditModal ? 'Save Changes' : 'Create Job Order' }}</span>
                        <span wire:loading wire:target="saveJobRequest">Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($deleteJobRequestId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-card dark:bg-gray-800">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Delete this job order?</h2>
                <p class="mt-2 text-sm text-gray-500">This will permanently remove <strong>{{ $deleteJobRequest?->name }}</strong>.</p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="closeDeleteModal" class="min-h-[44px] rounded-xl border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600">Cancel</button>
                    <button type="button" wire:click="confirmDelete" wire:loading.attr="disabled" wire:target="confirmDelete" class="min-h-[44px] rounded-xl bg-red-500 px-4 py-2 text-sm font-semibold text-white hover:bg-red-600 disabled:opacity-70">Delete</button>
                </div>
            </div>
        </div>
    @endif

    @if ($viewingJobRequestId && $viewingJobRequest)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div wire:key="job-request-view-{{ $viewingJobRequest->id }}" class="max-h-[calc(100vh-2rem)] w-full max-w-xl overflow-y-auto rounded-[1.25rem] bg-white p-5 shadow-card dark:bg-gray-800">
                <div class="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Job Order Details</h2>
                        <p class="mt-1 text-xs text-gray-400">Received {{ $viewingJobRequest->received_at->format('M d, Y h:i A') }}</p>
                    </div>
                    <button type="button" wire:click="closeViewModal" class="rounded-xl p-2 text-gray-400 hover:bg-gray-100" aria-label="Close dialog">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Description</p>
                    <p class="mt-2 min-h-32 whitespace-pre-line rounded-xl bg-gray-50 p-4 text-sm leading-relaxed text-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ $viewingJobRequest->description }}</p>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="closeViewModal" class="min-h-[44px] rounded-xl border border-gray-200 px-5 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50">Close</button>
                </div>
            </div>
        </div>
    @endif

    <section aria-label="Job order list" class="rounded-2xl bg-white shadow-card dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-gray-100 p-5 dark:border-gray-700 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, address, issue..." class="field w-full ps-9 focus:outline-none focus:ring-0" aria-label="Search job orders">
            </div>
            <select wire:model.live="priorityFilter" class="field lg:w-auto" aria-label="Filter by priority"><option>All</option><option>Low</option><option>Normal</option><option>High</option><option>Urgent</option></select>
        </div>

        <div class="tbl-wrap" tabindex="0" role="region" aria-label="Job order table">
            <table class="w-full text-sm" style="min-inline-size: 58rem">
                <caption class="sr-only">Job order list</caption>
                <thead>
                    <tr class="border-b border-gray-100 text-left dark:border-gray-700">
                        <th scope="col" class="px-5 py-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-500 dark:text-gray-400">Date</th>
                        <th scope="col" class="px-5 py-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-500 dark:text-gray-400">Name</th>
                        <th scope="col" class="px-5 py-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-500 dark:text-gray-400">Issue</th>
                        <th scope="col" class="px-5 py-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-500 dark:text-gray-400">Address</th>
                        <th scope="col" class="px-5 py-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-500 dark:text-gray-400">Priority</th>
                        <th scope="col" class="px-5 py-3 text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-500 dark:text-gray-400">Status</th>
                        <th scope="col" class="px-5 py-3 text-end text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-500 dark:text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($jobRequests as $jobRequest)
                        <tr class="transition-colors hover:bg-gray-50/60 dark:hover:bg-gray-700/40">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $jobRequest->received_at->format('M d, Y') }}</td>
                            <td class="px-5 py-3 font-medium text-gray-800 dark:text-gray-200">{{ $jobRequest->name }}</td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-400">{{ $jobRequest->issue_type }}</td>
                            <td class="max-w-[220px] truncate px-5 py-3 text-gray-600 dark:text-gray-400">{{ $jobRequest->address }}</td>
                            <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $jobRequest->priority === 'Urgent' ? 'bg-red-100 text-red-700' : ($jobRequest->priority === 'High' ? 'bg-orange-100 text-orange-700' : ($jobRequest->priority === 'Low' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700')) }}">{{ $jobRequest->priority }}</span></td>
                                <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $jobRequest->status === 'New' ? 'bg-amber-100 text-amber-700' : ($jobRequest->status === 'In Progress' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700') }}">{{ $jobRequest->status }}</span></td>
                            <td class="px-5 py-3 text-end">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="openViewModal({{ $jobRequest->id }})" class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-600" title="View" aria-label="View {{ $jobRequest->name }}"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg></button>
                                    <button type="button" wire:click="openEditModal({{ $jobRequest->id }})" wire:loading.attr="disabled" wire:loading.class="animate-pulse" wire:target="openEditModal" class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-brand-50 hover:text-brand-600 disabled:cursor-wait disabled:opacity-50" title="Edit" aria-label="Edit {{ $jobRequest->name }}"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg></button>
                                    <button type="button" wire:click="openDeleteModal({{ $jobRequest->id }})" class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-red-50 hover:text-red-500" title="Delete" aria-label="Delete {{ $jobRequest->name }}"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9.5 3h5a1 1 0 011 1v3h-7V4a1 1 0 011-1z" /></svg></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center">
                                <div class="flex flex-col items-center justify-center gap-3 text-gray-400 dark:text-gray-500">
                                    <svg class="h-12 w-12 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2h6V3" />
                                    </svg>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">No job requests found.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($filteredRequests > 0)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-4 dark:border-gray-700">
                <p class="text-xs text-gray-500 dark:text-gray-400">Showing <strong>{{ $startItem }}</strong>–<strong>{{ $endItem }}</strong> of <strong>{{ $filteredRequests }}</strong></p>
                <div class="flex items-center gap-1">
                    <button type="button" wire:click="previousPage" @disabled($currentPage <= 1) class="min-h-[36px] rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">← Prev</button>
                    @for ($page = 1; $page <= $totalPages; $page++)
                        <button type="button" wire:click="goToPage({{ $page }})" class="h-9 w-9 rounded-lg text-xs font-semibold {{ $page === $currentPage ? 'bg-brand-600 text-white' : 'border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}">{{ $page }}</button>
                    @endfor
                    <button type="button" wire:click="nextPage" @disabled($currentPage >= $totalPages) class="min-h-[36px] rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Next →</button>
                </div>
            </div>
        @endif
    </section>
</div>
