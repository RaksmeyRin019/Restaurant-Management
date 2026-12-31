@extends('layouts.Backend.app')

@section('content')
<div class="p-6">
    <div class="max-w-3xl mx-auto">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    Table QR Code
                </h1>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $table->name ?: 'Table ' . $table->table_number }}
                </p>
            </div>

            <a href="{{ route('admin.restaurant-tables.index') }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                Back to Tables
            </a>
        </div>

        @if(session('success'))
            <div class="mb-4 p-4 rounded-lg bg-green-100 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">

            <div class="text-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800">
                    {{ $table->table_number }}
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $table->branch->name ?? 'Branch' }}
                </p>
            </div>

            <div class="flex justify-center mb-6">
                <div class="p-4 border rounded-xl bg-white">
                    {!! $qrCode !!}
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Customer Ordering URL
                </label>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input
                        type="text"
                        readonly
                        value="{{ $url }}"
                        id="qrUrl"
                        class="w-full rounded-lg border-gray-300 bg-gray-50 text-sm"
                    >

                    <button
                        type="button"
                        onclick="copyQrUrl()"
                        class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700"
                    >
                        Copy URL
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap justify-center gap-3">

                <a href="{{ route('admin.restaurant-tables.qr.download', $table->id) }}"
                   class="px-5 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                    Download QR
                </a>

                <button
                    type="button"
                    onclick="window.print()"
                    class="px-5 py-2 rounded-lg bg-gray-800 text-white hover:bg-gray-900"
                >
                    Print QR
                </button>

            </div>

            <div class="border-t mt-6 pt-6">
                <h3 class="font-semibold text-gray-800 mb-2">
                    Regenerate QR Code
                </h3>

                <p class="text-sm text-gray-500 mb-4">
                    Regenerating creates a new QR token. The previous QR code
                    will no longer work.
                </p>

                <form
                    method="POST"
                    action="{{ route('admin.restaurant-tables.qr.regenerate', $table->id) }}"
                    onsubmit="return confirm('Are you sure you want to regenerate this QR code? The previous QR code will become invalid.');"
                >
                    @csrf

                    <button
                        type="submit"
                        class="px-5 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700"
                    >
                        Regenerate QR Code
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
    function copyQrUrl() {
        const input = document.getElementById('qrUrl');

        navigator.clipboard.writeText(input.value)
            .then(() => alert('QR URL copied successfully.'))
            .catch(() => {
                input.select();
                document.execCommand('copy');
                alert('QR URL copied successfully.');
            });
    }
</script>

<style>
    @media print {
        body * {
            visibility: hidden;
        }

        .p-4.border,
        .p-4.border * {
            visibility: visible;
        }

        .p-4.border {
            position: absolute;
            left: 50%;
            top: 100px;
            transform: translateX(-50%);
            border: none !important;
        }
    }
</style>
@endsection
