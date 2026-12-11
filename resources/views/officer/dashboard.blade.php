@extends('layouts.officer')

@section('title', 'Officer Dashboard')

@section('content')
<div class="acct-dashboard">
    <div class="summary-cards">
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Total Requests Assigned</h3>
                <p class="card-amount">{{ $total }}</p>
                <p class="summary-desc">{{ auth()->user()->role === 'academic_officer' ? 'Academic' : 'Non-Academic' }} budget requests</p>
            </div>
        </div>
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Pending Review</h3>
                <p class="card-amount" style="color:#d97706;">{{ $pending }}</p>
                <p class="summary-desc">Awaiting your endorsement</p>
            </div>
        </div>
        <div class="dashboard-card acct-card">
            <div class="card-content">
                <h3>Endorsed</h3>
                <p class="card-amount" style="color:#047857;">{{ $endorsed }}</p>
                <p class="summary-desc">Forwarded to Admin</p>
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
                <h3>Endorsement Rate</h3>
                <p class="card-amount">{{ $total > 0 ? round(($endorsed / $total) * 100, 1) : 0 }}%</p>
                <p class="summary-desc">Endorsed / Total Assigned</p>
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
                        <tr><td>Endorsed</td><td style="text-align:right;">{{ $endorsed }}</td><td style="text-align:right;">{{ $total > 0 ? round(($endorsed / $total) * 100, 1) : 0 }}%</td></tr>
                        <tr><td>Returned</td><td style="text-align:right;">{{ $returned }}</td><td style="text-align:right;">{{ $total > 0 ? round(($returned / $total) * 100, 1) : 0 }}%</td></tr>
                        <tr><td>Rejected</td><td style="text-align:right;">{{ $rejected }}</td><td style="text-align:right;">{{ $total > 0 ? round(($rejected / $total) * 100, 1) : 0 }}%</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="dashboard-card" style="flex:1;min-width:300px;">
            <div class="card-head-row">
                <h3>Requests by Department</h3>
            </div>
            <div style="position:relative;height:220px;"><canvas id="deptChart" aria-label="Requests by department chart" role="img"></canvas></div>
            <div class="table-responsive" style="margin-top:8px;">
                <table class="table">
                    <thead><tr><th>Department</th><th style="text-align:right;">Count</th></tr></thead>
                    <tbody>
                        @forelse($deptCounts ?? [] as $dept => $count)
                            <tr><td>{{ $dept }}</td><td style="text-align:right;">{{ $count }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="text-center muted-text">No department data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dashboard-row">
        <div class="dashboard-card" style="flex:1;min-width:300px;">
            <div class="card-head-row">
                <h3>Monthly Review Activity</h3>
            </div>
            <div style="position:relative;height:220px;"><canvas id="monthlyChart" aria-label="Monthly review activity chart" role="img"></canvas></div>
        </div>
        <div class="dashboard-card" style="flex:1;min-width:300px;">
            <div class="card-head-row">
                <h3>Average Review Time</h3>
            </div>
            <p style="font-size:2rem;font-weight:700;color:#0f2a5a;margin:12px 0;">{{ $avgReviewDays ?? 0 }} days</p>
            <p class="summary-desc">Average time from submission to your review</p>
            <div style="margin-top:16px;">
                <table class="table">
                    <thead><tr><th>Action</th><th style="text-align:right;">Avg Days</th></tr></thead>
                    <tbody>
                        <tr><td>Endorse</td><td style="text-align:right;">{{ $avgEndorseDays ?? 0 }}</td></tr>
                        <tr><td>Return</td><td style="text-align:right;">{{ $avgReturnDays ?? 0 }}</td></tr>
                        <tr><td>Reject</td><td style="text-align:right;">{{ $avgRejectDays ?? 0 }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dashboard-card" style="margin-top:12px;">
        <div class="card-head-row">
            <h3>Pending Budget Requests Requiring Review</h3>
            <a href="{{ route('officer.review.index') }}" class="view-all-link">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Request ID</th><th>Department</th><th>Budget Name</th><th>Amount</th><th>Submitted</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($pendingRequests as $r)
                        <tr>
                            <td>{{ $r->request_id }}</td>
                            <td>{{ $r->department }}</td>
                            <td>{{ $r->budget_name }}</td>
                            <td>₱{{ number_format($r->requested_amount_value, 2) }}</td>
                            <td>{{ $r->submitted_at ? $r->submitted_at->format('M d, Y') : $r->created_at->format('M d, Y') }}</td>
                            <td><a href="{{ route('officer.review.show', $r) }}" class="view-all-link">Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center muted-text">No pending requests.</td></tr>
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

    const peso = (v) => '₱' + Number(v).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const pesoShort = (v) => {
        v = Number(v);
        if (Math.abs(v) >= 1000000) return '₱' + (v / 1000000).toLocaleString('en-PH', { maximumFractionDigits: 1 }) + 'M';
        if (Math.abs(v) >= 1000) return '₱' + (v / 1000).toLocaleString('en-PH', { maximumFractionDigits: 1 }) + 'K';
        return '₱' + v.toLocaleString('en-PH');
    };
    const grid = { color: '#eef2f7' };
    const ticks = { color: '#64748b', font: { size: 11 } };

    // Status Donut
    const sc = document.getElementById('statusDonut');
    if (sc) {
        new Chart(sc, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Endorsed', 'Returned', 'Rejected'],
                datasets: [{
                    data: [{{ $pending }}, {{ $endorsed }}, {{ $returned }}, {{ $rejected }}],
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

    // Department Chart
    const dc = document.getElementById('deptChart');
    if (dc) {
        new Chart(dc, {
            type: 'bar',
            data: {
                labels: @json(array_keys($deptCounts ?? [])),
                datasets: [{
                    data: @json(array_values($deptCounts ?? [])),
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
                    tooltip: { backgroundColor: '#0f2a5a', padding: 10, callbacks: { label: (c) => ' ' + c.parsed + ' requests' } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: ticks },
                    y: { beginAtZero: true, grid: grid, ticks: { ...ticks, maxTicksLimit: 6 } }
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
                    label: 'Endorsed',
                    data: @json($monthlyEndorsed ?? []),
                    borderColor: '#047857',
                    backgroundColor: 'rgba(4,120,87,0.1)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                }, {
                    label: 'Returned',
                    data: @json($monthlyReturned ?? []),
                    borderColor: '#1e40af',
                    backgroundColor: 'rgba(30,64,175,0.1)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 3
                }, {
                    label: 'Rejected',
                    data: @json($monthlyRejected ?? []),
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