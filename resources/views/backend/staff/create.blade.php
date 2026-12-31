@extends('layouts.backend.app')

@section('title', 'Create Staff')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Create Staff Member
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Create a staff account and configure its role and branch access.
            </p>
        </div>

        <a href="{{ route('admin.staff.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Back to Staff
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

    <form method="POST"
          action="{{ route('admin.staff.store') }}"
          class="space-y-6"
          x-data="{
              role: '{{ old('role', 'staff') }}',
              selectedBranches: {{ json_encode(array_map('strval', old('branch_ids', []))) }},
              defaultBranch: '{{ old('default_branch_id', '') }}',
              get isRestaurantAdmin() {
                  return this.role === 'restaurant_admin';
              },
              updateDefaultBranch() {
                  if (!this.selectedBranches.includes(this.defaultBranch)) {
                      this.defaultBranch = this.selectedBranches[0] ?? '';
                  }
              }
          }">

        @csrf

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
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        placeholder="Enter staff full name"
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
                        value="{{ old('email') }}"
                        required
                        maxlength="255"
                        placeholder="example@email.com"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-gray-700">
                        Password <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimum 8 characters"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-gray-700">
                        Confirm Password <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Confirm password"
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
                                @selected(old('role') === $roleOption)
                            >
                                {{ str($roleOption)->replace('_', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>

                    <p class="mt-1 text-xs text-gray-500">
                        Available roles depend on your administrator permissions.
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        Account Status
                    </label>

                    <input type="hidden" name="is_active" value="0">

                    <label class="inline-flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 px-4 py-3">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', '1') == '1')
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
                Select the branches this staff member is allowed to access.
            </p>

            @if($branches->isEmpty())
                <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-700">
                    No active branches are available. Create an active branch before assigning branch-based staff.
                </div>
            @else

                <div class="space-y-3">

                    <label class="block text-sm font-medium text-gray-700">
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

                    <div class="pt-3">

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
                            The default branch must also be selected above.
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
            Restaurant Administrators have restaurant-wide access. Branch assignments are not required.
        </div>

        {{-- Submit --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">

            <a
                href="{{ route('admin.staff.index') }}"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-semibold text-gray-700 hover:bg-gray-50"
            >
                Cancel
            </a>

            <button
                type="submit"
                class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700"
            >
                Create Staff Account
            </button>

        </div>

    </form>

</div>
@endsection