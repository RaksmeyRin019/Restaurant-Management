@extends('layouts.backend.app')

@section('content')

<div class="space-y-6 p-5 sm:p-8">

    {{-- Page Heading --}}
    <div>
        <p class="text-sm text-slate-400">
            Workspace / Restaurant Tables / Edit
        </p>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Edit Restaurant Table
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Update information for table
            <span class="font-semibold text-slate-700">
                {{ $table->table_number }}
            </span>.
        </p>
    </div>

    {{-- Form --}}
    <div class="mx-auto max-w-3xl rounded-2xl border border-slate-100 bg-white p-6 shadow-sm sm:p-8">

        <form
            method="POST"
            action="{{ route('admin.restaurant-tables.update', $table) }}"
        >
            @include('backend.restaurant-tables.partials.form', [
                'table' => $table,
                'isEdit' => true,
            ])

        </form>

    </div>

</div>

@endsection
