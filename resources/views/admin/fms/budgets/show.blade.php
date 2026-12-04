@extends('layouts.admin')
@section('title', 'Budget Plan Details')
@section('content')
<div class="page-header">
    <div>
        <h2>Budget Plan Details</h2>
        <p style="color:#64748b;margin:4px 0 0;font-size:0.85rem;">Dashboard &gt; Budget Requests &gt; {{ $budget->request_id }}</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('admin.budgets.index') }}">Back to List</a>
</div>

<!-- REQUEST INFORMATION HEADER -->
<div class="fms-panel" style="margin-bottom:16px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div>
            <h2 style="margin:0;font-size:1.3rem;color:#0f2a5a;">{{ $budget->request_id }} – {{ $budget->budget_name }}</h2>
            <p style="margin:6px 0 0;">
                <span class="status {{ in_array($budget->status, ['approved','active']) ? 'st-green' : (in_array($budget->status, ['rejected']) ? 'st-red' : 'st-amber') }}">{{ \App\Services\WorkflowService::label($budget->status) }}</span>
            </p>
        </div>
        <div style="font-size:0.85rem;color:#64748b;line-height:1.8;">
            <div><strong>Prepared by:</strong> {{ $budget->creator->name ?? '—' }}</div>
            <div><strong>Submitted:</strong> {{ $budget->submitted_at?->format('F d, Y h:i A') ?? '—' }}</div>
            <div><strong>Endorsed by:</strong> {{ $budget->reviewer->name ?? $budget->approver->name ?? '—' }}</div>
            <div><strong>Endorsement Date:</strong> {{ $budget->reviewed_at?->format('F d, Y h:i A') ?? '—' }}</div>
        </div>
    </div>
</div>

