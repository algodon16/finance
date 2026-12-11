@extends('layouts.staff')

@section('title', 'Budget Request Details')

@section('content')
<div class="page-header no-print">
    <div><h2>Budget Request Details</h2><p style="color:#64748b;margin:4px 0 0;">{{ $budget->request_id }}</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-secondary" href="{{ route('staff.budget-requests.index') }}">Back</a>
        @if(in_array($budget->status, ['draft','for_revision','revision','rejected','cancelled'], true))
            <a class="btn btn-primary" href="{{ route('staff.budget-requests.edit', $budget) }}">Edit</a>
        @endif
    </div>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <table class="table">
        <tbody>
            <tr><th>Request ID</th><td>{{ $budget->request_id }}</td></tr>
            <tr><th>Title</th><td>{{ $budget->budget_name }}</td></tr>
            <tr><th>Department</th><td>{{ $budget->department }}</td></tr>
            <tr><th>Category</th><td>{{ $budget->budget_category }}</td></tr>
            <tr><th>Fund Source</th><td>{{ $budget->funding_source ?? '—' }}</td></tr>
            <tr><th>Requested Amount</th><td>₱{{ number_format($budget->requested_amount_value, 2) }}</td></tr>
            <tr><th>Academic Year / Budget Period</th><td>{{ $budget->academic_year ?? '—' }}</td></tr>
            <tr><th>Date Needed</th><td>{{ optional($budget->date_needed ?? $budget->start_date)->format('M d, Y') }}</td></tr>
            <tr><th>Purpose</th><td>{{ $budget->description ?? '—' }}</td></tr>
            <tr><th>Justification</th><td>{{ $budget->justification ?? '—' }}</td></tr>
            <tr><th>Status</th><td>{{ \App\Services\WorkflowService::label($budget->status) }}</td></tr>
            <tr><th>Submitted At</th><td>{{ optional($budget->submitted_at)->format('M d, Y h:i A') ?? '—' }}</td></tr>
            <tr><th>Review Remarks</th><td>{{ $budget->accountant_remarks ?? $budget->admin_remarks ?? $budget->rejection_reason ?? '—' }}</td></tr>
            <tr><th>Supporting Documents</th>
                <td>
                    @php $docs = is_array($budget->supporting_documents) ? $budget->supporting_documents : ($budget->supporting_document ? [$budget->supporting_document] : []); @endphp
                    @forelse($docs as $doc)
                        <div><a href="{{ asset('storage/'.$doc) }}" target="_blank">View document {{ $loop->iteration }}</a></div>
                    @empty
                        —
                    @endforelse
                </td>
            </tr>
        </tbody>
    </table>
</div>
@endsection
