@extends('layouts.backend.app')

@section('title', 'Edit Supplier')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">

    <div>
        <a href="{{ route('admin.suppliers.index') }}"
           class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
            ← Back to Suppliers
        </a>

        <h1 class="mt-3 text-2xl font-bold text-gray-900">Edit Supplier</h1>
        <p class="mt-1 text-sm text-gray-500">
            Update information for {{ $supplier->name }}.
        </p>
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.suppliers.update', $supplier->id) }}"
          class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-semibold text-gray-900">
                Supplier Information
            </h2>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                <div>
                    <label for="supplier_code" class="mb-1 block text-sm font-medium text-gray-700">
                        Supplier Code <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="supplier_code" name="supplier_code"
                           value="{{ old('supplier_code', $supplier->supplier_code) }}"
                           required maxlength="50"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('supplier_code')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-gray-700">
                        Supplier Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name', $supplier->name) }}"
                           required maxlength="255"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="contact_person" class="mb-1 block text-sm font-medium text-gray-700">
                        Contact Person
                    </label>
                    <input type="text" id="contact_person" name="contact_person"
                           value="{{ old('contact_person', $supplier->contact_person) }}"
                           maxlength="255"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('contact_person')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="mb-1 block text-sm font-medium text-gray-700">
                        Phone
                    </label>
                    <input type="text" id="phone" name="phone"
                           value="{{ old('phone', $supplier->phone) }}"
                           maxlength="30"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('phone')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-gray-700">
                        Email
                    </label>
                    <input type="email" id="email" name="email"
                           value="{{ old('email', $supplier->email) }}"
                           maxlength="255"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tax_number" class="mb-1 block text-sm font-medium text-gray-700">
                        Tax Number
                    </label>
                    <input type="text" id="tax_number" name="tax_number"
                           value="{{ old('tax_number', $supplier->tax_number) }}"
                           maxlength="100"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('tax_number')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="payment_terms_days" class="mb-1 block text-sm font-medium text-gray-700">
                        Payment Terms (Days) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="payment_terms_days" name="payment_terms_days"
                           value="{{ old('payment_terms_days', $supplier->payment_terms_days) }}"
                           min="0" step="1" required
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('payment_terms_days')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="is_active" class="mb-1 block text-sm font-medium text-gray-700">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select id="is_active" name="is_active" required
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="1" @selected((string) old('is_active', (int) $supplier->is_active) === '1')>
                            Active
                        </option>
                        <option value="0" @selected((string) old('is_active', (int) $supplier->is_active) === '0')>
                            Inactive
                        </option>
                    </select>
                    @error('is_active')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="address" class="mb-1 block text-sm font-medium text-gray-700">
                        Address
                    </label>
                    <textarea id="address" name="address" rows="3"
                              class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $supplier->address) }}</textarea>
                    @error('address')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="notes" class="mb-1 block text-sm font-medium text-gray-700">
                        Notes
                    </label>
                    <textarea id="notes" name="notes" rows="3"
                              class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes', $supplier->notes) }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.suppliers.index') }}"
               class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                Update Supplier
            </button>
        </div>
    </form>
</div>
@endsection