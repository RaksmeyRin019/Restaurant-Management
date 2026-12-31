@extends('layouts.backend.app')

@section('title', 'Branches')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Branch Management
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage your restaurant branches.
            </p>
        </div>

        @can('branches.create')
            <a href="{{ route('admin.branches.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                <span class="mr-2 text-lg">+</span>
                Add New Branch
            </a>
        @endcan
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filters --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <form method="GET"
              action="{{ route('admin.branches.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>

                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Branch name, code, email..."
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            @if(auth()->user()->hasRole('super_admin'))
                <div>
                    <label for="restaurant_id" class="mb-1 block text-sm font-medium text-gray-700">
                        Restaurant ID
                    </label>

                    <input
                        type="number"
                        id="restaurant_id"
                        name="restaurant_id"
                        value="{{ request('restaurant_id') }}"
                        min="1"
                        placeholder="Enter restaurant ID"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>
            @endif

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                    Status
                </label>

                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>
                        Active
                    </option>
                    <option value="inactive" @selected(request('status') === 'inactive')>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-3">
                <button
                    type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Search
                </button>

                <a
                    href="{{ route('admin.branches.index') }}"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Branches Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Branches
            </h2>

            <span class="text-sm text-gray-500">
                Total: {{ $branches->total() }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Branch
                        </th>

                        @if(auth()->user()->hasRole('super_admin'))
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Restaurant
                            </th>
                        @endif

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Contact
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Location
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Status
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($branches as $branch)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="font-semibold text-gray-800">
                                    {{ $branch->name }}
                                </div>

                                <div class="mt-1 text-xs text-gray-500">
                                    Code: {{ $branch->branch_code }}
                                </div>
                            </td>

                            @if(auth()->user()->hasRole('super_admin'))
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $branch->restaurant?->name ?? '—' }}
                                </td>
                            @endif

                            <td class="px-5 py-4 text-sm text-gray-600">
                                <div>{{ $branch->email ?? '—' }}</div>
                                <div class="mt-1 text-xs text-gray-500">
                                    {{ $branch->phone ?? '—' }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-sm text-gray-600">
                                {{ collect([
                                    $branch->city,
                                    $branch->province,
                                ])->filter()->join(', ') ?: '—' }}
                            </td>

                            <td class="whitespace-nowrap px-5 py-4">
                                @if($branch->status === 'active')
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm">
                                <div class="flex items-center justify-end gap-3">

                                    @can('branches.view')
                                        <a
                                            href="{{ route('admin.branches.show', $branch) }}"
                                            class="font-medium text-indigo-600 hover:text-indigo-800"
                                        >
                                            View
                                        </a>
                                    @endcan

                                    @can('branches.update')
                                        <a
                                            href="{{ route('admin.branches.edit', $branch) }}"
                                            class="font-medium text-blue-600 hover:text-blue-800"
                                        >
                                            Edit
                                        </a>
                                    @endcan

                                    @can('branches.delete')
                                        <form
                                            method="POST"
                                            action="{{ route('admin.branches.destroy', $branch) }}"
                                            onsubmit="return confirm('Are you sure you want to deactivate this branch?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="font-medium text-red-600 hover:text-red-800"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="{{ auth()->user()->hasRole('super_admin') ? 6 : 5 }}"
                                class="px-5 py-12 text-center"
                            >
                                <div class="text-sm font-medium text-gray-700">
                                    No branches found.
                                </div>

                                <p class="mt-1 text-xs text-gray-500">
                                    Try changing your search filters.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($branches->hasPages())
            <div class="border-t border-gray-200 px-5 py-4">
                {{ $branches->appends(request()->query())->links() }}
            </div>
        @endif
    </div>

</div>
@endsection