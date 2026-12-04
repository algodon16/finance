@extends('layouts.officer')

@section('title', 'Budget Request Review')

@section('content')
<div class="fms-panel" style="margin-bottom:16px;">
    <h2 style="margin:0;">Budget Request Review</h2>
    <p style="color:#64748b;margin:4px 0 0;">Pending requests for your department.</p>
</div>
<div class="fms-panel">
    <table class="fms-table">
        <thead><tr><th>Request Number</th><th>Department</th><th>Amount</th><th>Date Submitted</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
            @forelse($plans as $p)
                <tr>
                    <td>{{ $p->request_id }}</td>
                    <td>{{ $p->department }}</td>
                    <td>₱{{ number_format($p->requested_amount_value, 2) }}</td>
                    <td>{{ $p->submitted_at ? $p->submitted_at->format('M d, Y') : $p->created_at->format('M d, Y') }}</td>
                    <td><span class="status st-amber">{{ \App\Services\WorkflowService::label($p->status) }}</span></td>
                    <td><a href="{{ route('officer.review.show', $p) }}" class="view-all-link">Review</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center muted-text">No pending requests.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px;">{{ $plans->links() }}</div>
</div>
@endsection
