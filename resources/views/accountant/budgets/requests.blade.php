@extends('layouts.app')
@section('title', 'Budget Requests')
@section('content')
<div class="page-header"><div><h2>Budget Requests</h2><p class="page-subtitle">Budget requests awaiting accountant review, admin approval, or revision.</p></div><a href="{{ route('accountant.budgets.overview') }}" class="btn btn-secondary">Back to Overview</a></div>

<div class="summary-cards">
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Total Requests</h3><p class="card-amount">{{ $counts['total'] ?? 0 }}</p><p class="summary-desc">All records</p></div></div>
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Pending Review</h3><p class="card-amount">{{ $counts['pending'] ?? 0 }}</p><p class="summary-desc">Submitted / Under Review</p></div></div>
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Awaiting Approval</h3><p class="card-amount">{{ $counts['approval'] ?? 0 }}</p><p class="summary-desc">Forwarded to admin</p></div></div>
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Approved</h3><p class="card-amount">{{ $counts['approved'] ?? 0 }}</p><p class="summary-desc">Approved / Active</p></div></div>
</div>

<div class="dashboard-card">
    <div class="card-head-row"><h3>Requests</h3></div>
    <form method="GET" class="filter-form" style="align-items:flex-end;">
        <div class="form-group" style="flex:0 1 200px;min-width:160px;"><label>Search Plan</label><input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Plan name / department / program"></div>
        <div class="form-group" style="min-width:170px;"><label>Academic Year</label><select name="academic_year" class="form-control"><option value="">All Academic Years</option>@foreach(($years ?? []) as $y)<option value="{{ $y }}" {{ request('academic_year')===$y?'selected':'' }}>{{ $y }}</option>@endforeach</select></div>
        <div class="form-group" style="min-width:160px;"><label>Status</label><select name="status" class="form-control"><option value="">All statuses</option>@foreach(['draft'=>'Draft','submitted'=>'Submitted','under_review'=>'Under Review','approved'=>'Approved','active'=>'Active','for_approval'=>'For Approval','for_revision'=>'For Revision','revision'=>'Revision','rejected'=>'Rejected','cancelled'=>'Cancelled'] as $k=>$l)<option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $l }}</option>@endforeach</select></div>
        <div style="display:flex;gap:8px;"><button class="btn btn-secondary">Filter</button><a href="{{ route('accountant.budgets.overview') }}" class="btn btn-secondary">Clear</a></div>
    </form>
    <div class="table-responsive"><table class="table"><thead><tr><th>Budget ID</th><th>Plan</th><th>Academic Year</th><th>Department</th><th style="text-align:right;">Proposed</th><th style="text-align:right;">Approved</th><th>Status</th><th>Action</th></tr></thead><tbody>
    @forelse($plans as $p)
        <tr>
            <td><strong>#{{ $p->id }}</strong></td>
            <td><strong>{{ $p->budget_name }}</strong><br><span class="summary-desc">{{ $p->budget_category }}</span></td>
            <td>{{ $p->academic_year }}</td>
            <td>{{ $p->department ?? '—' }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($p->proposed_amount_value ?? $p->allocated_amount), 2) }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($p->approved_amount_value ?? 0), 2) }}</td>
            <td>@include('accountant.partials.status-badge', ['status' => $p->status])</td>
            <td><a href="{{ route('accountant.budgets.show',$p) }}" class="btn btn-sm btn-secondary">View</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="summary-desc">No financial records available.</td></tr>
    @endforelse</tbody></table></div>
    {{ $plans->links() }}
</div>
@endsection
