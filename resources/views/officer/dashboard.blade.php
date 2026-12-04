@extends('layouts.officer')

@section('title', 'Officer Dashboard')

@section('content')
<div class="fms-panel" style="margin-bottom:16px;">
    <h2 style="margin:0 0 4px;">Officer Dashboard</h2>
    <p style="color:#64748b;margin:0;">{{ auth()->user()->name }} · {{ auth()->user()->role === 'academic_officer' ? 'Academic Officer' : 'Non-Academic Officer' }}</p>
    <div style="margin-top:8px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <strong>{{ $dept }}</strong>
        <span class="status st-gray">{{ $classification }}</span>
        <span style="color:#64748b;font-size:0.85rem;" id="offDate">{{ now()->format('F d, Y') }}</span>
        <span style="color:#64748b;font-size:0.85rem;" id="offClock">{{ now()->format('h:i:s A') }}</span>
    </div>
</div>

<div class="fms-stat-grid">
    <div class="fms-stat"><h4>Total Requests</h4><p class="val">{{ $total }}</p></div>
    <div class="fms-stat"><h4>Pending Review</h4><p class="val" style="color:#b45309;">{{ $pending }}</p></div>
    <div class="fms-stat"><h4>Endorsed Requests</h4><p class="val" style="color:#047857;">{{ $endorsed }}</p></div>
    <div class="fms-stat"><h4>Returned for Revision</h4><p class="val" style="color:#1e40af;">{{ $returned }}</p></div>
    <div class="fms-stat"><h4>Rejected Requests</h4><p class="val" style="color:#b91c1c;">{{ $rejected }}</p></div>
</div>

<div class="fms-panel">
    <h3>Pending Budget Requests</h3>
    <table class="fms-table">
        <thead><tr><th>Request Number</th><th>Department</th><th>Amount</th><th>Date Submitted</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
            @forelse($pendingRequests as $r)
                <tr>
                    <td>{{ $r->request_id }}</td>
                    <td>{{ $r->department }}</td>
                    <td>₱{{ number_format($r->requested_amount_value, 2) }}</td>
                    <td>{{ $r->submitted_at ? $r->submitted_at->format('M d, Y') : $r->created_at->format('M d, Y') }}</td>
                    <td><span class="status st-amber">{{ \App\Services\WorkflowService::label($r->status) }}</span></td>
                    <td><a href="{{ route('officer.review.show', $r) }}" class="view-all-link">Review</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center muted-text">No pending requests.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="fms-panel">
    <h3>Recent Reviewed Requests</h3>
    <table class="fms-table">
        <thead><tr><th>Request Number</th><th>Department</th><th>Status</th><th>Reviewed At</th></tr></thead>
        <tbody>
            @forelse($recentReviewed as $r)
                <tr>
                    <td>{{ $r->request_id }}</td>
                    <td>{{ $r->department }}</td>
                    <td><span class="status">{{ \App\Services\WorkflowService::label($r->status) }}</span></td>
                    <td>{{ optional($r->reviewed_at)->format('M d, Y h:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center muted-text">No reviewed requests.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="fms-panel">
    <h3>Recent Activity</h3>
    @forelse($activity as $a)
        <div style="padding:8px 0;border-bottom:1px solid #eef2f7;">
            <div style="font-weight:600;font-size:0.85rem;">{{ ucfirst(str_replace('_', ' ', $a->action)) }}</div>
            <div style="font-size:0.8rem;color:#64748b;">{{ $a->description }}</div>
            <div style="font-size:0.75rem;color:#94a3b8;margin-top:2px;">{{ $a->created_at->format('M d, Y h:i A') }}</div>
        </div>
    @empty
        <p class="muted-text">No recent activity.</p>
    @endforelse
</div>

<script>
(function(){
    function tick(){
        var now = new Date();
        var d = document.getElementById('offDate'); var c = document.getElementById('offClock');
        if(d) d.textContent = now.toLocaleDateString('en-US', {year:'numeric',month:'long',day:'numeric'});
        if(c) c.textContent = now.toLocaleTimeString('en-US', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
    }
    tick(); setInterval(tick, 1000);
})();
</script>
@endsection
