@extends('layouts.app')

@section('title', 'Catalog Item Details')

@section('content')
<div class="page-header no-print">
    <div><h2>Item Details</h2><p style="color:#64748b;margin:4px 0 0;">{{ $item->item_code }}</p></div>
    <a class="btn btn-secondary" href="{{ route('admin.item-catalogs.index') }}">Back</a>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <table class="table">
        <tbody>
            <tr><th>Item Code</th><td>{{ $item->item_code }}</td></tr>
            <tr><th>Item Name</th><td>{{ $item->item_name }}</td></tr>
            <tr><th>Category</th><td>{{ $item->category }}</td></tr>
            <tr><th>Unit of Measurement</th><td>{{ $item->unit_of_measurement }}</td></tr>
            <tr><th>Reference Unit Price</th><td>@if($item->reference_unit_price !== null)₱{{ number_format($item->reference_unit_price, 2) }}@elseNot set@endif</td></tr>
            <tr><th>Available Stock</th><td>{{ $item->available_stock ?? '—' }}</td></tr>
            <tr><th>External Item ID</th><td>{{ $item->external_item_id ?? '—' }}</td></tr>
            <tr><th>Source System</th><td>{{ $item->source_system }}</td></tr>
            <tr><th>Status</th><td><span class="status {{ $item->status === 'active' ? 'st-green' : 'st-red' }}">{{ ucfirst($item->status) }}</span></td></tr>
            <tr><th>Last Synchronized</th><td>{{ optional($item->last_synchronized_at)->format('M d, Y h:i A') ?? 'Never' }}</td></tr>
            <tr><th>Created At</th><td>{{ $item->created_at->format('M d, Y h:i A') }}</td></tr>
        </tbody>
    </table>
    <div style="margin-top:16px;display:flex;gap:8px;">
        <a href="{{ route('admin.item-catalogs.edit', $item) }}" class="btn btn-primary">Edit</a>
        <a href="{{ route('admin.item-catalogs.index') }}" class="btn btn-secondary">Back</a>
    </div>
</div>
@endsection
