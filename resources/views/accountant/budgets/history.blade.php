@extends('layouts.app')
@section('title', 'Budget History')
@section('content')
<div class="page-header"><div><h2>Budget History</h2><p class="page-subtitle">Complete per-request tracking record.</p></div><a href="{{ route('accountant.budgets.overview') }}" class="btn btn-secondary">Back to Overview</a></div>

<div class="dashboard-card">
    <div class="card-head-row"><h3>Budget History</h3></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Budget ID</th><th>Plan</th><th>Academic Year</th><th>Department</th><th style="text-align:right;">Requested</th><th style="text-align:right;">Approved</th><th>Status</th><th>Created</th></tr></thead><tbody>
    @forelse($plans as $p)
        <tr>
            <td><strong>#{{ $p->id }}</strong></td>
            <td><strong>{{ $p->budget_name }}</strong><br><span class="summary-desc">{{ $p->budget_category }}</span></td>
            <td>{{ $p->academic_year }}</td>
            <td>{{ $p->department ?? '—' }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($p->requested_amount_value ?? 0), 2) }}</td>
            <td style="text-align:right;">₱{{ number_format((float) ($p->approved_amount_value ?? 0), 2) }}</td>
            <td>@include('accountant.partials.status-badge', ['status' => $p->status])</td>
            <td>{{ $p->created_at }}</td>
        </tr>
    @empty
        <tr><td colspan="8" class="summary-desc">No financial records available.</td></tr>
    @endforelse</tbody></table></div>
    {{ $plans->links() }}
</div>
@endsection
