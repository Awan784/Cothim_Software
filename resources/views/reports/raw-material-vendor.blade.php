@extends('reports.print')

@section('body')
    <table class="items">
        <thead>
            <tr>
                <th>Vendor</th>
                <th>Raw material</th>
                <th>Unit</th>
                <th class="num">Sent</th>
                <th class="num">Received</th>
                <th class="num">Pending</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row['vendor'] }}</td>
                    <td>{{ $row['material'] }}</td>
                    <td>{{ $row['unit'] ?: '—' }}</td>
                    <td class="num">{{ ams_num($row['sent']) }}</td>
                    <td class="num">{{ ams_num($row['received']) }}</td>
                    <td class="num">{{ ams_num($row['pending']) }}</td>
                </tr>
            @empty
                <tr class="empty">
                    <td colspan="6">No send/receive transfers for the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
        @if($rows->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="3">Total</td>
                    <td class="num">{{ ams_num($totalSent) }}</td>
                    <td class="num">{{ ams_num($totalReceived) }}</td>
                    <td class="num">{{ ams_num($totalPending) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
