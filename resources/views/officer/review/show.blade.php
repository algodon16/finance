@extends('layouts.officer')

@section('title', 'Review Request')

@section('content')
<div class="fms-panel" style="margin-bottom:16px;">
    <h2 style="margin:0;">Review {{ $budget->request_id }}</h2>
</div>
<div class="fms-panel">
    <table class="fms-table">
        <tbody>
            <tr><th>Request Number</th><td>{{ $budget->request_id }}</td></tr>
            <tr><th>Title</th><td>{{ $budget->budget_name }}</td></tr>
            <tr><th>Department</th><td>{{ $budget->department }}</td></tr>
            <tr><th>Category</th><td>{{ $budget->budget_category }}</td></tr>
            <tr><th>Amount</th><td>₱{{ number_format($budget->requested_amount_value, 2) }}</td></tr>
            <tr><th>Required Date</th><td>{{ optional($budget->start_date)->format('M d, Y') }}</td></tr>
            <tr><th>Purpose</th><td>{{ $budget->description }}</td></tr>
            <tr><th>Justification</th><td>{{ $budget->justification }}</td></tr>
            <tr><th>Status</th><td>{{ \App\Services\WorkflowService::label($budget->status) }}</td></tr>
            <tr><th>Supporting Document</th><td>@if($budget->supporting_document)<a href="{{ asset('storage/'.$budget->supporting_document) }}" target="_blank">View</a>@else — @endif</td></tr>
        </tbody>
    </table>

    @if(in_array($budget->status, ['submitted','under_review'], true))
    <div style="margin-top:16px;display:flex;gap:12px;flex-wrap:wrap;">
        <form method="POST" action="{{ route('officer.review.endorse', $budget) }}" style="flex:1;min-width:240px;">
            @csrf
            <div class="form-group"><label>Remarks (optional)</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
            <button type="submit" class="btn btn-primary">Endorse to Accountant</button>
        </form>
        <form method="POST" action="{{ route('officer.review.return', $budget) }}" style="flex:1;min-width:240px;">
            @csrf
            <div class="form-group"><label>Return Remarks (required)</label><textarea name="remarks" class="form-control" rows="2" required></textarea></div>
            <button type="submit" class="btn btn-secondary">Return for Revision</button>
        </form>
        <form method="POST" action="{{ route('officer.review.reject', $budget) }}" style="flex:1;min-width:240px;">
            @csrf
            <div class="form-group"><label>Rejection Reason (required)</label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
            <button type="submit" class="btn btn-secondary">Reject</button>
        </form>
    </div>
    @endif
</div>
@endsection
