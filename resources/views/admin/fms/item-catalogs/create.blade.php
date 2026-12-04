@extends('layouts.app')

@section('title', 'Add Catalog Item')

@section('content')
<div class="page-header no-print">
    <div><h2>Add Catalog Item</h2><p style="color:#64748b;margin:4px 0 0;">Add a new item to the local reference catalog.</p></div>
    <a class="btn btn-secondary" href="{{ route('admin.item-catalogs.index') }}">Back</a>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <form method="POST" action="{{ route('admin.item-catalogs.store') }}">
        @csrf
        <div class="form-group">
            <label>Item Code</label>
            <input type="text" name="item_code" class="form-control" required placeholder="e.g. BOND-PAPER-A4" value="{{ old('item_code') }}">
        </div>
        <div class="form-group">
            <label>Item Name</label>
            <input type="text" name="item_name" class="form-control" required value="{{ old('item_name') }}">
        </div>
        <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" class="form-control" required value="{{ old('category', 'Office Supplies') }}">
        </div>
        <div class="form-group">
            <label>Unit of Measurement</label>
            <input type="text" name="unit_of_measurement" class="form-control" required value="{{ old('unit_of_measurement', 'Piece') }}">
        </div>
        <div class="form-group">
            <label>Reference Unit Price (₱)</label>
            <input type="number" name="reference_unit_price" class="form-control" step="0.01" min="0" value="{{ old('reference_unit_price') }}">
        </div>
        <div class="form-group">
            <label>Available Stock</label>
            <input type="number" name="available_stock" class="form-control" min="0" value="{{ old('available_stock') }}">
        </div>
        <div class="form-group">
            <label>Source System</label>
            <select name="source_system" class="form-control">
                <option value="LOCAL" {{ old('source_system', 'LOCAL') === 'LOCAL' ? 'selected' : '' }}>LOCAL (temporary)</option>
                <option value="PCMS" {{ old('source_system') === 'PCMS' ? 'selected' : '' }}>PCMS (future integration)</option>
            </select>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div style="display:flex;gap:8px;margin-top:16px;">
            <button type="submit" class="btn btn-primary">Add Item</button>
            <a href="{{ route('admin.item-catalogs.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
