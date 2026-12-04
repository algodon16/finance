@extends('layouts.officer')

@section('title', 'Returned / Rejected Requests')

@section('content')
<div class="fms-panel" style="margin-bottom:16px;">
    <h2 style="margin:0;">Returned / Rejected Requests</h2>
</div>
<div class="fms-panel">
    <table class="fms-table">
        <thead><tr><th>Request Number</th><th>Department</th><th>Status</th><th>Reviewed At</th></tr></thead>
        <tbody>
            @forelse($plans as $p)
                <tr>
                    <td>{{ $p->request_id }}</td>
                    <td>{{ $p->department }}</td>
                    <td><span class="status">{{ \App\Services\WorkflowService::label($p->status) }}</span></td>
                    <td>{{ optional($p->reviewed_at)->format('M d, Y h:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center muted-text">No returned/rejected requests.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px;">{{ $plans->links() }}</div>
</div>
@endsection
