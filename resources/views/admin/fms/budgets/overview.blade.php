@extends('layouts.admin')
@section('title', 'Budget Planning and Allocation Overview')
@section('content')
<div class="page-header no-print">
    <div><h2>Budget Planning and Allocation Overview</h2><p style="color:#64748b;margin:4px 0 0;">All budget plans with proposed totals and approval status.</p></div>
</div>

<div class="fms-stat-grid">
    <div class="fms-stat"><h4>Total Requested</h4><p class="val">P{{ number_format((float) ($summary['requested'] ?? 0), 2) }}</p></div>
    <div class="fms-stat"><h4>Total Proposed</h4><p class="val">P{{ number_format((float) ($summary['proposed'] ?? 0), 2) }}</p></div>
    <div class="fms-stat"><h4>Approved</h4><p class="val">P{{ number_format((float) ($summary['approved'] ?? 0), 2) }}</p></div>
    <div class="fms-stat"><h4>Allocated</h4><p class="val">P{{ number_format((float) ($summary['allocated'] ?? 0), 2) }}</p></div>
    <div class="fms-stat"><h4>Utilized</h4><p class="val">P{{ number_format((float) ($summary['utilized'] ?? 0), 2) }}</p></div>
    <div class="fms-stat"><h4>Remaining</h4><p class="val">P{{ number_format((float) ($summary['remaining'] ?? 0), 2) }}</p></div>
</div>

<div class="fms-panel">
    <h3>Department Budgets</h3>
    <div style="overflow-x:auto;">
        <table class="fms-table">
            <thead>
                <tr>
                    <th>Department</th>
                    <th>Request Ref</th>
                    <th>Budget</th>
                    <th style="text-align:right;">Requested</th>
                    <th style="text-align:right;">Proposed</th>
                    <th style="text-align:right;">Approved</th>
                    <th style="text-align:right;">Allocated</th>
                    <th style="text-align:right;">Utilized</th>
                    <th style="text-align:right;">Remaining</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($paginatedDeptRows as $d)
                @php $p = $d['plan']; @endphp
                <tr>
                    <td>{{ $d['department'] ?? '—' }}</td>
                    <td>{{ $p->request_id ?? ('#'.$p->id) }}</td>
                    <td>{{ $p->budget_name ?? '—' }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($d['requested'] ?? 0), 2) }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($d['proposed'] ?? 0), 2) }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($d['approved'] ?? 0), 2) }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($d['allocated'] ?? 0), 2) }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($d['utilized'] ?? 0), 2) }}</td>
                    <td style="text-align:right;">P{{ number_format((float) ($d['remaining'] ?? 0), 2) }}</td>
                    <td><span class="status {{ ($d['status'] ?? '') === 'Approved' ? 'st-green' : (($d['status'] ?? '') === 'Ongoing' ? 'st-green' : 'st-amber') }}">{{ ucfirst($d['status'] ?? '') }}</span></td>
                    <td style="white-space:nowrap;">
                        <a class="btn btn-sm btn-secondary" href="{{ route('admin.budgets.show', $p) }}">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" style="color:#64748b;">No financial records available.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrapper">{{ $paginatedDepts->links() }}</div>
</div>

<div class="fms-panel">
    <h3>Funding Sources</h3>
    <div class="fund-cards" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-top:12px;">
        @forelse($fundMap as $f)
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:16px 18px;box-shadow:0 1px 3px rgba(15,42,90,0.05);display:flex;flex-direction:column;gap:8px;">
                <div style="font-size:0.85rem;color:#64748b;">{{ $f->fund_name }}</div>
                <div style="font-size:1.25rem;font-weight:700;color:#0f2a5a;">P{{ number_format((float) ($f->available_amount ?? $f->current_balance ?? 0), 2) }}</div>
                <div class="fms-bar"><span style="width:{{ $f->utilization_rate ?? 0 }}%"></span></div>
                <div style="font-size:0.75rem;color:#64748b;">Utilization: {{ number_format((float) ($f->utilization_rate ?? 0), 2) }}%</div>
            </div>
        @empty
            <p style="color:#64748b;">No financial records available.</p>
        @endforelse
    </div>
</div>
@endsection
