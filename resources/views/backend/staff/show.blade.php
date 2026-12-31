@extends('layouts.backend.app')

@section('title', 'Staff Details')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Staff Details
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                View staff profile, permissions and branch assignments.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            <a href="{{ route('admin.staff.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Back to Staff
            </a>

            @can('update', $staffMember)
                <a href="{{ route('admin.staff.edit', $staffMember->id) }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                    Edit Staff
                </a>
            @endcan

        </div>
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

    {{-- Staff Profile --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">

            {{-- Avatar --}}
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-3xl font-bold text-indigo-700">
                {{ strtoupper(substr($staffMember->name, 0, 1)) }}
            </div>

            {{-- Basic Information --}}
            <div class="min-w-0 flex-1">

                <h2 class="text-xl font-bold text-gray-800">
                    {{ $staffMember->name }}
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $staffMember->email }}
                </p>

                <div class="mt-3 flex flex-wrap items-center gap-2">

                    @php
                        $role = $staffMember->getRoleNames()->first() ?? 'No Role';
                    @endphp

                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                        {{ str($role)->replace('_', ' ')->title() }}
                    </span>

                    @if($staffMember->is_active)
                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                            Active Account
                        </span>
                    @else
                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                            Inactive Account
                        </span>
                    @endif

                </div>
            </div>

        </div>

    </div>

    {{-- Account Information --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

        <h2 class="mb-5 text-lg font-semibold text-gray-800">
            Account Information
        </h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Staff ID
                </p>

                <p class="mt-1 text-sm font-semibold text-gray-800">
                    #{{ $staffMember->id }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Full Name
                </p>

                <p class="mt-1 text-sm font-semibold text-gray-800">
                    {{ $staffMember->name }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Email Address
                </p>

                <p class="mt-1 break-all text-sm font-semibold text-gray-800">
                    {{ $staffMember->email }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Account Status
                </p>

                <p class="mt-1 text-sm font-semibold {{ $staffMember->is_active ? 'text-green-600' : 'text-red-600' }}">
                    {{ $staffMember->is_active ? 'Active' : 'Inactive' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Email Verification
                </p>

                <p class="mt-1 text-sm font-semibold text-gray-800">
                    {{ $staffMember->email_verified_at ? 'Verified' : 'Not Verified' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Created At
                </p>

                <p class="mt-1 text-sm font-semibold text-gray-800">
                    {{ $staffMember->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    Last Updated
                </p>

                <p class="mt-1 text-sm font-semibold text-gray-800">
                    {{ $staffMember->updated_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

        </div>

    </div>

    {{-- Role Information --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

        <h2 class="mb-4 text-lg font-semibold text-gray-800">
            Role Information
        </h2>

        <div class="space-y-3">

            @forelse($staffMember->getRoleNames() as $roleName)
                <div class="flex items-center justify-between rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">

                    <span class="text-sm font-medium text-gray-800">
                        {{ str($roleName)->replace('_', ' ')->title() }}
                    </span>

                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                        Assigned Role
                    </span>

                </div>
            @empty
                <p class="text-sm text-gray-500">
                    No role assigned.
                </p>
            @endforelse

        </div>

    </div>

    {{-- Branch Assignments --}}
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-800">
                Branch Assignments
            </h2>

            <span class="text-sm text-gray-500">
                {{ $staffMember->branches->where('pivot.status', 'active')->count() }} active branches
            </span>
        </div>

        @if($staffMember->branches->isEmpty())

            <div class="rounded-lg border border-gray-200 bg-gray-50 p-6 text-center">
                <p class="text-sm font-medium text-gray-700">
                    No branch assignments.
                </p>

                <p class="mt-1 text-xs text-gray-500">
                    This account may have restaurant-wide access.
                </p>
            </div>

        @else

            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Branch
                            </th>

                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Branch Code
                            </th>

                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Assignment Status
                            </th>

                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Default Branch
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">

                        @foreach($staffMember->branches as $branch)

                            <tr class="hover:bg-gray-50">

                                <td class="px-4 py-4 text-sm font-semibold text-gray-800">
                                    {{ $branch->name }}
                                </td>

                                <td class="px-4 py-4 text-sm text-gray-600">
                                    {{ $branch->branch_code }}
                                </td>

                                <td class="px-4 py-4">
                                    @if($branch->pivot->status === 'active')
                                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                            Active
                                        </span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                            Inactive
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-4">
                                    @if($branch->pivot->is_default)
                                        <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                                            Default
                                        </span>
                                    @else
                                        <span class="text-sm text-gray-400">
                                            —
                                        </span>
                                    @endif
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </div>

    {{-- Account Actions --}}
    @can('update', $staffMember)

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

            <h2 class="mb-3 text-lg font-semibold text-gray-800">
                Account Actions
            </h2>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                <div>
                    <p class="text-sm font-medium text-gray-800">
                        {{ $staffMember->is_active ? 'Deactivate this account' : 'Activate this account' }}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        {{ $staffMember->is_active
                            ? 'The staff member will no longer be able to log in.'
                            : 'The staff member will be allowed to log in again.' }}
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.staff.toggle-status', $staffMember->id) }}"
                    onsubmit="return confirm('Are you sure you want to {{ $staffMember->is_active ? 'deactivate' : 'activate' }} this account?')"
                >
                    @csrf
                    @method('PATCH')

                    <button
                        type="submit"
                        class="rounded-lg px-5 py-2.5 text-sm font-semibold text-white {{ $staffMember->is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' }}"
                    >
                        {{ $staffMember->is_active ? 'Deactivate Account' : 'Activate Account' }}
                    </button>
                </form>

            </div>

        </div>

    @endcan

</div>
@endsection