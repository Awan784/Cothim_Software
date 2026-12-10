@extends('template.layout')
@section('title', 'Raw materials')

@section('content')
    <div class="pb-4">
        <div class="py-4 d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h4 mb-0">Raw materials</h1>
                <p class="mb-0">Warehouse stock of raw materials sent to vendors for processing.</p>
            </div>
            <a href="{{ route('raw-materials.create') }}" class="btn btn-sm btn-gray-800">Add raw material</a>
        </div>

        <div class="card">
            <div class="table-responsive py-4">
                <table class="table table-flush" data-datatable="true">
                    <thead class="thead-light">
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Unit</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Alert qty</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($materials as $material)
                            <tr @class(['ams-stock-alert' => $material->isLowStock() && (float) $material->quantity > 0, 'ams-stock-zero' => (float) $material->quantity <= 0])>
                                <td>{{ $material->code ?: '—' }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span>{{ $material->name }}</span>
                                        @if((float) $material->quantity <= 0)
                                            <span class="ams-status-tag is-overdue">Out</span>
                                        @elseif($material->isLowStock())
                                            <span class="ams-status-tag is-overdue">Alert</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $material->unit }}</td>
                                <td class="text-end {{ $material->isLowStock() ? 'text-danger fw-semibold' : '' }}">{{ number_format((float) $material->quantity, 3) }}</td>
                                <td class="text-end">{{ (float) $material->alert_quantity > 0 ? number_format((float) $material->alert_quantity, 3) : '—' }}</td>
                                <td>{{ $material->is_active ? 'Active' : 'Inactive' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('raw-materials.edit', $material) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route('raw-materials.destroy', $material) }}" method="post" class="d-inline">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this raw material?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No raw materials yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
