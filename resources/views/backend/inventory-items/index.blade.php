
@extends('layouts.backend.app')

@section('title', 'Inventory Items')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Inventory Items</h1>
            <p class="text-sm text-slate-500 mt-1">
                Manage ingredients and product variations used in inventory.
            </p>
        </div>

        @can('create', App\Models\InventoryItem::class)
            <a href="{{ route('admin.inventory-items.create') }}"
               class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                + Create Inventory Item
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('admin.inventory-items.index') }}"
              class="grid grid-cols-1 gap-4 md:grid-cols-4">

            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Search
                </label>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Search inventory item..."
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Item Type
                </label>
                <select name="item_type"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    <option value="">All Types</option>
                    <option value="ingredient" @selected(request('item_type') === 'ingredient')>
                        Ingredient
                    </option>
                    <option value="product" @selected(request('item_type') === 'product')>
                        Product
                    </option>
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select name="is_active"
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    <option value="">All Status</option>
                    <option value="1" @selected(request('is_active') === '1')>
                        Active
                    </option>
                    <option value="0" @selected(request('is_active') === '0')>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="md:col-span-4 flex flex-wrap gap-2">
                <button type="submit"
                        class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-900">
                    Apply Filters
                </button>

                <a href="{{ route('admin.inventory-items.index') }}"
                   class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-slate-500">
                            Name
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-slate-500">
                            Type
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-slate-500">
                            Source
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-slate-500">
                            Unit
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase text-slate-500">
                            Status
                        </th>
                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase text-slate-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse($inventoryItems as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $item->name }}
                                </div>
                                <div class="text-xs text-slate-400">
                                    #{{ $item->id }}
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <span class="rounded-lg px-3 py-1 text-xs font-semibold
                                    {{ $item->item_type === 'ingredient'
                                        ? 'bg-amber-50 text-amber-700'
                                        : 'bg-blue-50 text-blue-700' }}">
                                    {{ ucfirst($item->item_type) }}
                                </span>
                            </td>

                            <td class="px-6 py-4 text-sm text-slate-600">
                                @if($item->ingredient)
                                    Ingredient: {{ $item->ingredient->name }}
                                @elseif($item->productVariation)
                                    {{ $item->productVariation->product?->name }}
                                    - {{ $item->productVariation->name }}
                                @else
                                    <span class="text-slate-400">Not available</span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-sm text-slate-600">
                                {{ $item->unit?->abbreviation ?? '-' }}
                            </td>

                            <td class="px-6 py-4">
                                @if($item->is_active)
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                        Active
                                    </span>
                                @else
                                    <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-2">
                                    @can('view', $item)
                                        <a href="{{ route('admin.inventory-items.show', $item->id) }}"
                                           class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                            View
                                        </a>
                                    @endcan

                                    @can('update', $item)
                                        <a href="{{ route('admin.inventory-items.edit', $item->id) }}"
                                           class="rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-600 hover:bg-blue-50">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $item)
                                        <form method="POST"
                                              action="{{ route('admin.inventory-items.destroy', $item->id) }}"
                                              onsubmit="return confirm('Are you sure you want to delete this inventory item?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">
                                                Delete
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="text-slate-400 text-sm">
                                    No inventory items found.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 px-6 py-4">
            {{ $inventoryItems->links() }}
        </div>
    </div>

</div>
@endsection
