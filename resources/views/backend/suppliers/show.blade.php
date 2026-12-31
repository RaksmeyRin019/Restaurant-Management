@extends('layouts.backend.app')

@section('title', 'Supplier Details')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.suppliers.index') }}"
               class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                ← Back to Suppliers
            </a>

            <h1 class="mt-3 text-2xl font-bold text-gray-900">
                Supplier Details
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                View supplier information and business details.
            </p>
        </div>

        @can('update', $supplier)
            <a href="{{ route('admin.suppliers.edit', $supplier->id) }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Edit Supplier
            </a>
        @endcan
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

        <div class="flex flex-col gap-3 border-b border-gray-100 pb-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-900">
                    {{ $supplier->name }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Supplier Code: {{ $supplier->supplier_code }}
                </p>
            </div>

            @if($supplier->is_active)
                <span class="w-fit rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                    Active
                </span>
            @else
                <span class="w-fit rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                    Inactive
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 pt-6 md:grid-cols-2">

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Contact Person
                </p>
                <p class="mt-2 text-sm font-medium text-gray-900">
                    {{ $supplier->contact_person ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Phone
                </p>
                <p class="mt-2 text-sm font-medium text-gray-900">
                    {{ $supplier->phone ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Email
                </p>
                <p class="mt-2 text-sm font-medium text-gray-900">
                    {{ $supplier->email ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Tax Number
                </p>
                <p class="mt-2 text-sm font-medium text-gray-900">
                    {{ $supplier->tax_number ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Payment Terms
                </p>
                <p class="mt-2 text-sm font-medium text-gray-900">
                    {{ $supplier->payment_terms_days }} days
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Created At
                </p>
                <p class="mt-2 text-sm font-medium text-gray-900">
                    {{ $supplier->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Address
                </p>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-900">
                    {{ $supplier->address ?: '—' }}
                </p>
            </div>

            <div class="md:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Notes
                </p>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-900">
                    {{ $supplier->notes ?: '—' }}
                </p>
            </div>

        </div>
    </div>

    <div class="flex justify-end">
        <a href="{{ route('admin.suppliers.index') }}"
           class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Back to List
        </a>
    </div>

</div>
@endsection