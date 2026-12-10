@extends('template.layout')
@section('title', $type === 'receive' ? 'Receive from vendor' : 'Send to vendor')

@section('content')
    @php
        $isReceive = $type === 'receive';
        $oldLines = old('lines', [['raw_material_id' => '', 'quantity' => '']]);
    @endphp
    <div class="pb-4">
        <div class="py-4 d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h4 mb-0">{{ $isReceive ? 'Receive from vendor' : 'Send to vendor' }}</h1>
                <p class="mb-0">
                    {{ $isReceive
                        ? 'Unused raw returned from vendor. Pending goes down and warehouse qty goes up.'
                        : 'Send one or more raw materials. Warehouse qty goes down (negative allowed).' }}
                </p>
            </div>
            <a href="{{ route('raw-material-transfers.index') }}" class="btn btn-sm btn-secondary">Back</a>
        </div>

        <form method="post" action="{{ route('raw-material-transfers.store') }}" id="rmTransferForm">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">

            <div class="card p-4 mb-3">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Vendor</label>
                        <select name="vendor_id" class="form-select ams-search-select" data-ams-search="1" data-search-placeholder="Search vendor" required>
                            <option value="">Select vendor</option>
                            @foreach($vendors as $vendor)
                                <option value="{{ $vendor->id }}" @selected((string) old('vendor_id') === (string) $vendor->id)>{{ $vendor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date</label>
                        <x-ams-date-input name="transfer_date" :value="old('transfer_date', now())" required />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" value="{{ old('notes') }}">
                    </div>
                </div>
            </div>

            <div class="card p-4 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0">Materials</h2>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addLineBtn">Add line</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-flush mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Raw material</th>
                                <th class="text-end" style="width:10rem;">Qty</th>
                                <th style="width:4rem;"></th>
                            </tr>
                        </thead>
                        <tbody id="linesBody">
                            @foreach($oldLines as $i => $line)
                                <tr class="rm-line">
                                    <td>
                                        <select name="lines[{{ $i }}][raw_material_id]" class="form-select ams-search-select" data-ams-search="1" data-search-placeholder="Search material" required>
                                            <option value="">Select material</option>
                                            @foreach($materials as $material)
                                                <option value="{{ $material->id }}"
                                                    data-qty="{{ number_format((float) $material->quantity, 3, '.', '') }}"
                                                    @selected((string) ($line['raw_material_id'] ?? '') === (string) $material->id)>
                                                    {{ $material->displayName() }} · stock {{ number_format((float) $material->quantity, 3) }} {{ $material->unit }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" min="0.001" step="0.001" name="lines[{{ $i }}][quantity]" class="form-control text-end" value="{{ $line['quantity'] ?? '' }}" required>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger rm-remove">×</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <button type="submit" class="btn btn-gray-800">{{ $isReceive ? 'Save receive' : 'Save send' }}</button>
        </form>
    </div>
@endsection

@push('scripts')
    @php
        $materialOptionsJson = $materials->map(function ($m) {
            return [
                'id' => $m->id,
                'label' => $m->displayName().' · stock '.number_format((float) $m->quantity, 3).' '.$m->unit,
            ];
        })->values();
    @endphp
    <script>
        (function () {
            const body = document.getElementById('linesBody');
            const addBtn = document.getElementById('addLineBtn');
            const materialOptions = @json($materialOptionsJson);

            function nextIndex() {
                return body.querySelectorAll('tr.rm-line').length;
            }

            function refreshCombos(scope) {
                if (window.amsDestroySearchSelects) window.amsDestroySearchSelects(scope || body);
                if (window.amsInitSearchSelects) window.amsInitSearchSelects(scope || body);
            }

            function bindRemove(row) {
                row.querySelector('.rm-remove').addEventListener('click', function () {
                    if (body.querySelectorAll('tr.rm-line').length <= 1) {
                        row.querySelector('select').value = '';
                        row.querySelector('input').value = '';
                        refreshCombos(row);
                        return;
                    }
                    row.remove();
                });
            }

            function addRow() {
                const i = nextIndex();
                const tr = document.createElement('tr');
                tr.className = 'rm-line';
                let opts = '<option value="">Select material</option>';
                materialOptions.forEach(function (m) {
                    opts += '<option value="' + m.id + '">' + m.label + '</option>';
                });
                tr.innerHTML =
                    '<td><select name="lines[' + i + '][raw_material_id]" class="form-select ams-search-select" data-ams-search="1" data-search-placeholder="Search material" required>' + opts + '</select></td>' +
                    '<td><input type="number" min="0.001" step="0.001" name="lines[' + i + '][quantity]" class="form-control text-end" required></td>' +
                    '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger rm-remove">×</button></td>';
                body.appendChild(tr);
                bindRemove(tr);
                refreshCombos(tr);
            }

            body.querySelectorAll('tr.rm-line').forEach(bindRemove);
            addBtn.addEventListener('click', addRow);
        })();
    </script>
@endpush
