@extends('layouts.backend.app')

@section('title', 'Staff Management')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Staff Management
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage staff accounts, roles, branch assignments and access.
            </p>
        </div>

        @can('users.create')
            <a href="{{ route('admin.staff.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                <span class="mr-2 text-lg">+</span>
                Add New Staff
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
              action="{{ route('admin.staff.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">

            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">
                    Search
                </label>

                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Name or email..."
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label for="branch_id" class="mb-1 block text-sm font-medium text-gray-700">
                    Branch
                </label>

                <select
                    id="branch_id"
                    name="branch_id"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All Branches</option>

                    @foreach($branches as $branch)
                        <option
                            value="{{ $branch->id }}"
                            @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)
                        >
                            {{ $branch->name }} ({{ $branch->branch_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="role" class="mb-1 block text-sm font-medium text-gray-700">
                    Role
                </label>

                <select
                    id="role"
                    name="role"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All Roles</option>

                    <option value="restaurant_admin" @selected(($filters['role'] ?? '') === 'restaurant_admin')>
                        Restaurant Admin
                    </option>

                    <option value="branch_manager" @selected(($filters['role'] ?? '') === 'branch_manager')>
                        Branch Manager
                    </option>

                    <option value="staff" @selected(($filters['role'] ?? '') === 'staff')>
                        Staff
                    </option>
                </select>
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                    Account Status
                </label>

                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">All Statuses</option>

                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>
                        Active
                    </option>

                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-2 lg:col-span-4">
                <button
                    type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Search
                </button>

                <a
                    href="{{ route('admin.staff.index') }}"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Staff Table --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
            <h2 class="font-semibold text-gray-800">
                Staff Members
            </h2>

            <span class="text-sm text-gray-500">
                Total: {{ $staffMembers->total() }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">

                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Staff Member
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Role
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Assigned Branches
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Account Status
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Created
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 bg-white">

                    @forelse($staffMembers as $staff)

                        @php
                            $role = $staff->getRoleNames()->first() ?? 'No Role';
                        @endphp

                        <tr class="hover:bg-gray-50">

                            {{-- Staff Information --}}
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="font-semibold text-gray-800">
                                    {{ $staff->name }}
                                </div>

                                <div class="mt-1 text-xs text-gray-500">
                                    {{ $staff->email }}
                                </div>

                                <div class="mt-1 text-xs text-gray-400">
                                    ID: {{ $staff->id }}
                                </div>
                            </td>

                            {{-- Role --}}
                            <td class="whitespace-nowrap px-5 py-4">
                                @switch($role)
                                    @case('restaurant_admin')
                                        <span class="rounded-full bg-purple-100 px-3 py-1 text-xs font-semibold text-purple-700">
                                            Restaurant Admin
                                        </span>
                                        @break

                                    @case('branch_manager')
                                        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                                            Branch Manager
                                        </span>
                                        @break

                                    @case('staff')
                                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                                            Staff
                                        </span>
                                        @break

                                    @default
                                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                            {{ str($role)->replace('_', ' ')->title() }}
                                        </span>
                                @endswitch
                            </td>

                            {{-- Branches --}}
                            <td class="px-5 py-4">
                                @forelse($staff->branches as $branch)
                                    @if($branch->pivot->status === 'active')
                                        <div class="mb-1 flex items-center gap-2 text-sm text-gray-700">
                                            <span>{{ $branch->name }}</span>

                                            @if($branch->pivot->is_default)
                                                <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-600">
                                                    Default
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                @empty
                                    <span class="text-sm text-gray-400">
                                        No branch assigned
                                    </span>
                                @endforelse
                            </td>

                            {{-- Account Status --}}
                            <td class="whitespace-nowrap px-5 py-4">
                                @if($staff->is_active)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Created Date --}}
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600">
                                {{ $staff->created_at?->format('d M Y') ?? '—' }}
                            </td>

                            {{-- Actions --}}
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm">
                                <div class="flex items-center justify-end gap-3">

                                    @can('view', $staff)
                                        <a
                                            href="{{ route('admin.staff.show', $staff->id) }}"
                                            class="font-medium text-indigo-600 hover:text-indigo-800"
                                        >
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $staff)
                                        <a
                                            href="{{ route('admin.staff.edit', $staff->id) }}"
                                            class="font-medium text-blue-600 hover:text-blue-800"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.staff.toggle-status', $staff->id) }}"
                                            onsubmit="return confirm('Are you sure you want to {{ $staff->is_active ? 'deactivate' : 'activate' }} this account?')"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="font-medium {{ $staff->is_active ? 'text-red-600 hover:text-red-800' : 'text-green-600 hover:text-green-800' }}"
                                            >
                                                {{ $staff->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <div class="text-sm font-medium text-gray-700">
                                    No staff members found.
                                </div>

                                <p class="mt-1 text-xs text-gray-500">
                                    Try changing your search filters or add a new staff member.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($staffMembers->hasPages())
            <div class="border-t border-gray-200 px-5 py-4">
                {{ $staffMembers->appends(request()->query())->links() }}
            </div>
        @endif

    </div>

</div>
@endsection