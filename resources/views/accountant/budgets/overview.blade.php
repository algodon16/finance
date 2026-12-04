@extends('layouts.app')
@section('title', 'Budget Planning and Allocation Overview')
@section('content')
<div class="page-header"><div><h2>Budget Planning and Allocation Overview</h2><p class="page-subtitle">All budget plans with proposed totals and approval status. Item breakdown is now under Procurement and Financial Requests.</p></div></div>

<div class="summary-cards">
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Total Requested</h3><p class="card-amount">₱{{ number_format((float) ($summary['requested'] ?? 0), 2) }}</p><p class="summary-desc">All plans</p></div></div>
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Total Proposed</h3><p class="card-amount">₱{{ number_format((float) ($summary['proposed'] ?? 0), 2) }}</p><p class="summary-desc">All plans</p></div></div>
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Approved</h3><p class="card-amount">₱{{ number_format((float) ($summary['approved'] ?? 0), 2) }}</p><p class="summary-desc">Allocated to departments</p></div></div>
    <div class="dashboard-card acct-card"><div class="card-content"><h3>Allocated</h3><p class="card-amount">₱{{ number_format((float) ($summary['allocated'] ?? 0), 2) }}</p><p class="summary-desc">Available funds</p></div></div>
</div>

<div class="dashboard-card">
    <div class="card-head-row"><h3>Department Budgets</h3></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Department</th><th>Request Ref</th><th>Budget</th><th style="text-align:right;">Requested</th><th style="text-align:right;">Proposed</th><th style="text-align:right;">Approved</th><th style="text-align:right;">Allocated</th><th style="text-align:right;">Utilized</th><th style="text-align:right;">Remaining</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    @forelse($deptRows as $d)
        <tr>
            <td>{{ $d['department'] ?? '—' }}</td>
            <td>{{ $d['plan']->request_id ?? ('#'.$d['plan']->id) }}</td>
            <td>{{ $d['plan']->budget_name ?? '—' }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($d['requested'] ?? 0), 2) }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($d['proposed'] ?? 0), 2) }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($d['approved'] ?? 0), 2) }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($d['allocated'] ?? 0), 2) }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($d['utilized'] ?? 0), 2) }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($d['remaining'] ?? 0), 2) }}</td>
            <td>@include('accountant.partials.status-badge', ['status' => $d['status'] ?? 'draft'])</td>
            <td style="white-space:nowrap;">
                <a class="btn btn-sm btn-secondary" href="{{ route('accountant.budgets.show', $d['plan']) }}">View</a>
                @if(in_array($d['status'] ?? '', ['submitted', 'under_review'], true))
                    <form method="POST" action="{{ route('accountant.budgets.review', $d['plan']) }}" style="display:inline;">
                        @csrf
                        <input type="hidden" name="proposed_amount" value="{{ $d['requested'] ?? 0 }}">
                        <input type="hidden" name="allocation_recommendation" value="full">
                        <input type="hidden" name="accountant_remarks" value="Endorsed for admin approval.">
                        <button class="btn btn-sm btn-primary" type="submit">Forward to Admin</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="11" class="summary-desc">No financial records available.</td></tr>
    @endforelse</tbody></table></div>
</div>
@endsection
