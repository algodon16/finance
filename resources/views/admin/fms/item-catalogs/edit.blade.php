@extends('layouts.app')

@section('title', 'Edit Catalog Item')

@section('content')
<div class="page-header no-print">
    <div><h2>Edit Catalog Item</h2><p style="color:#64748b;margin:4px 0 0;">{{ $item->item_code }} · {{ $item->item_name }}</p></div>
    <a class="btn btn-secondary" href="{{ route('admin.item-catalogs.index') }}">Back</a>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <form method="POST" action="{{ route('admin.item-catalogs.update', $item) }}">
        @csrf @method('PUT')
        <div class="form-group">
            <label>Item Code (read-only)</label>
            <input type="text" class="form-control" readonly value="{{ $item->item_code }}">
        </div>
        <div class="form-group">
            <label>Item Name</label>
            <input type="text" name="item_name" class="form-control" required value="{{ old('item_name', $item->item_name) }}">
        </div>
        <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" class="form-control" required value="{{ old('category', $item->category) }}">
        </div>
        <div class="form-group">
            <label>Unit of Measurement</label>
            <input type="text" name="unit_of_measurement" class="form-control" required value="{{ old('unit_of_measurement', $item->unit_of_measurement) }}">
        </div>
        <div class="form-group">
            <label>Reference Unit Price (₱)</label>
            <input type="number" name="reference_unit_price" class="form-control" step="0.01" min="0" value="{{ old('reference_unit_price', $item->reference_unit_price) }}">
        </div>
        <div class="form-group">
            <label>Available Stock</label>
            <input type="number" name="available_stock" class="form-control" min="0" value="{{ old('available_stock', $item->available_stock) }}">
        </div>
        <div class="form-group">
            <label>Source System</label>
            <select name="source_system" class="form-control">
                <option value="LOCAL" {{ old('source_system', $item->source_system) === 'LOCAL' ? 'selected' : '' }}>LOCAL</option>
                <option value="PCMS" {{ old('source_system', $item->source_system) === 'PCMS' ? 'selected' : '' }}>PCMS</option>
            </select>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="active" {{ old('status', $item->status) === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ old('status', $item->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div style="display:flex;gap:8px;margin-top:16px;">
            <button type="submit" class="btn btn-primary">Update Item</button>
            <a href="{{ route('admin.item-catalogs.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