<!-- TWO-COLUMN: REQUEST INFO + FINANCIAL SUMMARY -->
<div class="two-col-grid" style="margin-bottom:16px;">
    <!-- REQUEST INFORMATION CARD -->
    <div class="fms-panel">
        <h3>Request Information</h3>
        <table class="fms-table"><tbody>
            <tr><td style="width:180px;color:#64748b;">Request ID</td><td><strong>{{ $budget->request_id }}</strong></td></tr>
            <tr><td style="color:#64748b;">Request Title</td><td>{{ $budget->budget_name }}</td></tr>
            <tr><td style="color:#64748b;">Department</td><td>{{ $budget->department ?? '—' }}</td></tr>
            <tr><td style="color:#64748b;">Budget Category</td><td>{{ $budget->budget_category }}</td></tr>
            <tr><td style="color:#64748b;">Fund Source</td><td>{{ $budget->funding_source ?? '—' }}</td></tr>
            <tr><td style="color:#64748b;">Academic Year</td><td>{{ $budget->academic_year }}</td></tr>
            <tr><td style="color:#64748b;">Budget Period</td><td>{{ $budget->start_date?->format('M d, Y') ?? '—' }} to {{ $budget->end_date?->format('M d, Y') ?? '—' }}</td></tr>
            <tr><td style="color:#64748b;">Date Needed</td><td>{{ $budget->date_needed?->format('M d, Y') ?? '—' }}</td></tr>
            <tr><td style="color:#64748b;">Justification</td><td>{{ $budget->justification ?? '—' }}</td></tr>
            <tr><td style="color:#64748b;">Description</td><td>{{ $budget->description ?? '—' }}</td></tr>
            @if($budget->accountant_remarks)<tr><td style="color:#64748b;">Accountant Remarks</td><td>{{ $budget->accountant_remarks }}</td></tr>@endif
            @if($budget->allocation_recommendation)<tr><td style="color:#64748b;">Allocation Recommendation</td><td>{{ \App\Models\BudgetPlan::RECOMMENDATIONS[$budget->allocation_recommendation] ?? $budget->allocation_recommendation }}</td></tr>@endif
            @if($budget->documents_verified_flag)<tr><td style="color:#64748b;">Documents Verified</td><td>Yes</td></tr>@endif
            @if($budget->rejection_reason)<tr><td style="color:#64748b;">Rejection Reason</td><td>{{ $budget->rejection_reason }}</td></tr>@endif
            @if($budget->admin_remarks)<tr><td style="color:#64748b;">Admin Remarks</td><td>{{ $budget->admin_remarks }}</td></tr>@endif
        </tbody></table>
    </div>

    <!-- FINANCIAL SUMMARY CARD -->
    <div class="fms-panel">
        <h3>Financial Summary</h3>
        <div style="display:flex;flex-direction:column;gap:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7;">
                <span style="color:#64748b;font-size:0.85rem;">Requested Amount</span>
                <span style="font-weight:600;color:#0f2a5a;">P{{ number_format($budget->requested_amount_value, 2) }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7;">
                <span style="color:#64748b;font-size:0.85rem;">Proposed Amount</span>
                <span style="font-weight:600;color:#0f2a5a;">P{{ number_format($budget->proposed_amount_value, 2) }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7;">
                <span style="color:#64748b;font-size:0.85rem;">Final Approved Amount</span>
                <span style="font-weight:700;color:{{ $budget->approved_amount ? '#047857' : '#94a3b8' }};font-size:1.05rem;">{{ $budget->approved_amount ? 'P'.number_format((float) $budget->approved_amount, 2) : 'P0.00' }}</span>
            </div>
            @php $showFund = $budget->linkedFund(); @endphp
            @if($showFund)
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7;">
                <span style="color:#64748b;font-size:0.85rem;">Available Fund Balance ({{ $showFund->fund_name }})</span>
                <span style="font-weight:600;color:#0f2a5a;">P{{ number_format((float) $showFund->available_amount, 2) }}</span>
            </div>
            @endif
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7;">
                <span style="color:#64748b;font-size:0.85rem;">Current Allocated Amount</span>
                <span style="font-weight:600;color:#0f2a5a;">P{{ number_format($budget->allocated_amount, 2) }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7;">
                <span style="color:#64748b;font-size:0.85rem;">Utilized Amount</span>
                <span style="font-weight:600;color:#0f2a5a;">P{{ number_format($budget->utilized_amount, 2) }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;">
                <span style="color:#64748b;font-size:0.85rem;">Remaining Budget</span>
                <span style="font-weight:600;color:#0f2a5a;">P{{ number_format($budget->remaining_amount, 2) }}</span>
            </div>
        </div>
        <div style="margin-top:12px;padding:10px 14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;font-size:0.82rem;color:#1e40af;">
            The Admin can approve the proposed amount in full. If adjustments are needed, use Return for Revision to send the request back for changes.
        </div>
    </div>
</div>

<!-- BUDGET BREAKDOWN TABLE -->
<div class="fms-panel" style="margin-bottom:16px;">
    <h3>Budget Breakdown</h3>
    <div class="table-responsive"><table class="fms-table">
        <thead><tr><th>#</th><th>Category</th><th>Item Name</th><th>Description</th><th>Unit of Measurement</th><th style="text-align:center;">Quantity</th><th style="text-align:right;">Unit Price</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody>
        @forelse($budget->items as $i => $it)
            <tr>
                <td style="text-align:center;">{{ $i + 1 }}</td>
                <td>{{ $it->category ?? '—' }}</td>
                <td>{{ $it->item_name }}</td>
                <td>{{ $it->item_description ?? '—' }}</td>
                <td>{{ $it->unit_of_measurement ?? '—' }}</td>
                <td style="text-align:center;">{{ $it->quantity }}</td>
                <td style="text-align:right;">P{{ number_format($it->unit_cost, 2) }}</td>
                <td style="text-align:right;">P{{ number_format($it->line_total, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" style="color:#64748b;">No budget breakdown items.</td></tr>
        @endforelse
        <tr><td colspan="7" style="font-weight:700;text-align:right;">Total Proposed Budget</td><td style="text-align:right;font-weight:700;">P{{ number_format($budget->items->sum('line_total'), 2) }}</td></tr>
        </tbody>
    </table></div>
</div>

<div class="fms-panel" style="margin-bottom:16px;">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:16px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="#0f2a5a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
        <h3 style="margin:0;">Approval Timeline &amp; History</h3>
    </div>
    @if(!empty($history) && $history->count())
        <div class="acct-timeline">
            @foreach($history as $i => $h)
                @php
                    $action = strtolower($h->action ?? '');
                    $markerColor = match(true) {
                        str_contains($action, 'create') => '#059669',
                        str_contains($action, 'submit') => '#2563eb',
                        str_contains($action, 'review') => '#4f46e5',
                        str_contains($action, 'endorse') => '#7c3aed',
                        str_contains($action, 'approve') => '#059669',
                        str_contains($action, 'reject') => '#dc2626',
                        str_contains($action, 'revise') || str_contains($action, 'return') => '#d97706',
                        str_contains($action, 'allocat') => '#0891b2',
                        default => '#64748b',
                    };
                    $title = match(true) {
                        str_contains($action, 'create') => 'Created by ' . ($h->user->name ?? 'System'),
                        str_contains($action, 'submit') => 'Submitted by ' . ($h->user->name ?? 'System'),
                        str_contains($action, 'review') => 'Forwarded to Admin by ' . ($h->user->name ?? 'System'),
                        str_contains($action, 'endorse') => 'Endorsed by ' . ($h->user->name ?? 'System'),
                        str_contains($action, 'approve') => 'Approved by ' . ($h->user->name ?? 'System'),
                        str_contains($action, 'reject') => 'Rejected by ' . ($h->user->name ?? 'System'),
                        str_contains($action, 'revise') || str_contains($action, 'return') => 'Returned for Revision by ' . ($h->user->name ?? 'System'),
                        str_contains($action, 'allocat') => 'Budget Allocated',
                        default => ucfirst($h->action) . ' by ' . ($h->user->name ?? 'System'),
                    };
                    $role = ucfirst(str_replace('_', ' ', $h->user->role ?? '—'));
                    $isLast = $i === $history->count() - 1;
                @endphp
                <div class="acct-timeline-item">
                    <div class="acct-timeline-marker-col">
                        <span class="acct-timeline-dot" style="background:{{ $markerColor }};"></span>
                        @if(!$isLast)<span class="acct-timeline-line"></span>@endif
                    </div>
                    <div class="acct-timeline-content">
                        <div class="acct-timeline-header">
                            <span class="acct-timeline-title">{{ $title }} <span class="acct-timeline-role">({{ $role }})</span></span>
                            <span class="acct-timeline-date">{{ $h->created_at?->format('M d, Y h:i A') ?? '—' }}</span>
                        </div>
                        <p class="acct-timeline-desc">{{ $h->description ?? '—' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p style="color:#64748b;">No history recorded yet.</p>
    @endif
</div>

<style>
    .acct-timeline { position: relative; padding-left: 0; }
    .acct-timeline-item { display: flex; gap: 14px; position: relative; padding-bottom: 18px; }
    .acct-timeline-item:last-child { padding-bottom: 0; }
    .acct-timeline-marker-col { display: flex; flex-direction: column; align-items: center; flex-shrink: 0; width: 14px; }
    .acct-timeline-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; z-index: 1; }
    .acct-timeline-line { width: 2px; flex: 1; background: #e2e8f0; margin-top: 2px; }
    .acct-timeline-content { flex: 1; min-width: 0; }
    .acct-timeline-header { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap; }
    .acct-timeline-title { font-weight: 600; font-size: 0.9rem; color: #0f2a5a; }
    .acct-timeline-role { font-weight: 400; color: #64748b; font-size: 0.82rem; }
    .acct-timeline-date { font-size: 0.78rem; color: #64748b; white-space: nowrap; text-align: right; }
    .acct-timeline-desc { margin: 4px 0 0; font-size: 0.82rem; color: #475569; line-height: 1.5; }
    @media (max-width: 640px) {
        .acct-timeline-header { flex-direction: column; gap: 2px; }
        .acct-timeline-date { text-align: left; white-space: normal; }
    }
</style>

<!-- FINAL DECISION SECTION -->
@if(in_array($budget->status, ['for_approval','submitted','under_review']))
<div class="fms-panel">
    <h3>Final Decision</h3>
    <p style="color:#64748b;font-size:.85rem;margin-bottom:12px;">Review the proposed amount and choose an action.</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <button type="button" class="btn btn-success" data-open-approve>Approve</button>
        <button type="button" class="btn btn-secondary" data-open-return>Return for Revision</button>
        <button type="button" class="btn btn-danger" data-open-reject>Reject</button>
    </div>
</div>
@endif

<!-- APPROVE MODAL -->
<div class="modal-overlay" id="approveModal">
    <div class="modal">
        <div class="modal-header">
            <h3 style="display:flex;align-items:center;gap:8px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#dcfce7;color:#047857;font-size:1rem;">&#10003;</span> Confirm Budget Approval</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin-bottom:12px;color:#475569;font-size:0.88rem;">You are about to approve this budget request. Please review the details below before confirming.</p>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:12px;">
                <table style="width:100%;font-size:0.85rem;">
                    <tr><td style="color:#64748b;padding:4px 0;">Request Reference</td><td style="text-align:right;font-weight:600;">{{ $budget->request_id }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Department</td><td style="text-align:right;font-weight:600;">{{ $budget->department ?? '—' }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Proposed Amount</td><td style="text-align:right;font-weight:600;">P{{ number_format($budget->proposed_amount_value, 2) }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Funding Source</td><td style="text-align:right;font-weight:600;">{{ $budget->funding_source ?? '—' }}</td></tr>
                    @php $showFund = $budget->linkedFund(); @endphp
                    @if($showFund)<tr><td style="color:#64748b;padding:4px 0;">Available Fund Balance</td><td style="text-align:right;font-weight:600;">P{{ number_format((float) $showFund->available_amount, 2) }}</td></tr>@endif
                </table>
            </div>
            <p style="font-weight:600;color:#047857;font-size:0.88rem;">By confirming, you will approve the full proposed amount of P{{ number_format($budget->proposed_amount_value, 2) }} and proceed with the budget allocation.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary modal-close">Cancel</button>
            <form method="POST" action="{{ route('admin.budgets.approve-request', $budget) }}" style="display:inline;">
                @csrf
                <input type="hidden" name="approved_amount" value="{{ $budget->proposed_amount_value }}">
                <input type="hidden" name="admin_remarks" value="">
                <button type="submit" class="btn btn-success">Confirm Approval</button>
            </form>
        </div>
    </div>
</div>

<!-- RETURN FOR REVISION MODAL -->
<div class="modal-overlay" id="returnModal">
    <div class="modal">
        <div class="modal-header">
            <h3 style="display:flex;align-items:center;gap:8px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#fef3c7;color:#d97706;font-size:1rem;">&#8635;</span> Return for Revision</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin-bottom:12px;color:#475569;font-size:0.88rem;">Send this budget request back for adjustments, corrections, or additional justification.</p>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:12px;">
                <table style="width:100%;font-size:0.85rem;">
                    <tr><td style="color:#64748b;padding:4px 0;">Request Reference</td><td style="text-align:right;font-weight:600;">{{ $budget->request_id }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Request Title</td><td style="text-align:right;font-weight:600;">{{ $budget->budget_name }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Department</td><td style="text-align:right;font-weight:600;">{{ $budget->department ?? '—' }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Proposed Amount</td><td style="text-align:right;font-weight:600;">P{{ number_format($budget->proposed_amount_value, 2) }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Funding Source</td><td style="text-align:right;font-weight:600;">{{ $budget->funding_source ?? '—' }}</td></tr>
                </table>
            </div>
            <form method="POST" action="{{ route('admin.budgets.return-request', $budget) }}" id="returnForm">
                @csrf
                <div style="margin-bottom:8px;">
                    <label style="font-size:0.8rem;font-weight:600;">Revision Remarks <span style="color:#dc2626;">*</span></label>
                    <textarea name="admin_remarks" class="form-control" rows="3" maxlength="500" placeholder="Enter the changes or corrections required (e.g., adjust amount, items, or additional justification)..." required id="returnRemarks" style="resize:none;"></textarea>
                    <div style="text-align:right;font-size:0.75rem;color:#94a3b8;margin-top:4px;"><span id="returnCounter">0</span> / 500</div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary modal-close">Cancel</button>
            <button type="submit" form="returnForm" class="btn btn-secondary" style="background:#d97706;color:#fff;border-color:#d97706;">Return for Revision</button>
        </div>
    </div>
</div>

<!-- REJECT MODAL -->
<div class="modal-overlay" id="rejectModal">
    <div class="modal">
        <div class="modal-header">
            <h3 style="display:flex;align-items:center;gap:8px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:#fee2e2;color:#dc2626;font-size:1rem;">&#10007;</span> Reject Budget Request</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin-bottom:12px;color:#475569;font-size:0.88rem;">Decline this budget request. Please provide a valid reason for rejection.</p>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:12px;">
                <table style="width:100%;font-size:0.85rem;">
                    <tr><td style="color:#64748b;padding:4px 0;">Request Reference</td><td style="text-align:right;font-weight:600;">{{ $budget->request_id }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Request Title</td><td style="text-align:right;font-weight:600;">{{ $budget->budget_name }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Department</td><td style="text-align:right;font-weight:600;">{{ $budget->department ?? '—' }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Proposed Amount</td><td style="text-align:right;font-weight:600;">P{{ number_format($budget->proposed_amount_value, 2) }}</td></tr>
                    <tr><td style="color:#64748b;padding:4px 0;">Funding Source</td><td style="text-align:right;font-weight:600;">{{ $budget->funding_source ?? '—' }}</td></tr>
                </table>
            </div>
            <form method="POST" action="{{ route('admin.budgets.reject-request', $budget) }}" id="rejectForm">
                @csrf
                <div style="margin-bottom:8px;">
                    <label style="font-size:0.8rem;font-weight:600;">Rejection Reason <span style="color:#dc2626;">*</span></label>
                    <textarea name="rejection_reason" class="form-control" rows="3" maxlength="500" placeholder="Enter the reason for rejecting this request..." required id="rejectReason" style="resize:none;"></textarea>
                    <div style="text-align:right;font-size:0.75rem;color:#94a3b8;margin-top:4px;"><span id="rejectCounter">0</span> / 500</div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary modal-close">Cancel</button>
            <button type="submit" form="rejectForm" class="btn btn-danger">Confirm Rejection</button>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        function openModal(id) {
            var m = document.getElementById(id);
            if (m) { m.classList.add('active'); document.body.style.overflow = 'hidden'; }
        }
        function closeModal(m) {
            if (m) { m.classList.remove('active'); document.body.style.overflow = ''; }
        }
        document.querySelectorAll('[data-open-approve]').forEach(function (btn) {
            btn.addEventListener('click', function () { openModal('approveModal'); });
        });
        document.querySelectorAll('[data-open-return]').forEach(function (btn) {
            btn.addEventListener('click', function () { openModal('returnModal'); });
        });
        document.querySelectorAll('[data-open-reject]').forEach(function (btn) {
            btn.addEventListener('click', function () { openModal('rejectModal'); });
        });
        document.querySelectorAll('.modal-overlay .modal-close').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var m = btn.closest('.modal-overlay');
                closeModal(m);
            });
        });
        // Character counters
        var returnTa = document.getElementById('returnRemarks');
        var returnCnt = document.getElementById('returnCounter');
        if (returnTa && returnCnt) {
            returnTa.addEventListener('input', function () { returnCnt.textContent = returnTa.value.length; });
        }
        var rejectTa = document.getElementById('rejectReason');
        var rejectCnt = document.getElementById('rejectCounter');
        if (rejectTa && rejectCnt) {
            rejectTa.addEventListener('input', function () { rejectCnt.textContent = rejectTa.value.length; });
        }
    });
</script>
@endsection
