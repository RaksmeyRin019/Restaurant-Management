@extends('layouts.backend.app')

@section('content')

<div class="space-y-6 p-5 sm:p-8">

    {{-- Page Heading --}}
    <div>
        <p class="text-sm text-slate-400">
            Workspace / Restaurant Tables / Create
        </p>

        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            Create Restaurant Table
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Add a new dining table to one of your branches.
        </p>
    </div>

    {{-- Form --}}
    <div class="mx-auto max-w-3xl rounded-2xl border border-slate-100 bg-white p-6 shadow-sm sm:p-8">

        <form
            method="POST"
            action="{{ route('admin.restaurant-tables.store') }}"
        >
            @include('backend.restaurant-tables.partials.form')

        </form>

    </div>

</div>

@endsection
