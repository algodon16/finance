@extends('layouts.app')

@section('title', 'Item Catalog')

@section('content')
<div class="page-header no-print">
    <div>
        <h2>Item Catalog</h2>
        <p style="color:#64748b;margin:4px 0 0;">Local reference catalog for staff budget requests.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-primary" href="{{ route('admin.item-catalogs.create') }}">Add Item</a>
    </div>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <form method="GET" action="{{ route('admin.item-catalogs.index') }}" style="margin-bottom:12px;display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap;">
        <input type="text" name="search" class="form-control" placeholder="Search item code, name, category" value="{{ $search }}" style="max-width:320px;">
        <select name="status" class="form-control" style="max-width:150px;">
            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
        </select>
        <select name="category" class="form-control" style="max-width:200px;">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="{{ route('admin.item-catalogs.index') }}" class="btn btn-secondary">Clear</a>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Item Code</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Unit</th>
                    <th style="text-align:right;">Reference Price</th>
                    <th style="text-align:right;">Available Stock</th>
                    <th>Source</th>
                    <th>Status</th>
                    <th style="text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td><strong>{{ $item->item_code }}</strong></td>
                        <td>{{ $item->item_name }}</td>
                        <td>{{ $item->category }}</td>
                        <td>{{ $item->unit_of_measurement }}</td>
                        <td style="text-align:right;">
                            @if($item->reference_unit_price !== null)
                                ₱{{ number_format($item->reference_unit_price, 2) }}
                            @else
                                <span class="text-muted">Not set</span>
                            @endif
                        </td>
                        <td style="text-align:right;">{{ $item->available_stock ?? '—' }}</td>
                        <td>{{ $item->source_system }}</td>
                        <td>
                            <span class="status {{ $item->status === 'active' ? 'st-green' : 'st-red' }}">{{ ucfirst($item->status) }}</span>
                        </td>
                        <td style="text-align:center;">
                            <a href="{{ route('admin.item-catalogs.show', $item) }}" class="view-all-link" style="font-size:0.85rem;">View</a>
                            · <a href="{{ route('admin.item-catalogs.edit', $item) }}" class="view-all-link" style="font-size:0.85rem;">Edit</a>
                            · <form method="POST" action="{{ route('admin.item-catalogs.toggle', $item) }}" style="display:inline;" onsubmit="return confirm('Change status to {{ $item->status === 'active' ? 'inactive' : 'active' }}?');">
                                @csrf @method('POST')
                                <button type="submit" class="btn btn-secondary btn-sm">{{ $item->status === 'active' ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center muted-text">No items found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:10px;">{{ $items->links() }}</div>
</div>

<style>
.btn-sm { padding: 4px 10px; font-size: 0.8rem; }
.text-muted { color: #6b7280; }
</style>
@endsection
