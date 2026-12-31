@extends('layouts.backend.app')

@section('title', 'Supplier Management')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Supplier Management</h1>
            <p class="mt-1 text-sm text-gray-500">Manage your restaurant suppliers.</p>
        </div>

        @can('create', App\Models\Supplier::class)
            <a href="{{ route('admin.suppliers.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Add Supplier
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="rounded-lg bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.suppliers.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Code, name, phone, email..."
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label for="is_active" class="mb-1 block text-sm font-medium text-gray-700">
                    Status
                </label>
                <select
                    id="is_active"
                    name="is_active"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All statuses</option>
                    <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                    <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Filter
                </button>

                <a href="{{ route('admin.suppliers.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Supplier</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Contact Person</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Payment Terms</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase text-gray-500">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($suppliers as $supplier)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ $supplier->name }}</div>
                                <div class="text-xs text-gray-500">{{ $supplier->supplier_code }}</div>
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $supplier->contact_person ?: '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                {{ $supplier->phone ?: '—' }}
                            </td>

                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $supplier->email ?: '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                {{ $supplier->payment_terms_days }} days
                            </td>

                            <td class="whitespace-nowrap px-6 py-4">
                                @if($supplier->is_active)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">Inactive</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <div class="flex justify-end gap-3">
                                    @can('view', $supplier)
                                        <a href="{{ route('admin.suppliers.show', $supplier->id) }}"
                                           class="font-medium text-indigo-600 hover:text-indigo-800">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $supplier)
                                        <a href="{{ route('admin.suppliers.edit', $supplier->id) }}"
                                           class="font-medium text-blue-600 hover:text-blue-800">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $supplier)
                                        <form method="POST"
                                              action="{{ route('admin.suppliers.destroy', $supplier->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this supplier?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="font-medium text-red-600 hover:text-red-800">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500">
                                No suppliers found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-gray-200 px-6 py-4">
            {{ $suppliers->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection