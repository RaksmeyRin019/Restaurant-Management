@extends('layouts.backend.app')

@section('title', 'Edit Branch')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Edit Branch
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Update branch information and settings.
            </p>
        </div>

        <a
            href="{{ route('admin.branches.index') }}"
            class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
        >
            Back to Branches
        </a>
    </div>

    {{-- Branch Information --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase text-gray-500">
                Branch ID
            </p>
            <p class="mt-2 text-lg font-bold text-gray-800">
                #{{ $branch->id }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase text-gray-500">
                Branch Code
            </p>
            <p class="mt-2 text-lg font-bold text-gray-800">
                {{ $branch->branch_code }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium uppercase text-gray-500">
                Current Status
            </p>

            <div class="mt-2">
                @if($branch->status === 'active')
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                        Active
                    </span>
                @else
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                        Inactive
                    </span>
                @endif
            </div>
        </div>

    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">
                Please fix the following errors:
            </p>

            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Edit Form --}}
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="font-semibold text-gray-800">Update Branch Information</h2>
        </div>

        <form method="POST"
            action="{{ route('admin.branches.update', $branch) }}"
            class="space-y-6 p-6">

            @include('backend.branches.partials.form', [
                'branch' => $branch,
                'restaurants' => $restaurants,
                'isEdit' => true,
            ])

        </form>
    </div>

</div>
@endsection