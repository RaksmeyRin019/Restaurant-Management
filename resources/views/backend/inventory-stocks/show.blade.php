
@extends('layouts.backend.app')

@section('title', 'Inventory Stock Details')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Inventory Stock Details</h4>
            <p class="text-muted mb-0">
                View inventory quantity and valuation information.
            </p>
        </div>

        <a href="{{ route('admin.inventory-stocks.index') }}"
           class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Stocks
        </a>
    </div>

    @php
        $item = $stock->inventoryItem;
        $quantity = (float) $stock->quantity;
        $averageCost = (float) $stock->average_cost;
        $totalValue = $quantity * $averageCost;
    @endphp

    <div class="row">

        {{-- Inventory Item --}}
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Inventory Item Information</h5>
                </div>

                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <th width="40%">Item Name</th>
                            <td>{{ $item?->name ?? 'N/A' }}</td>
                        </tr>

                        <tr>
                            <th>Item Type</th>
                            <td>
                                {{ ucfirst($item?->item_type ?? 'N/A') }}
                            </td>
                        </tr>

                        <tr>
                            <th>Source</th>
                            <td>
                                @if($item?->ingredient)
                                    Ingredient:
                                    {{ $item->ingredient->name }}
                                @elseif($item?->productVariation)
                                    Product Variation:
                                    {{ $item->productVariation->product?->name ?? 'N/A' }}
                                    - {{ $item->productVariation->name }}
                                @else
                                    N/A
                                @endif
                            </td>
                        </tr>

                        <tr>
                            <th>Unit</th>
                            <td>
                                {{ $item?->unit?->name ?? 'N/A' }}
                                ({{ $item?->unit?->abbreviation ?? '-' }})
                            </td>
                        </tr>

                        <tr>
                            <th>Item Status</th>
                            <td>
                                @if($item?->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Warehouse --}}
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Warehouse Information</h5>
                </div>

                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <th width="40%">Warehouse</th>
                            <td>{{ $stock->warehouse?->name ?? 'N/A' }}</td>
                        </tr>

                        <tr>
                            <th>Warehouse Code</th>
                            <td>
                                {{ $stock->warehouse?->warehouse_code ?? 'N/A' }}
                            </td>
                        </tr>

                        <tr>
                            <th>Warehouse Type</th>
                            <td>
                                {{ ucfirst($stock->warehouse?->warehouse_type ?? 'N/A') }}
                            </td>
                        </tr>

                        <tr>
                            <th>Branch</th>
                            <td>
                                {{ $stock->warehouse?->branch?->name ?? 'N/A' }}
                            </td>
                        </tr>

                        <tr>
                            <th>Warehouse Status</th>
                            <td>
                                @if($stock->warehouse?->status === 'active')
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Stock Summary --}}
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Stock Summary</h5>
                </div>

                <div class="card-body">
                    <div class="row">

                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3">
                                <div class="text-muted small">
                                    Available Quantity
                                </div>

                                <h4 class="mb-0">
                                    {{ number_format($quantity, 4) }}
                                    {{ $item?->unit?->abbreviation }}
                                </h4>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3">
                                <div class="text-muted small">
                                    Average Cost
                                </div>

                                <h4 class="mb-0">
                                    {{ number_format($averageCost, 4) }}
                                </h4>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3">
                                <div class="text-muted small">
                                    Total Stock Value
                                </div>

                                <h4 class="mb-0">
                                    {{ number_format($totalValue, 4) }}
                                </h4>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3">
                                <div class="text-muted small">
                                    Last Updated
                                </div>

                                <h6 class="mb-0">
                                    {{ $stock->updated_at?->format('d M Y, h:i A') }}
                                </h6>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
