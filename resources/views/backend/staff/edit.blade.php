@extends('layouts.backend.app')

@section('title', 'Edit Staff')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Edit Staff Member
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Update staff information, role, account status and branch access.
            </p>
        </div>

        <a href="{{ route('admin.staff.show', $staffMember->id) }}"
           class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Back to Staff Details
        </a>
    </div>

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

    <form
        method="POST"
        action="{{ route('admin.staff.update', $staffMember->id) }}"
        class="space-y-6"
        x-data="{
            role: @js(old('role', $staffMember->getRoleNames()->first() ?? 'staff')),
            selectedBranches: @js(array_map('strval', old('branch_ids', $staffMember->branches->where('pivot.status', 'active')->pluck('id')->all()))),
            defaultBranch: @js((string) old('default_branch_id', $staffMember->branches->firstWhere('pivot.is_default', true)?->id ?? '')),
            get isRestaurantAdmin() {
                return this.role === 'restaurant_admin';
            },
            updateDefaultBranch() {
                if (!this.selectedBranches.includes(this.defaultBranch)) {
                    this.defaultBranch = this.selectedBranches[0] ?? '';
                }
            }
        }"
    >

        @csrf
        @method('PUT')

        {{-- Personal Information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

            <h2 class="mb-5 text-lg font-semibold text-gray-800">
                Personal Information
            </h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-gray-700">
                        Full Name <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $staffMember->name) }}"
                        required
                        maxlength="255"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-gray-700">
                        Email Address <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $staffMember->email) }}"
                        required
                        maxlength="255"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

            </div>
        </div>

        {{-- Password --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

            <h2 class="mb-2 text-lg font-semibold text-gray-800">
                Change Password
            </h2>

            <p class="mb-5 text-sm text-gray-500">
                Leave these fields empty if you do not want to change the password.
            </p>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-gray-700">
                        New Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Enter new password"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-gray-700">
                        Confirm New Password
                    </label>

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Confirm new password"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

            </div>
        </div>

        {{-- Role and Account Status --}}
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

            <h2 class="mb-5 text-lg font-semibold text-gray-800">
                Role and Account Settings
            </h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                <div>
                    <label for="role" class="mb-1 block text-sm font-medium text-gray-700">
                        Staff Role <span class="text-red-500">*</span>
                    </label>

                    <select
                        id="role"
                        name="role"
                        x-model="role"
                        required
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Select Role</option>

                        @foreach($roles as $roleOption)
                            <option
                                value="{{ $roleOption }}"
                                @selected(old('role', $staffMember->getRoleNames()->first()) === $roleOption)
                            >
                                {{ str($roleOption)->replace('_', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        Account Status <span class="text-red-500">*</span>
                    </label>

                    <input type="hidden" name="is_active" value="0">

                    <label class="inline-flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 px-4 py-3">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked((bool) old('is_active', $staffMember->is_active))
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                        >

                        <span class="text-sm font-medium text-gray-700">
                            Active account
                        </span>
                    </label>

                    <p class="mt-1 text-xs text-gray-500">
                        Inactive accounts cannot log in.
                    </p>
                </div>

            </div>
        </div>

        {{-- Branch Assignment --}}
        <div
            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
            x-show="!isRestaurantAdmin"
            x-cloak
        >

            <h2 class="mb-2 text-lg font-semibold text-gray-800">
                Branch Assignment
            </h2>

            <p class="mb-5 text-sm text-gray-500">
                Select the branches this staff member can access.
            </p>

            @if($branches->isEmpty())

                <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-700">
                    No active branches are available.
                </div>

            @else

                <div class="space-y-4">

                    <div>
                        <label class="mb-3 block text-sm font-medium text-gray-700">
                            Assigned Branches <span class="text-red-500">*</span>
                        </label>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">

                            @foreach($branches as $branch)
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50">

                                    <input
                                        type="checkbox"
                                        name="branch_ids[]"
                                        value="{{ $branch->id }}"
                                        x-model="selectedBranches"
                                        @change="updateDefaultBranch()"
                                        class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    >

                                    <div>
                                        <div class="text-sm font-semibold text-gray-800">
                                            {{ $branch->name }}
                                        </div>

                                        <div class="mt-1 text-xs text-gray-500">
                                            Code: {{ $branch->branch_code }}
                                        </div>
                                    </div>

                                </label>
                            @endforeach

                        </div>
                    </div>

                    <div>
                        <label for="default_branch_id" class="mb-1 block text-sm font-medium text-gray-700">
                            Default Branch
                        </label>

                        <select
                            id="default_branch_id"
                            name="default_branch_id"
                            x-model="defaultBranch"
                            :disabled="selectedBranches.length === 0"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100 md:max-w-md"
                        >
                            <option value="">Select Default Branch</option>

                            @foreach($branches as $branch)
                                <option
                                    value="{{ $branch->id }}"
                                    :disabled="!selectedBranches.includes('{{ $branch->id }}')"
                                >
                                    {{ $branch->name }}
                                </option>
                            @endforeach

                        </select>

                        <p class="mt-1 text-xs text-gray-500">
                            The default branch must be included in the assigned branches.
                        </p>
                    </div>

                </div>

            @endif

        </div>

        {{-- Restaurant Admin Notice --}}
        <div
            x-show="isRestaurantAdmin"
            x-cloak
            class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700"
        >
            Restaurant Administrators have access to all branches in their restaurant. Individual branch assignments are not required.
        </div>

        {{-- Form Actions --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">

            <a
                href="{{ route('admin.staff.show', $staffMember->id) }}"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700"
            >
                Update Staff
            </button>

        </div>

    </form>

</div>
@endsection