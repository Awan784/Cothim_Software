@extends('template.layout')
@section('title', $transfer->transfer_no)

@section('content')
    <div class="pb-4">
        <div class="py-4 d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h1 class="h4 mb-1">{{ $transfer->transfer_no }}</h1>
                <p class="mb-0 text-muted">
                    {{ $transfer->typeLabel() }} · {{ $transfer->vendor?->name }} · {{ ams_date($transfer->transfer_date) }}
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('raw-material-transfers.index') }}" class="btn btn-sm btn-secondary">Back</a>
                <form method="post" action="{{ route('raw-material-transfers.destroy', $transfer) }}" onsubmit="return confirm('Delete this transfer and reverse stock?');">
                    @csrf
                    @method('delete')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            </div>
        </div>

        @if($transfer->notes)
            <p class="text-muted">{{ $transfer->notes }}</p>
        @endif

        <div class="card">
            <div class="table-responsive py-3">
                <table class="table table-flush mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Raw material</th>
                            <th>Unit</th>
                            <th class="text-end">Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transfer->lines as $line)
                            <tr>
                                <td>{{ $line->rawMaterial?->name ?: '—' }}</td>
                                <td>{{ $line->rawMaterial?->unit ?: '—' }}</td>
                                <td class="text-end">{{ number_format((float) $line->quantity, 3) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">Total</td>
                            <td class="text-end">{{ number_format($transfer->totalQuantity(), 3) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
