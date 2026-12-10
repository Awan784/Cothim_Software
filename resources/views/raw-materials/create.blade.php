@extends('template.layout')
@section('title', 'Add raw material')

@section('content')
    <div class="pb-4">
        <div class="py-4 d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h4 mb-0">Add raw material</h1>
                <p class="mb-0">Set opening quantity in your warehouse.</p>
            </div>
            <a href="{{ route('raw-materials.index') }}" class="btn btn-sm btn-secondary">Back</a>
        </div>
        <div class="card p-4">
            <form method="post" action="{{ route('raw-materials.store') }}">
                @csrf
                @include('raw-materials._fields', ['material' => $material])
                <button class="btn btn-gray-800" type="submit">Save</button>
            </form>
        </div>
    </div>
@endsection
