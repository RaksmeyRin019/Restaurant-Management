@extends('layouts.backend.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6 print:hidden">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Branch Table QR Codes
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                {{ $selectedBranch->name }}
            </p>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('admin.restaurant-tables.index') }}"
               class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">
                Back
            </a>

            <button onclick="window.print()"
                    class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
                Print All QR Codes
            </button>
        </div>
    </div>

    @if($qrCodes->isEmpty())
        <div class="bg-white rounded-xl border border-gray-200 p-8 text-center">
            <p class="text-gray-500">
                No active tables with QR codes were found in this branch.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 print-grid">
            @foreach($qrCodes as $item)
                <div class="bg-white border border-gray-200 rounded-xl p-5 text-center qr-card">

                    <h2 class="text-lg font-bold text-gray-800">
                        Table {{ $item['table']->table_number }}
                    </h2>

                    @if($item['table']->name)
                        <p class="text-sm text-gray-500 mt-1">
                            {{ $item['table']->name }}
                        </p>
                    @endif

                    <div class="flex justify-center my-4 qr-image">
                        {!! $item['svg'] !!}
                    </div>

                    <p class="text-xs text-gray-500 break-all">
                        {{ $item['url'] }}
                    </p>

                    <p class="text-xs font-semibold text-gray-700 mt-3">
                        Scan to order
                    </p>

                </div>
            @endforeach
        </div>
    @endif

</div>

<style>
    @media print {
        @page {
            size: A4;
            margin: 10mm;
        }

        body {
            background: white !important;
        }

        .print\:hidden {
            display: none !important;
        }

        .print-grid {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 12px !important;
        }

        .qr-card {
            break-inside: avoid;
            page-break-inside: avoid;
            border: 1px solid #d1d5db !important;
            border-radius: 8px !important;
            box-shadow: none !important;
        }

        .qr-image svg {
            width: 180px;
            height: 180px;
        }
    }
</style>
@endsection