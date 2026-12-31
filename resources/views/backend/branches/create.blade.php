@extends('layouts.backend.app')

@section('title', 'Create Branch')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Create New Branch
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Add a new branch to your restaurant.
            </p>
        </div>

        <a
            href="{{ route('admin.branches.index') }}"
            class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
        >
            Back to Branches
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">Please fix the following errors:</p>

            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Card --}}
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="font-semibold text-gray-800">Branch Information</h2>
        </div>

        <form method="POST"
            action="{{ route('admin.branches.store') }}"
            class="space-y-6 p-6">

            @include('backend.branches.partials.form', [
                'restaurants' => $restaurants,
                'isEdit' => false,
            ])

        </form>
    </div>

</div>
@endsection