<div class="row">
    <div class="col-md-8 mb-3">
        <label class="form-label">Name</label>
        <input name="name" value="{{ old('name', $material->name) }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Code</label>
        <input name="code" value="{{ old('code', $material->code) }}" class="form-control @error('code') is-invalid @enderror">
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Unit</label>
        <input name="unit" value="{{ old('unit', $material->unit ?: 'kg') }}" class="form-control @error('unit') is-invalid @enderror" required>
        @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Quantity</label>
        <input name="quantity" type="number" step="0.001" value="{{ old('quantity', $material->quantity ?? 0) }}" class="form-control @error('quantity') is-invalid @enderror" required>
        @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Alert quantity</label>
        <input name="alert_quantity" type="number" step="0.001" min="0" value="{{ old('alert_quantity', $material->alert_quantity ?? 0) }}" class="form-control @error('alert_quantity') is-invalid @enderror">
        <div class="form-text">Shows alert when qty is at or below this.</div>
        @error('alert_quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Notes</label>
    <textarea name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $material->notes) }}</textarea>
    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
        {{ old('is_active', $material->is_active ?? true) ? 'checked' : '' }}>
    <label class="form-check-label" for="is_active">Active</label>
</div>
