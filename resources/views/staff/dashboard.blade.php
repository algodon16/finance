@extends('layouts.staff')

@section('title', 'Staff Dashboard')

@section('content')
<div class="acct-dashboard">
    <div class="summary-cards">
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Total Requests Created</h3>
                <p class="card-amount">{{ $total }}</p>
                <p class="summary-desc">All budget requests submitted</p>
            </div>
        </div>
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Pending Review</h3>
                <p class="card-amount" style="color:#d97706;">{{ $pending }}</p>
                <p class="summary-desc">Awaiting officer review</p>
            </div>
        </div>
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Approved</h3>
                <p class="card-amount" style="color:#047857;">{{ $approved }}</p>
                <p class="summary-desc">Fully approved budget plans</p>
            </div>
        </div>
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Returned for Revision</h3>
                <p class="card-amount" style="color:#1e40af;">{{ $returned }}</p>
                <p class="summary-desc">Sent back for corrections</p>
            </div>
        </div>
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Rejected</h3>
                <p class="card-amount" style="color:#b91c1c;">{{ $rejected }}</p>
                <p class="summary-desc">Declined requests</p>
            </div>
        </div>
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Approval Rate</h3>
                <p class="card-amount">{{ $total > 0 ? round(($approved / $total) * 100, 1) : 0 }}%</p>
                <p class="summary-desc">Approved / Total Submitted</p>
            </div>
        </div>
    </div>

    <div class="dashboard-row">
        <div class="dashboard-card" style="flex:1;min-width:300px;">
            <div class="card-head-row">
                <h3>Request Status Distribution</h3>
            </div>
            <div style="position:relative;height:220px;"><canvas id="statusDonut" aria-label="Request status distribution chart" role="img"></canvas></div>
            <div class="table-responsive" style="margin-top:8px;">
                <table class="table">
                    <thead><tr><th>Status</th><th style="text-align:right;">Count</th><th style="text-align:right;">%</th></tr></thead>
                    <tbody>
                        <tr><td>Pending</td><td style="text-align:right;">{{ $pending }}</td><td style="text-align:right;">{{ $total > 0 ? round(($pending / $total) * 100, 1) : 0 }}%</td></tr>
                        <tr><td>Approved</td><td style="text-align:right;">{{ $approved }}</td><td style="text-align:right;">{{ $total > 0 ? round(($approved / $total) * 100, 1) : 0 }}%</td></tr>
                        <tr><td>Returned</td><td style="text-align:right;">{{ $returned }}</td><td style="text-align:right;">{{ $total > 0 ? round(($returned / $total) * 100, 1) : 0 }}%</td></tr>
                        <tr><td>Rejected</td><td style="text-align:right;">{{ $rejected }}</td><td style="text-align:right;">{{ $total > 0 ? round(($rejected / $total) * 100, 1) : 0 }}%</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="dashboard-card" style="flex:1;min-width:300px;">
            <div class="card-head-row">
                <h3>Budget Amounts by Category</h3>
            </div>
            <div style="position:relative;height:220px;"><canvas id="categoryChart" aria-label="Budget amounts by category chart" role="img"></canvas></div>
            <div class="table-responsive" style="margin-top:8px;">
                <table class="table">
                    <thead><tr><th>Category</th><th style="text-align:right;">Total Amount</th><th style="text-align:right;">Count</th></tr></thead>
                    <tbody>
                        @forelse($categoryAmounts ?? [] as $cat => $data)
                            <tr>
                                <td>{{ $cat }}</td>
                                <td style="text-align:right;">₱{{ number_format($data['amount'], 2) }}</td>
                                <td style="text-align:right;">{{ $data['count'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center muted-text">No category data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dashboard-row">
        <div class="dashboard-card" style="flex:1;min-width:300px;">
            <div class="card-head-row">
                <h3>Monthly Submission Activity</h3>
            </div>
            <div style="position:relative;height:220px;"><canvas id="monthlyChart" aria-label="Monthly submission activity chart" role="img"></canvas></div>
        </div>
        <div class="dashboard-card" style="flex:1;min-width:300px;">
            <div class="card-head-row">
                <h3>Average Processing Time</h3>
            </div>
            <p style="font-size:2rem;font-weight:700;color:#0f2a5a;margin:12px 0;">{{ $avgProcessingDays ?? 0 }} days</p>
            <p class="summary-desc">Average time from submission to final decision</p>
            <div style="margin-top:16px;">
                <table class="table">
                    <thead><tr><th>Outcome</th><th style="text-align:right;">Avg Days</th></tr></thead>
                    <tbody>
                        <tr><td>Approved</td><td style="text-align:right;">{{ $avgApprovedDays ?? 0 }}</td></tr>
                        <tr><td>Returned</td><td style="text-align:right;">{{ $avgReturnedDays ?? 0 }}</td></tr>
                        <tr><td>Rejected</td><td style="text-align:right;">{{ $avgRejectedDays ?? 0 }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dashboard-card" style="margin-top:12px;">
        <div class="card-head-row">
            <h3>Recent Budget Requests</h3>
            <a href="{{ route('staff.budget-requests.index') }}" class="view-all-link">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Request ID</th><th>Budget Name</th><th>Category</th><th>Amount</th><th>Submitted</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($recent as $r)
                        <tr>
                            <td><a href="{{ route('staff.budget-requests.show', $r) }}" class="view-all-link">{{ $r->request_id }}</a></td>
                            <td>{{ $r->budget_name }}</td>
                            <td>{{ $r->budget_category }}</td>
                            <td>₱{{ number_format($r->requested_amount_value, 2) }}</td>
                            <td>{{ $r->submitted_at ? $r->submitted_at->format('M d, Y') : $r->created_at->format('M d, Y') }}</td>
                            <td><span class="status {{ in_array($r->status, ['approved','active']) ? 'st-green' : (in_array($r->status, ['rejected']) ? 'st-red' : (in_array($r->status, ['submitted','under_review']) ? 'st-amber' : 'st-gray')) }}">{{ \App\Services\WorkflowService::label($r->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center muted-text">No budget requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;

    const grid = { color: '#eef2f7' };
    const ticks = { color: '#64748b', font: { size: 11 } };

    // Status Donut
    const sc = document.getElementById('statusDonut');
    if (sc) {
        new Chart(sc, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Returned', 'Rejected'],
                datasets: [{
                    data: [{{ $pending }}, {{ $approved }}, {{ $returned }}, {{ $rejected }}],
                    backgroundColor: ['#d97706', '#047857', '#1e40af', '#b91c1c'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#374151', font: { size: 11 }, boxWidth: 12 } },
                    tooltip: { backgroundColor: '#0f2a5a', padding: 10, callbacks: { label: (c) => ' ' + c.label + ': ' + c.parsed + ' (' + ((c.parsed / ({{ $total }} || 1)) * 100).toFixed(1) + '%)' } }
                }
            }
        });
    }

    // Category Bar Chart
    const cc = document.getElementById('categoryChart');
    if (cc) {
        new Chart(cc, {
            type: 'bar',
            data: {
                labels: @json(array_keys($categoryAmounts ?? [])),
                datasets: [{
                    label: 'Total Amount (₱)',
                    data: @json(array_column($categoryAmounts ?? [], 'amount')),
                    backgroundColor: '#1a56db',
                    borderRadius: 4,
                    maxBarThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { backgroundColor: '#0f2a5a', padding: 10, callbacks: { label: (c) => ' ₱' + c.parsed.y.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: ticks },
                    y: { beginAtZero: true, grid: grid, ticks: { ...ticks, maxTicksLimit: 6, callback: (v) => '₱' + v.toLocaleString('en-PH') } }
                }
            }
        });
    }

    // Monthly Activity
    const mc = document.getElementById('monthlyChart');
    if (mc) {
        new Chart(mc, {
            type: 'line',
            data: {
                labels: @json($monthLabels ?? []),
                datasets: [{
                    label: 'Submitted',
                    data: @json($monthlySubmitted ?? []),
                    borderColor: '#1a56db',
                    backgroundColor: 'rgba(26,86,219,0.1)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                }, {
                    label: 'Approved',
                    data: @json($monthlyApproved ?? []),
                    borderColor: '#047857',
                    backgroundColor: 'rgba(4,120,87,0.1)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                }, {
                    label: 'Returned/Rejected',
                    data: @json($monthlyReturnedRejected ?? []),
                    borderColor: '#b91c1c',
                    backgroundColor: 'rgba(185,28,28,0.1)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#374151', font: { size: 11 }, boxWidth: 12 } },
                    tooltip: { backgroundColor: '#0f2a5a', padding: 10 }
                },
                scales: {
                    x: { grid: { display: false }, ticks: ticks },
                    y: { beginAtZero: true, grid: grid, ticks: { ...ticks, maxTicksLimit: 6, stepSize: 1 } }
                }
            }
        });
    }
})();
</script>
@endpush
@endsection