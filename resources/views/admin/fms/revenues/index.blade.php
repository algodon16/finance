@extends('layouts.admin')
@section('title', 'Revenue Management')
@section('content')
<style>
.rm-page { max-width: 100%; min-width: 0; }
.rm-page .page-sub { margin:4px 0 0; font-size:0.82rem; color:#64748b; max-width:760px; line-height:1.45; }
.rm-header { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:14px; flex-wrap:wrap; }
.rm-header-actions { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.rm-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:14px; }
.rm-stat { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px; min-width:0; }
.rm-stat-label { font-size:0.7rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.45px; margin-bottom:6px; }
.rm-stat-value { font-size:clamp(1.2rem, 1.6vw, 1.55rem); font-weight:700; color:#0f2a5a; line-height:1.2; margin-bottom:6px; word-break:break-word; }
.rm-stat-meta { font-size:0.74rem; color:#64748b; display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
.rm-up { color:#059669; font-weight:600; }
.rm-down { color:#dc2626; font-weight:600; }
.rm-mid { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr); gap:14px; margin-bottom:14px; align-items:stretch; }
.rm-panel { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; min-width:0; }
.rm-panel h3 { margin:0 0 12px; font-size:0.95rem; color:#0f2a5a; }
.rm-source-wrap { display:grid; grid-template-columns:minmax(160px, 200px) minmax(0,1fr); gap:16px; align-items:center; }
.rm-donut { position:relative; width:min(200px, 100%); aspect-ratio:1 / 1; height:auto; margin:0 auto; }
.rm-donut canvas { width:100% !important; height:100% !important; display:block; }
.rm-donut-center { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; pointer-events:none; text-align:center; padding:18px; }
.rm-donut-center .lbl { font-size:0.68rem; color:#64748b; text-transform:uppercase; letter-spacing:.4px; }
.rm-donut-center .val { font-size:clamp(0.95rem, 1.2vw, 1.05rem); font-weight:700; color:#0f2a5a; margin-top:4px; line-height:1.25; }
.rm-legend { display:flex; flex-direction:column; gap:12px; }
.rm-legend-item { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
.rm-legend-left { display:flex; align-items:flex-start; gap:10px; min-width:0; }
.rm-dot { width:10px; height:10px; border-radius:50%; margin-top:5px; flex-shrink:0; }
.rm-legend-name { font-size:0.86rem; font-weight:600; color:#0f2a5a; }
.rm-legend-sub { font-size:0.76rem; color:#64748b; margin-top:2px; }
.rm-legend-amt { font-size:0.86rem; font-weight:700; color:#0f2a5a; white-space:nowrap; }
.rm-summary-list { display:flex; flex-direction:column; }
.rm-summary-row { display:flex; justify-content:space-between; gap:16px; padding:12px 0; border-bottom:1px solid #eef2f7; font-size:0.86rem; }
.rm-summary-row:last-child { border-bottom:none; padding-bottom:0; }
.rm-summary-row:first-of-type { padding-top:0; }
.rm-summary-row .k { color:#64748b; }
.rm-summary-row .v { color:#0f2a5a; font-weight:700; text-align:right; }
.rm-tabs { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.rm-tab { display:inline-flex; align-items:center; gap:8px; padding:9px 14px; border:1px solid #dbe3ee; border-radius:8px; background:#fff; color:#475569; font-size:0.84rem; font-weight:600; text-decoration:none; }
.rm-tab:hover { background:#f8fafc; color:#0f2a5a; text-decoration:none; }
.rm-tab.active { background:#eff6ff; border-color:#bfdbfe; color:#1a56db; }
.rm-tab-count { background:#eef2f7; color:#475569; border-radius:999px; padding:1px 8px; font-size:0.72rem; line-height:1.5; }
.rm-tab.active .rm-tab-count { background:#dbeafe; color:#1a56db; }
.rm-filters { display:grid; grid-template-columns:repeat(6, minmax(0,1fr)) auto; gap:10px; align-items:end; margin-bottom:14px; }
.rm-filter { min-width:0; }
.rm-filter-search { grid-column:span 2; }
.rm-filter label { display:block; font-size:0.72rem; font-weight:600; color:#64748b; margin-bottom:5px; }
.rm-filter .form-control { width:100%; min-width:0; height:38px; }
.rm-filter-actions { display:flex; gap:8px; align-items:end; justify-content:flex-end; }
.rm-filter-actions .btn { height:38px; }
.rm-table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.rm-table { width:100%; border-collapse:collapse; font-size:0.82rem; min-width:920px; }
.rm-table th { background:#f8fafc; text-align:left; padding:10px 10px; font-size:0.68rem; text-transform:uppercase; letter-spacing:.45px; color:#475569; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
.rm-table td { padding:10px 10px; border-bottom:1px solid #eef2f7; vertical-align:middle; color:#334155; }
.rm-table tr:hover td { background:#fafcff; }
.rm-amt { text-align:right; font-weight:700; color:#0f2a5a; white-space:nowrap; }
.rm-pill { display:inline-block; padding:3px 10px; border-radius:999px; font-size:0.7rem; font-weight:700; white-space:nowrap; }
.rm-pill.source-student { background:#eff6ff; color:#1d4ed8; }
.rm-pill.source-alumni { background:#ecfdf5; color:#047857; }
.rm-pill.source-other { background:#fffbeb; color:#b45309; }
.rm-pill.st-received { background:#f1f5f9; color:#475569; }
.rm-pill.st-recorded { background:#ecfdf5; color:#047857; }
.rm-pill.st-rejected { background:#fef2f2; color:#b91c1c; }
.rm-pill.v-pending { background:#fff7ed; color:#c2410c; }
.rm-pill.v-verified { background:#ecfdf5; color:#047857; }
.rm-pill.v-failed { background:#fef2f2; color:#b91c1c; }
.rm-actions { display:flex; gap:6px; flex-wrap:wrap; }
.rm-actions .btn { min-width:64px; }
.rm-empty { padding:28px 16px; text-align:center; color:#64748b; }
.rm-modal-overlay { position:fixed; inset:0; background:rgba(15,23,42,.45); display:none; align-items:center; justify-content:center; padding:20px; z-index:4000; }
.rm-modal-overlay.show { display:flex; }
.rm-modal { background:#fff; border-radius:12px; border:1px solid #e2e8f0; width:100%; max-width:760px; max-height:calc(100vh - 40px); overflow:auto; box-shadow:0 20px 40px rgba(15,23,42,.18); }
.rm-modal.sm { max-width:520px; }
.rm-modal-header { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; padding:18px 20px; border-bottom:1px solid #eef2f7; }
.rm-modal-header h3 { margin:0; font-size:1.1rem; color:#0f2a5a; }
.rm-modal-header p { margin:4px 0 0; font-size:0.8rem; color:#64748b; }
.rm-modal-close { background:none; border:none; font-size:1.4rem; line-height:1; color:#64748b; cursor:pointer; padding:0; }
.rm-modal-body { padding:20px; }
.rm-modal-footer { padding:16px 20px; border-top:1px solid #eef2f7; display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap; }
.rm-detail-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px 18px; }
.rm-detail-item .lbl { font-size:0.72rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.35px; margin-bottom:4px; }
.rm-detail-item .val { font-size:0.88rem; color:#0f2a5a; word-break:break-word; }
.rm-detail-item.full { grid-column:1 / -1; }
.rm-history { margin-top:18px; border-top:1px solid #eef2f7; padding-top:16px; }
.rm-history h4 { margin:0 0 10px; font-size:0.92rem; color:#0f2a5a; }
.rm-history-item { padding:10px 0; border-bottom:1px solid #f1f5f9; font-size:0.8rem; color:#475569; }
.rm-history-item:last-child { border-bottom:none; padding-bottom:0; }
.rm-history-meta { color:#64748b; font-size:0.74rem; margin-top:3px; }
.rm-note { font-size:0.8rem; color:#64748b; margin-top:10px; }
.rm-inline-error { display:none; margin-top:10px; padding:10px 12px; border-radius:8px; background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; font-size:0.82rem; }
@media (max-width: 1200px) {
    .rm-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .rm-mid { grid-template-columns:1fr; }
    .rm-filters { grid-template-columns:repeat(3,minmax(0,1fr)); }
    .rm-filter-search { grid-column:span 3; }
    .rm-filter-actions { grid-column:span 3; justify-content:flex-start; }
}
@media (max-width: 800px) {
    .rm-source-wrap { grid-template-columns:1fr; }
    .rm-donut { width:min(200px, 100%); }
    .rm-filters { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .rm-filter-search { grid-column:span 2; }
    .rm-filter-actions { grid-column:span 2; }
    .rm-detail-grid { grid-template-columns:1fr; }
    .rm-detail-item.full { grid-column:auto; }
}
@media (max-width: 560px) {
    .rm-stats { grid-template-columns:1fr; }
    .rm-filters { grid-template-columns:1fr; }
    .rm-filter-search,
    .rm-filter-actions { grid-column:auto; }
    .rm-filter-actions .btn { flex:1; }
    .rm-header-actions { width:100%; }
    .rm-header-actions .btn { flex:1; }
    .rm-panel { padding:14px; }
}
</style>

<div class="rm-page">
    <div class="rm-header">
        <div>
            <h2 style="margin:0;font-size:1.55rem;color:#0f2a5a;">Revenue Management</h2>
            <p class="rm-page page-sub">Receive, verify, and record all institutional revenues from student payments, alumni donations, and other authorized sources.</p>
        </div>
        <div class="rm-header-actions">
            <a class="btn btn-primary" href="{{ route('admin.revenues.export', request()->query()) }}">Export CSV</a>
        </div>
    </div>

    <div class="rm-stats">
        <div class="rm-stat">
            <div class="rm-stat-label">Total Verified Revenue</div>
            <div class="rm-stat-value">₱{{ number_format($summary['total_verified'], 2) }}</div>
            <div class="rm-stat-meta">
                @if(!is_null($summary['month_change']))
                    <span class="{{ $summary['month_direction'] === 'up' ? 'rm-up' : 'rm-down' }}">{{ $summary['month_direction'] === 'up' ? '▲' : '▼' }} {{ number_format(abs($summary['month_change']), 1) }}%</span>
                    <span>vs last month (verified)</span>
                @else
                    <span>No prior month data</span>
                @endif
            </div>
        </div>
        <div class="rm-stat">
            <div class="rm-stat-label">Today's Revenue</div>
            <div class="rm-stat-value">₱{{ number_format($summary['today_revenue'], 2) }}</div>
            <div class="rm-stat-meta">
                <span class="{{ $summary['today_direction'] === 'up' ? 'rm-up' : 'rm-down' }}">{{ $summary['today_direction'] === 'up' ? '▲' : '▼' }} {{ number_format(abs($summary['today_change']), 1) }}%</span>
                <span>vs yesterday</span>
            </div>
        </div>
        <div class="rm-stat">
            <div class="rm-stat-label">Pending Verification</div>
            <div class="rm-stat-value">₱{{ number_format($summary['pending_amount'], 2) }}</div>
            <div class="rm-stat-meta"><span>{{ $summary['pending_count'] }} pending transaction{{ $summary['pending_count'] == 1 ? '' : 's' }}</span></div>
        </div>
        <div class="rm-stat">
            <div class="rm-stat-label">Total Donations</div>
            <div class="rm-stat-value">₱{{ number_format($summary['total_donations'], 2) }}</div>
            <div class="rm-stat-meta"><span>Verified alumni donations ({{ $summary['period_label'] }})</span></div>
        </div>
    </div>

    <div class="rm-mid">
        <div class="rm-panel">
            <h3>Revenue by Source</h3>
            <div class="rm-source-wrap">
                <div class="rm-donut">
                    <canvas id="rmSourceChart" aria-label="Revenue by source chart" role="img"></canvas>
                    <div class="rm-donut-center">
                        <div class="lbl">Total Verified</div>
                        <div class="val">₱{{ number_format($chart['total'], 2) }}</div>
                    </div>
                </div>
                <div class="rm-legend">
                    @foreach($chart['items'] as $item)
                        <div class="rm-legend-item">
                            <div class="rm-legend-left">
                                <span class="rm-dot" style="background:{{ $item['color'] }};"></span>
                                <div>
                                    <div class="rm-legend-name">{{ $item['label'] }}</div>
                                    <div class="rm-legend-sub">{{ number_format($item['percent'], 1) }}% of verified revenue</div>
                                </div>
                            </div>
                            <div class="rm-legend-amt">₱{{ number_format($item['amount'], 2) }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="rm-panel">
            <h3>Revenue Summary</h3>
            <div class="rm-summary-list">
                <div class="rm-summary-row"><span class="k">Monthly Revenue</span><span class="v">₱{{ number_format($summary['monthly_revenue'], 2) }}</span></div>
                <div class="rm-summary-row"><span class="k">Annual Revenue (YTD)</span><span class="v">₱{{ number_format($summary['annual_revenue'], 2) }}</span></div>
                <div class="rm-summary-row"><span class="k">Previously Verified Revenue (Last Month)</span><span class="v">₱{{ number_format($summary['prev_month_revenue'], 2) }}</span></div>
                <div class="rm-summary-row"><span class="k">Revenue Variance</span><span class="v {{ $summary['variance'] >= 0 ? 'rm-up' : 'rm-down' }}">{{ $summary['variance'] >= 0 ? '+' : '-' }}₱{{ number_format(abs($summary['variance']), 2) }}</span></div>
                <div class="rm-summary-row"><span class="k">Percentage Change</span><span class="v {{ $summary['month_direction'] === 'up' ? 'rm-up' : 'rm-down' }}">{{ $summary['month_direction'] === 'up' ? '+' : '' }}{{ number_format($summary['month_change'], 1) }}%</span></div>
            </div>
        </div>
    </div>

    <div class="rm-panel">
        <div class="rm-tabs">
            @php $qBase = request()->except(['tab','page']); @endphp
            <a class="rm-tab {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('admin.revenues.index', array_merge($qBase, ['tab' => 'all'])) }}">All Transactions <span class="rm-tab-count">{{ $counts['all'] }}</span></a>
            <a class="rm-tab {{ $tab === 'student' ? 'active' : '' }}" href="{{ route('admin.revenues.index', array_merge($qBase, ['tab' => 'student'])) }}">Student Payments <span class="rm-tab-count">{{ $counts['student'] }}</span></a>
            <a class="rm-tab {{ $tab === 'alumni' ? 'active' : '' }}" href="{{ route('admin.revenues.index', array_merge($qBase, ['tab' => 'alumni'])) }}">Alumni Donations <span class="rm-tab-count">{{ $counts['alumni'] }}</span></a>
        </div>

        <form method="GET" action="{{ route('admin.revenues.index') }}" class="rm-filters">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="rm-filter rm-filter-search">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Transaction no., payer/donor, or reference" value="{{ request('search') }}">
            </div>
            <div class="rm-filter">
                <label>Source</label>
                <select name="source" class="form-control">
                    <option value="">All Sources</option>
                    <option value="student_payment" {{ request('source') === 'student_payment' ? 'selected' : '' }}>Student Payment</option>
                    <option value="alumni_donation" {{ request('source') === 'alumni_donation' ? 'selected' : '' }}>Alumni Donation</option>
                    <option value="other_revenue" {{ request('source') === 'other_revenue' ? 'selected' : '' }}>Other Revenue</option>
                </select>
            </div>
            <div class="rm-filter">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="received" {{ request('status') === 'received' ? 'selected' : '' }}>Received</option>
                    <option value="recorded" {{ request('status') === 'recorded' ? 'selected' : '' }}>Recorded</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div class="rm-filter">
                <label>Verification</label>
                <select name="verification_status" class="form-control">
                    <option value="">All Verification</option>
                    <option value="pending" {{ request('verification_status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="verified" {{ request('verification_status') === 'verified' ? 'selected' : '' }}>Verified</option>
                    <option value="failed" {{ request('verification_status') === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </div>
            <div class="rm-filter">
                <label>Date From</label>
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="rm-filter">
                <label>Date To</label>
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="rm-filter-actions">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn btn-secondary" href="{{ route('admin.revenues.index', ['tab' => $tab]) }}">Reset</a>
            </div>
        </form>

        <div class="rm-table-wrap">
            <table class="rm-table">
                <thead>
                    <tr>
                        <th>Transaction No.</th>
                        <th>Source</th>
                        <th>Payer / Donor</th>
                        <th>Date</th>
                        <th>Payment Method</th>
                        <th>Revenue Category</th>
                        <th style="text-align:right;">Amount</th>
                        <th>Status</th>
                        <th>Verification</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        @php
                            $src = $r->source_label;
                            $srcClass = $src === 'Alumni Donation' ? 'source-alumni' : ($src === 'Other Revenue' ? 'source-other' : 'source-student');
                            $status = in_array($r->status, ['approved','verified','posted'], true) ? 'Recorded' : ($r->status === 'rejected' ? 'Rejected' : 'Received');
                            $statusClass = $status === 'Recorded' ? 'st-recorded' : ($status === 'Rejected' ? 'st-rejected' : 'st-received');
                            $v = strtolower((string) $r->verification_status);
                            $isVerified = in_array($v, ['verified','reconciled'], true) || in_array($r->status, ['approved','verified','posted'], true);
                            $isFailed = in_array($v, ['rejected','failed'], true) || $r->status === 'rejected';
                            $vLabel = $isFailed ? 'Failed' : ($isVerified ? 'Verified' : 'Pending');
                            $vClass = $isFailed ? 'v-failed' : ($isVerified ? 'v-verified' : 'v-pending');
                            $canAct = !$isVerified && !$isFailed && auth()->user()?->role === 'admin';
                        @endphp
                        <tr>
                            <td><strong>{{ $r->transaction_number ?? ('REV-'.str_pad((string)$r->id, 6, '0', STR_PAD_LEFT)) }}</strong></td>
                            <td><span class="rm-pill {{ $srcClass }}">{{ $src }}</span></td>
                            <td>
                                <div style="font-weight:600;color:#0f2a5a;">{{ $r->payer_display }}</div>
                                <div style="font-size:0.74rem;color:#64748b;">{{ $r->reference_number ?? $r->external_reference ?? '—' }}</div>
                            </td>
                            <td>{{ optional($r->payment_date)->format('M d, Y') ?? '—' }}</td>
                            <td>{{ ucwords(str_replace('_',' ', (string)($r->payment_method ?? '—'))) }}</td>
                            <td>{{ $r->category_display }}</td>
                            <td class="rm-amt">₱{{ number_format((float)$r->amount, 2) }}</td>
                            <td><span class="rm-pill {{ $statusClass }}">{{ $status }}</span></td>
                            <td><span class="rm-pill {{ $vClass }}">{{ $vLabel }}</span></td>
                            <td>
                                <div class="rm-actions">
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="rmView({{ $r->id }})">View</button>
                                    @if($canAct)
                                        <button type="button" class="btn btn-sm btn-success" onclick="rmOpenVerify({{ $r->id }})">Verify</button>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="rmOpenReject({{ $r->id }})">Reject</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="rm-empty">No revenue transactions found for the selected filters.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px;">{{ $records->links() }}</div>
    </div>
</div>

<!-- View Modal -->
<div class="rm-modal-overlay" id="rmViewModal">
    <div class="rm-modal" role="dialog" aria-modal="true" aria-labelledby="rmViewTitle">
        <div class="rm-modal-header">
            <div>
                <h3 id="rmViewTitle">Transaction Details</h3>
                <p id="rmViewSub">Review revenue transaction information.</p>
            </div>
            <button type="button" class="rm-modal-close" onclick="rmClose('rmViewModal')">&times;</button>
        </div>
        <div class="rm-modal-body" id="rmViewBody">
            <div style="color:#64748b;">Loading...</div>
        </div>
        <div class="rm-modal-footer" id="rmViewFooter">
            <button type="button" class="btn btn-secondary" onclick="rmClose('rmViewModal')">Close</button>
        </div>
    </div>
</div>

<!-- Verify Modal -->
<div class="rm-modal-overlay" id="rmVerifyModal">
    <div class="rm-modal sm" role="dialog" aria-modal="true">
        <div class="rm-modal-header">
            <div>
                <h3>Verify Transaction</h3>
                <p>Confirm this revenue transaction after reviewing its details.</p>
            </div>
            <button type="button" class="rm-modal-close" onclick="rmClose('rmVerifyModal')">&times;</button>
        </div>
        <div class="rm-modal-body">
            <div id="rmVerifySummary" style="font-size:0.86rem;color:#334155;line-height:1.7;"></div>
            <div class="form-group" style="margin-top:14px;">
                <label style="display:block;font-size:0.8rem;font-weight:600;color:#0f2a5a;margin-bottom:6px;">Remarks (optional)</label>
                <textarea id="rmVerifyRemarks" class="form-control" rows="3" placeholder="Verification remarks"></textarea>
            </div>
            <div class="rm-note">This will mark the transaction as verified, record your user/timestamp, and update revenue/receivable/fund records as applicable.</div>
            <div class="rm-inline-error" id="rmVerifyError"></div>
        </div>
        <div class="rm-modal-footer">
            <button type="button" class="btn btn-secondary" onclick="rmClose('rmVerifyModal')">Cancel</button>
            <button type="button" class="btn btn-primary" id="rmVerifyBtn" onclick="rmSubmitVerify()">Confirm Verify</button>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="rm-modal-overlay" id="rmRejectModal">
    <div class="rm-modal sm" role="dialog" aria-modal="true">
        <div class="rm-modal-header">
            <div>
                <h3>Reject Transaction</h3>
                <p>Provide a reason. Rejected transactions are kept for audit history.</p>
            </div>
            <button type="button" class="rm-modal-close" onclick="rmClose('rmRejectModal')">&times;</button>
        </div>
        <div class="rm-modal-body">
            <div id="rmRejectSummary" style="font-size:0.86rem;color:#334155;line-height:1.7;"></div>
            <div class="form-group" style="margin-top:14px;">
                <label style="display:block;font-size:0.8rem;font-weight:600;color:#0f2a5a;margin-bottom:6px;">Rejection reason <span style="color:#dc2626;">*</span></label>
                <textarea id="rmRejectReason" class="form-control" rows="3" placeholder="Enter rejection reason" required></textarea>
            </div>
            <div class="rm-inline-error" id="rmRejectError"></div>
        </div>
        <div class="rm-modal-footer">
            <button type="button" class="btn btn-secondary" onclick="rmClose('rmRejectModal')">Cancel</button>
            <button type="button" class="btn btn-danger" id="rmRejectBtn" onclick="rmSubmitReject()">Confirm Reject</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart !== 'undefined') {
        var el = document.getElementById('rmSourceChart');
        if (el) {
            var items = @json($chart['items']);
            var total = Number(@json($chart['total']));
            var data = items.map(function(i){ return Number(i.amount || 0); });
            var colors = items.map(function(i){ return i.color; });
            var labels = items.map(function(i){ return i.label; });
            var allZero = data.every(function(v){ return v <= 0; });
            new Chart(el, {
                type: 'doughnut',
                data: { labels: labels, datasets: [{ data: allZero ? [1] : data, backgroundColor: allZero ? ['#e2e8f0'] : colors, borderWidth: 0, hoverOffset: 4 }] },
                options: { responsive:true, maintainAspectRatio:false, cutout:'72%', plugins:{ legend:{display:false}, tooltip:{ enabled: !allZero, callbacks:{ label:function(ctx){ var v=Number(ctx.parsed||0); var pct= total>0 ? ((v/total)*100).toFixed(1) : '0.0'; return ' '+ctx.label+': ₱'+v.toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2})+' ('+pct+'%)'; } } } } }
            });
        }
    }
})();

var rmCurrent = null;
var rmCache = {};
function rmClose(id){ document.getElementById(id).classList.remove('show'); }
function rmOpen(id){ document.getElementById(id).classList.add('show'); }
document.querySelectorAll('.rm-modal-overlay').forEach(function(ov){ ov.addEventListener('click', function(e){ if(e.target === ov) ov.classList.remove('show'); }); });
function rmFetch(id, cb){
    if (rmCache[id]) { cb(rmCache[id]); return; }
    fetch('{{ url('/admin/revenues') }}/' + id, { headers: { 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest' } })
        .then(function(r){ return r.json(); }).then(function(d){ rmCache[id]=d; cb(d); }).catch(function(){ cb(null); });
}
function rmEsc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }
function rmView(id){
    rmOpen('rmViewModal');
    document.getElementById('rmViewBody').innerHTML = '<div style="color:#64748b;">Loading...</div>';
    document.getElementById('rmViewFooter').innerHTML = '<button type="button" class="btn btn-secondary" onclick="rmClose(\'rmViewModal\')">Close</button>';
    rmFetch(id, function(d){
        if(!d){ document.getElementById('rmViewBody').innerHTML = '<div style="color:#b91c1c;">Unable to load transaction details.</div>'; return; }
        rmCurrent = d;
        document.getElementById('rmViewTitle').textContent = d.transaction_number || 'Transaction Details';
        document.getElementById('rmViewSub').textContent = (d.source || '') + ' • ' + (d.verification_status || '');
        var proof = d.proof_url ? '<a href="'+rmEsc(d.proof_url)+'" target="_blank" rel="noopener">View proof / receipt</a>' : '—';
        var studentLine = d.student_id ? '<div class="rm-detail-item"><div class="lbl">Student ID</div><div class="val">'+rmEsc(d.student_id)+'</div></div>' : '';
        var donorLine = d.donor_info ? '<div class="rm-detail-item full"><div class="lbl">Donor Information</div><div class="val">'+rmEsc(d.donor_info)+'</div></div>' : '';
        var fundLine = d.fund_source ? '<div class="rm-detail-item"><div class="lbl">Fund Source</div><div class="val">'+rmEsc(d.fund_source)+'</div></div>' : '';
        var html = '<div class="rm-detail-grid">'
            + '<div class="rm-detail-item"><div class="lbl">Internal Transaction ID</div><div class="val">'+rmEsc(d.transaction_number)+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">External Transaction ID</div><div class="val">'+rmEsc(d.external_reference || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Source System</div><div class="val">'+rmEsc(d.source_system || d.source || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Payer / Donor Name</div><div class="val">'+rmEsc(d.payer || '—')+'</div></div>'
            + studentLine + donorLine
            + '<div class="rm-detail-item"><div class="lbl">Transaction Date</div><div class="val">'+rmEsc(d.payment_date || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Payment Method</div><div class="val">'+rmEsc(d.payment_method || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Payment Reference Number</div><div class="val">'+rmEsc(d.reference_number || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Revenue Category</div><div class="val">'+rmEsc(d.category || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Amount</div><div class="val" style="font-weight:700;">'+rmEsc(d.amount_formatted || '')+'</div></div>'
            + fundLine
            + '<div class="rm-detail-item"><div class="lbl">Status</div><div class="val">'+rmEsc(d.status || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Verification Status</div><div class="val">'+rmEsc(d.verification_status || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Verified By</div><div class="val">'+rmEsc(d.verified_by || '—')+'</div></div>'
            + '<div class="rm-detail-item"><div class="lbl">Verification Date</div><div class="val">'+rmEsc(d.verified_at || '—')+'</div></div>'
            + '<div class="rm-detail-item full"><div class="lbl">Supporting Receipt / Proof of Payment</div><div class="val">'+proof+'</div></div>'
            + '<div class="rm-detail-item full"><div class="lbl">Remarks</div><div class="val">'+rmEsc(d.remarks || '—')+'</div></div>'
            + '</div>';
        var hist = Array.isArray(d.history) ? d.history : [];
        html += '<div class="rm-history"><h4>Verification History</h4>';
        if (hist.length === 0) { html += '<div style="color:#64748b;font-size:0.8rem;">No audit history recorded yet.</div>'; }
        else { hist.forEach(function(h){ html += '<div class="rm-history-item"><div><strong>'+rmEsc(h.action)+'</strong>'+(h.description ? ' — '+rmEsc(h.description) : '')+'</div><div class="rm-history-meta">'+rmEsc(h.user || 'System')+' • '+rmEsc(h.date || '')+'</div></div>'; }); }
        html += '</div>';
        document.getElementById('rmViewBody').innerHTML = html;
        var footer = '<button type="button" class="btn btn-secondary" onclick="rmClose(\'rmViewModal\')">Close</button>';
        if (d.can_verify) footer += '<button type="button" class="btn btn-success" onclick="rmClose(\'rmViewModal\');rmOpenVerify('+d.id+')">Verify</button>';
        if (d.can_reject) footer += '<button type="button" class="btn btn-danger" onclick="rmClose(\'rmViewModal\');rmOpenReject('+d.id+')">Reject</button>';
        document.getElementById('rmViewFooter').innerHTML = footer;
    });
}
function rmOpenVerify(id){ rmFetch(id, function(d){ if(!d){ alert('Unable to load transaction.'); return; } rmCurrent=d; document.getElementById('rmVerifySummary').innerHTML = '<strong>'+rmEsc(d.transaction_number)+'</strong><br>Payer/Donor: '+rmEsc(d.payer || '—')+'<br>Amount: <strong>'+rmEsc(d.amount_formatted)+'</strong><br>Reference: '+rmEsc(d.reference_number || '—')+'<br>Source: '+rmEsc(d.source || '—'); document.getElementById('rmVerifyRemarks').value=''; document.getElementById('rmVerifyError').style.display='none'; rmOpen('rmVerifyModal'); }); }
function rmOpenReject(id){ rmFetch(id, function(d){ if(!d){ alert('Unable to load transaction.'); return; } rmCurrent=d; document.getElementById('rmRejectSummary').innerHTML = '<strong>'+rmEsc(d.transaction_number)+'</strong><br>Payer/Donor: '+rmEsc(d.payer || '—')+'<br>Amount: <strong>'+rmEsc(d.amount_formatted)+'</strong><br>Reference: '+rmEsc(d.reference_number || '—'); document.getElementById('rmRejectReason').value=''; document.getElementById('rmRejectError').style.display='none'; rmOpen('rmRejectModal'); }); }
function rmPost(url, payload, btn, errEl, done){
    btn.disabled = true; errEl.style.display='none';
    fetch(url, { method:'POST', headers:{ 'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').getAttribute('content'),'X-Requested-With':'XMLHttpRequest' }, body: JSON.stringify(payload||{}) })
    .then(function(r){ return r.json().then(function(j){ return {ok:r.ok,status:r.status,body:j}; }); })
    .then(function(res){ btn.disabled=false; if(!res.ok){ errEl.textContent = (res.body && res.body.message) ? res.body.message : 'Action failed. Please try again.'; errEl.style.display='block'; return; } done(res.body); })
    .catch(function(){ btn.disabled=false; errEl.textContent='Network error. Please try again.'; errEl.style.display='block'; });
}
function rmSubmitVerify(){ if(!rmCurrent) return; rmPost(rmCurrent.verify_url, { admin_remarks: document.getElementById('rmVerifyRemarks').value }, document.getElementById('rmVerifyBtn'), document.getElementById('rmVerifyError'), function(){ window.location.reload(); }); }
function rmSubmitReject(){ if(!rmCurrent) return; var reason=document.getElementById('rmRejectReason').value.trim(); var err=document.getElementById('rmRejectError'); if(!reason){ err.textContent='Rejection reason is required.'; err.style.display='block'; return; } rmPost(rmCurrent.reject_url, { rejection_reason: reason }, document.getElementById('rmRejectBtn'), err, function(){ window.location.reload(); }); }
</script>
@endpush
