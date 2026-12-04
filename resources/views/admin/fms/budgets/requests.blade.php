@extends('layouts.admin')
@section('title', 'Budget Requests Inbox')
@section('content')
<div class="page-header">
    <div><h2>Budget Requests Inbox</h2><p style="color:#64748b;margin:4px 0 0;">Requests forwarded by the accountant for admin approval.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-secondary" href="{{ route('admin.budgets.index') }}">Budget Plans</a>
        <a class="btn btn-secondary" href="{{ route('admin.budgets.overview') }}">Budget Overview</a>
    </div>
</div>

<div class="fms-stat-grid">
    <div class="fms-stat"><h4>For Approval</h4><p class="val">{{ $counts['for_approval'] ?? 0 }}</p></div>
    <div class="fms-stat"><h4>Approved</h4><p class="val">{{ $counts['approved'] ?? 0 }}</p></div>
    <div class="fms-stat"><h4>Rejected</h4><p class="val">{{ $counts['rejected'] ?? 0 }}</p></div>
    <div class="fms-stat"><h4>Returned</h4><p class="val">{{ $counts['returned'] ?? 0 }}</p></div>
</div>

<div class="fms-panel">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
        <div><label style="font-size:0.8rem;">Status</label><br><select name="tab" class="form-control" style="max-width:180px;">
            <option value="for_approval" {{ ($tab ?? 'for_approval') === 'for_approval' ? 'selected' : '' }}>For Approval</option>
            <option value="all" {{ ($tab ?? 'for_approval') === 'all' ? 'selected' : '' }}>All</option>
            @foreach(['submitted' => 'Submitted', 'under_review' => 'Under Review', 'approved' => 'Approved', 'active' => 'Active', 'rejected' => 'Rejected', 'for_revision' => 'For Revision', 'revision' => 'Revision', 'cancelled' => 'Cancelled', 'draft' => 'Draft'] as $k => $l)
                <option value="{{ $k }}" {{ ($tab ?? 'for_approval') === $k ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select></div>
        <div><button class="btn btn-secondary" type="submit">Filter</button></div>
    </form>
</div>

<div class="fms-panel">
    <div style="overflow-x:auto;">
        <table class="fms-table">
            <thead>
                <tr>
                    <th>Budget ID</th>
                    <th>Plan</th>
                    <th>Academic Year</th>
                    <th>Department</th>
                    <th style="text-align:right;">Proposed</th>
                    <th style="text-align:right;">Approved</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($plans as $p)
                <tr>
                    <td><strong>#{{ $p->id }}</strong></td>
                    <td><a href="{{ route('admin.budgets.show', $p) }}"><strong>{{ $p->budget_name }}</strong></a><br><span style="color:#64748b;font-size:.8rem;">{{ $p->budget_category }}</span></td>
                    <td>{{ $p->academic_year }}</td>
                    <td>{{ $p->department ?? '—' }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($p->proposed_amount_value ?? 0), 2) }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($p->approved_amount_value ?? 0), 2) }}</td>
                    <td><span class="status {{ ($p->status ?? '') === 'active' ? 'st-green' : (($p->status ?? '') === 'closed' ? 'st-gray' : 'st-amber') }}">{{ ucfirst($p->status ?? '') }}</span></td>
                    <td>
                        <div class="fms-actions" style="white-space:nowrap;display:flex;gap:4px;flex-wrap:wrap;">
                            <a class="btn btn-sm btn-secondary" href="{{ route('admin.budgets.show', $p) }}">View</a>
                            @if(in_array($p->status, ['for_approval', 'submitted', 'under_review'], true))
                                <form method="POST" action="{{ route('admin.budgets.approve-request', $p) }}" style="display:inline;">
                                    @csrf
                                    @method('POST')
                                    <button class="btn btn-sm btn-primary" type="submit">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.budgets.reject-request', $p) }}" style="display:inline;">
                                    @csrf
                                    @method('POST')
                                    <button class="btn btn-sm btn-danger" type="submit">Reject</button>
                                </form>
                                <form method="POST" action="{{ route('admin.budgets.return-request', $p) }}" style="display:inline;">
                                    @csrf
                                    @method('POST')
                                    <button class="btn btn-sm btn-secondary" type="submit">Return</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="color:#64748b;">No financial records available.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrapper">{{ $plans->links() }}</div>
</div>
@endsection
