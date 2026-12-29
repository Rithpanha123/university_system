@extends('layouts.app')

@section('title', 'Edit Class')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('classes.index') }}" class="text-sm font-semibold text-rose-800">&larr; Back to classes</a>
        <h1 class="mt-3 text-2xl font-bold text-slate-800">Edit class: {{ $class->class_name }}</h1>
    </div>
    <form action="{{ route('classes.update', $class) }}" method="POST" class="space-y-5 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        @csrf
        @method('PUT')
        @include('layouts.classes._form')
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('classes.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</a>
            <button type="submit" class="rounded-lg bg-rose-800 px-5 py-2 text-sm font-semibold text-white hover:bg-rose-900">Save changes</button>
        </div>
    </form>
</div>
@endsection
