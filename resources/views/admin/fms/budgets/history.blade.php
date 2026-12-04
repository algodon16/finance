@extends('layouts.admin')
@section('title', 'Budget History')
@section('content')
<div class="page-header">
    <div><h2>Budget History</h2><p style="color:#64748b;margin:4px 0 0;">Complete per-request tracking record.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-secondary" href="{{ route('admin.budgets.index') }}">Budget Plans</a>
        <a class="btn btn-secondary" href="{{ route('admin.budgets.overview') }}">Budget Overview</a>
    </div>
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
                    <th style="text-align:right;">Requested</th>
                    <th style="text-align:right;">Approved</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
            @forelse($plans as $p)
                <tr>
                    <td><strong>#{{ $p->id }}</strong></td>
                    <td><a href="{{ route('admin.budgets.show', $p) }}"><strong>{{ $p->budget_name }}</strong></a><br><span style="color:#64748b;font-size:.8rem;">{{ $p->budget_category }}</span></td>
                    <td>{{ $p->academic_year }}</td>
                    <td>{{ $p->department ?? '—' }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($p->requested_amount_value ?? 0), 2) }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($p->approved_amount_value ?? 0), 2) }}</td>
                    <td><span class="status {{ ($p->status ?? '') === 'active' ? 'st-green' : (($p->status ?? '') === 'closed' ? 'st-gray' : 'st-amber') }}">{{ ucfirst($p->status ?? '') }}</span></td>
                    <td>{{ $p->created_at }}</td>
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
