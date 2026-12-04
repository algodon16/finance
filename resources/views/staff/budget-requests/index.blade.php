@extends('layouts.staff')

@section('title', 'My Budget Requests')

@section('content')
<div class="page-header no-print">
    <div><h2>My Requests</h2><p style="color:#64748b;margin:4px 0 0;">Requests you created.</p></div>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Title</th>
                    <th>Department</th>
                    <th>Category</th>
                    <th style="text-align:right;">Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($plans as $p)
                    <tr>
                        <td><strong>{{ $p->request_id }}</strong></td>
                        <td>{{ $p->budget_name }}</td>
                        <td>{{ $p->department }}</td>
                        <td>{{ $p->budget_category }}</td>
                        <td style="text-align:right;">₱{{ number_format($p->requested_amount_value, 2) }}</td>
                        <td>{{ \App\Services\WorkflowService::label($p->status) }}</td>
                        <td>
                            <a href="{{ route('staff.budget-requests.show', $p) }}" class="view-all-link">View</a>
                            @if(in_array($p->status, ['draft','for_revision','revision','rejected','cancelled'], true))
                                · <a href="{{ route('staff.budget-requests.edit', $p) }}" class="view-all-link">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center muted-text">No requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrapper">{{ $plans->links() }}</div>
</div>
@endsection

