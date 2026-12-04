@extends('layouts.staff')

@section('title', 'Staff Dashboard')

@section('content')
<div class="fms-panel" style="margin-bottom:16px;">
    <h2 style="margin:0 0 4px;">Dashboard</h2>
    <p style="color:#64748b;margin:0;">Welcome back, {{ Auth::user()->name }}!</p>
    <div style="margin-top:8px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <strong>{{ $departmentName }}</strong>
        <span class="status st-gray">{{ $departmentClassification }}</span>
        <span style="color:#64748b;font-size:0.85rem;" id="staffDate">{{ now()->format('F d, Y') }}</span>
        <span style="color:#64748b;font-size:0.85rem;" id="staffClock">{{ now()->format('h:i:s A') }}</span>
    </div>
</div>

<div class="fms-stat-grid">
    <div class="fms-stat"><h4>Total Requests</h4><p class="val">{{ $total }}</p></div>
    <div class="fms-stat"><h4>Pending Review</h4><p class="val" style="color:#b45309;">{{ $pending }}</p></div>
    <div class="fms-stat"><h4>Approved</h4><p class="val" style="color:#047857;">{{ $approved }}</p></div>
    <div class="fms-stat"><h4>Returned for Revision</h4><p class="val" style="color:#1e40af;">{{ $returned }}</p></div>
    <div class="fms-stat"><h4>Rejected</h4><p class="val" style="color:#b91c1c;">{{ $rejected }}</p></div>
</div>

<div class="fms-panel">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
        <h3 style="margin:0;">Recent Budget Requests</h3>
        <a href="{{ route('staff.budget-requests.index') }}" class="view-all-link">View All Requests</a>
    </div>
    <table class="fms-table">
        <thead>
            <tr>
                <th>Request Number</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Date Submitted</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recent as $r)
                <tr>
                    <td><a href="{{ route('staff.budget-requests.show', $r) }}" class="view-all-link">{{ $r->request_id }}</a></td>
                    <td>{{ $r->budget_name }}</td>
                    <td>₱{{ number_format($r->requested_amount_value, 2) }}</td>
                    <td>{{ $r->submitted_at ? $r->submitted_at->format('M d, Y') : $r->created_at->format('M d, Y') }}</td>
                    <td><span class="status {{ in_array($r->status, ['approved','active']) ? 'st-green' : (in_array($r->status, ['rejected']) ? 'st-red' : (in_array($r->status, ['submitted','under_review']) ? 'st-amber' : 'st-gray')) }}">{{ \App\Services\WorkflowService::label($r->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center muted-text">No budget requests yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="fms-panel">
    <h3>Recent Updates</h3>
    @forelse($updates as $u)
        <div style="padding:8px 0;border-bottom:1px solid #eef2f7;">
            <div style="font-weight:600;font-size:0.85rem;">{{ ucfirst(str_replace('_', ' ', $u->action)) }}</div>
            <div style="font-size:0.8rem;color:#64748b;">{{ $u->description }}</div>
            <div style="font-size:0.75rem;color:#94a3b8;margin-top:2px;">{{ $u->created_at->format('M d, Y h:i A') }}</div>
        </div>
    @empty
        <p class="muted-text">No recent updates.</p>
    @endforelse
</div>

<script>
(function(){
    function tick(){
        var now = new Date();
        var dateEl = document.getElementById('staffDate');
        var clockEl = document.getElementById('staffClock');
        if(dateEl) dateEl.textContent = now.toLocaleDateString('en-US', {year:'numeric',month:'long',day:'numeric'});
        if(clockEl) clockEl.textContent = now.toLocaleTimeString('en-US', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
@endsection