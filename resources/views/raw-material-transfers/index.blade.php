@extends('template.layout')
@section('title', 'Raw material transfers')

@section('content')
    <div class="pb-4">
        <div class="py-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h1 class="h4 mb-0">Send / Receive</h1>
                <p class="mb-0">Send raw material to vendors and receive unused quantity back.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('raw-material-transfers.create', ['type' => 'send']) }}" class="btn btn-sm btn-gray-800">Send to vendor</a>
                <a href="{{ route('raw-material-transfers.create', ['type' => 'receive']) }}" class="btn btn-sm btn-outline-primary">Receive from vendor</a>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ route('raw-material-transfers.index') }}" @class(['btn', 'btn-sm', 'btn-primary' => ! $type, 'btn-outline-secondary' => $type])>All</a>
            <a href="{{ route('raw-material-transfers.index', ['type' => 'send']) }}" @class(['btn', 'btn-sm', 'btn-primary' => $type === 'send', 'btn-outline-secondary' => $type !== 'send'])>Send</a>
            <a href="{{ route('raw-material-transfers.index', ['type' => 'receive']) }}" @class(['btn', 'btn-sm', 'btn-primary' => $type === 'receive', 'btn-outline-secondary' => $type !== 'receive'])>Receive</a>
        </div>

        <div class="card">
            <div class="table-responsive py-4">
                <table class="table table-flush" data-datatable="true">
                    <thead class="thead-light">
                        <tr>
                            <th>No.</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Vendor</th>
                            <th class="text-end">Lines</th>
                            <th class="text-end">Total qty</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $transfer)
                            <tr>
                                <td class="fw-semibold">{{ $transfer->transfer_no }}</td>
                                <td>{{ ams_date($transfer->transfer_date) }}</td>
                                <td>
                                    <span @class(['badge', 'bg-danger' => $transfer->isSend(), 'bg-success' => ! $transfer->isSend()])>
                                        {{ $transfer->typeLabel() }}
                                    </span>
                                </td>
                                <td>{{ $transfer->vendor?->name ?: '—' }}</td>
                                <td class="text-end">{{ $transfer->lines->count() }}</td>
                                <td class="text-end">{{ number_format($transfer->totalQuantity(), 3) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('raw-material-transfers.show', $transfer) }}" class="btn btn-sm btn-outline-primary">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No transfers yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
