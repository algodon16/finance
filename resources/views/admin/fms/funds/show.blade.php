@extends('layouts.admin')
@section('title', 'Fund Details')
@section('content')
<div class="fund-details-header">
    <div class="fund-details-heading">
        <div class="fund-details-title-row">
            <h2 class="fund-details-title">{{ $fund->fund_name }}</h2>
            <span class="status-badge {{ $fund->status }}">{{ ucfirst($fund->status) }}</span>
        </div>
        @if($fund->description)
            <p class="fund-details-description">{{ $fund->description }}</p>
        @endif
    </div>
    <div class="fund-details-actions">
        <a class="btn btn-secondary" href="{{ route('admin.funds.edit', $fund) }}">Edit</a>
        <a class="btn btn-secondary" href="{{ route('admin.funds.index') }}">Back to List</a>
    </div>
</div>

<!-- Row 2: Four Summary Cards -->
<div class="fund-summary-grid">
    <div class="summary-card summary-initial">
        <div class="card-label">Initial Balance</div>
        <div class="card-value">₱{{ number_format($totals['initial'], 2) }}</div>
        <div class="card-sub">Original recorded fund amount</div>
    </div>
    <div class="summary-card summary-current">
        <div class="card-label">Current Balance</div>
        <div class="card-value">₱{{ number_format($totals['current'], 2) }}</div>
        <div class="card-sub">After posted transactions</div>
    </div>
    <div class="summary-card summary-reserved">
        <div class="card-label">Reserved Balance</div>
        <div class="card-value">₱{{ number_format($totals['reserved'], 2) }}</div>
        <div class="card-sub">Committed but not yet settled</div>
    </div>
    <div class="summary-card summary-available">
        <div class="card-label">Available Balance</div>
        <div class="card-value">₱{{ number_format($totals['available'], 2) }}</div>
        <div class="card-sub">Available for authorized use</div>
    </div>
</div>

<!-- Row 3: Fund Utilization + Fund Information -->
<div class="fund-detail-row">
    <div class="fms-panel fund-utilization-panel">
        <h3>Fund Utilization</h3>
        <div class="utilization-stats">
            <div class="util-stat">
                <div class="util-label">Used Amount</div>
                <div class="util-value">₱{{ number_format($totals['used'], 2) }}</div>
            </div>
            <div class="util-stat">
                <div class="util-label">Remaining Balance</div>
                <div class="util-value">₱{{ number_format($totals['available'], 2) }}</div>
            </div>
            <div class="util-stat">
                <div class="util-label">Utilization</div>
                <div class="util-value">{{ number_format($totals['utilization_pct'], 1) }}%</div>
            </div>
        </div>
        <div class="utilization-progress-wrap">
            <div class="util-progress-label">
                <span>Utilization</span>
                <span>{{ number_format($totals['utilization_pct'], 1) }}%</span>
            </div>
            <div class="util-progress-bar">
                <span class="util-progress-fill {{ $utilColor }}" style="width: {{ min(100, max(0, $totals['utilization_pct'])) }}%;"></span>
            </div>
        </div>
    </div>

    <div class="fms-panel fund-info-panel">
        <h3>Fund Information</h3>
        <div class="fund-info-grid">
            <div class="info-item">
                <span class="info-label">Fund Source</span>
                <span class="info-value">{{ $fund->fund_source ?? '—' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Restriction Type</span>
                <span class="info-value restriction-{{ $fund->restriction_type }}">{{ ucfirst($fund->restriction_type ?? '—') }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Responsible Department</span>
                <span class="info-value">{{ $fund->responsible_department ?? '—' }}</span>
            </div>
            <div class="info-item info-description">
                <span class="info-label">Description</span>
                <span class="info-value">{{ $fund->description ?? '—' }}</span>
            </div>
        </div>
    </div>
</div>

<!-- Row 4: Post Fund Transaction Form -->
<div class="fms-panel transaction-form-panel">
    <h3>Post Fund Transaction</h3>
    <form method="POST" action="{{ route('admin.funds.transactions', $fund) }}" enctype="multipart/form-data">
        @csrf
        <div class="transaction-form-grid">
            <div class="form-group">
                <label>Transaction Type <span class="required">*</span></label>
                <select name="transaction_type" class="form-control" required>
                    <option value="inflow">Inflow</option>
                    <option value="outflow">Outflow</option>
                </select>
            </div>
            <div class="form-group">
                <label>Amount (PHP) <span class="required">*</span></label>
                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required placeholder="0.00">
            </div>
            <div class="form-group">
                <label>Transaction Date <span class="required">*</span></label>
                <input type="date" name="transaction_date" class="form-control" value="{{ today()->toDateString() }}" required>
            </div>
            <div class="form-group">
                <label>Reference Number <span class="required">*</span></label>
                <input type="text" name="reference_number" class="form-control" required placeholder="e.g. TRX-2026-001">
            </div>
            <div class="form-group form-group-full">
                <label>Description / Remarks</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Explain the reason or purpose of this transaction"></textarea>
            </div>
            <div class="form-group">
                <label>Supporting Document (Optional)</label>
                <input type="file" name="supporting_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                <p class="field-hint">Allowed: PDF, JPG, JPEG, PNG (max 5MB)</p>
            </div>
        </div>
        <div class="transaction-form-actions">
            <button type="button" class="btn btn-outline" onclick="this.form.reset()">Clear</button>
            <button class="btn btn-primary" type="submit">Post Transaction</button>
        </div>
    </form>
</div>

<!-- Row 5: Transaction History -->
<div class="fms-panel transactions-panel">
    <div class="panel-header-with-toolbar">
        <div>
            <h3>Transaction History</h3>
            <p class="panel-subtitle">Filter posted transactions by type, date range, or reference.</p>
        </div>
    </div>
    <div class="transaction-filter-toolbar transaction-filter-panel">
        <div class="filter-field">
            <label class="filter-label" for="filterType">Type</label>
            <select name="filter_type" class="form-control filter-select" id="filterType">
                <option value="">All Types</option>
                <option value="inflow">Inflow</option>
                <option value="outflow">Outflow</option>
            </select>
        </div>
        <div class="filter-field">
            <label class="filter-label" for="filterDateFrom">From</label>
            <input type="date" name="filter_date_from" class="form-control filter-select" id="filterDateFrom">
        </div>
        <div class="filter-field">
            <label class="filter-label" for="filterDateTo">To</label>
            <input type="date" name="filter_date_to" class="form-control filter-select" id="filterDateTo">
        </div>
        <div class="filter-field filter-field-search">
            <label class="filter-label" for="filterSearch">Search</label>
            <input type="text" name="filter_search" class="form-control filter-select" id="filterSearch" placeholder="Reference or description">
        </div>
        <div class="filter-actions">
            <button type="button" class="btn btn-sm btn-secondary" id="filterReset">Reset</button>
            <button type="button" class="btn btn-sm btn-primary" id="filterApply">Apply</button>
        </div>
    </div>
    <div class="table-wrap">
        <table class="fms-table transactions-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th style="text-align:right;">Amount (PHP)</th>
                    <th>Reference Number</th>
                    <th>Description</th>
                    <th>Posted By</th>
                    <th style="text-align:center;">Status</th>
                    <th style="text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody id="transactionsTbody">
            @forelse($fund->transactions as $t)
                @php
                    $postedBy = optional($t->createdBy)->name ?? 'System';
                    $typeBadge = $t->transaction_type === 'inflow' ? 'type-inflow' : 'type-outflow';
                    $typeLabel = ucfirst($t->transaction_type);
                    $statusBadge = 'st-green';
                    $statusLabel = 'Posted';
                @endphp
                <tr id="txn-{{ $t->id }}">
                    <td>{{ $t->transaction_date }}</td>
                    <td><span class="type-badge {{ $typeBadge }}">{{ $typeLabel }}</span></td>
                    <td style="text-align:right;">₱{{ number_format($t->amount, 2) }}</td>
                    <td>{{ $t->reference_number ?? '—' }}</td>
                    <td>{{ $t->description ?? '—' }}</td>
                    <td>{{ $postedBy }}</td>
                    <td style="text-align:center;"><span class="status-badge-small {{ $statusBadge }}">{{ $statusLabel }}</span></td>
                    <td style="text-align:center;"><a class="btn btn-sm btn-secondary" href="{{ route('admin.funds.show', $fund) }}#txn-{{ $t->id }}">View</a></td>
                </tr>
            @empty
                <tr><td colspan="8" style="color:#64748b; text-align:center;">No transactions recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Row 6: Linked Approved Budgets -->
<div class="fms-panel linked-budgets-panel">
    <div class="panel-header">
        <h3>Linked Approved Budgets</h3>
    </div>
    <div class="table-wrap">
        <table class="fms-table linked-budgets-table">
            <thead>
                <tr>
                    <th>Budget ID</th>
                    <th>Budget Name</th>
                    <th>Department</th>
                    <th style="text-align:right;">Allocated Amount</th>
                    <th style="text-align:right;">Utilized Amount</th>
                    <th style="text-align:right;">Remaining Amount</th>
                    <th>Utilization Progress</th>
                    <th style="text-align:center;">Status</th>
                    <th style="text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
            @if(count($totals['linked_budgets']) > 0)
                @foreach($totals['linked_budgets'] as $b)
                    @php
                        $bUtilColor = $b['util_rate'] >= 100 ? 'st-red' : ($b['util_rate'] >= 85 ? 'st-amber' : ($b['util_rate'] >= 70 ? 'st-green' : 'st-blue'));
                        $bStatusColor = in_array($b['status'], ['approved', 'active']) ? 'st-green' : 'st-gray';
                    @endphp
                    <tr>
                        <td>#{{ $b['id'] }}</td>
                        <td>{{ $b['name'] }}</td>
                        <td>{{ $b['department'] ?? '—' }}</td>
                        <td style="text-align:right;">₱{{ number_format($b['allocated'], 2) }}</td>
                        <td style="text-align:right;">₱{{ number_format($b['utilized'], 2) }}</td>
                        <td style="text-align:right;">₱{{ number_format($b['remaining'], 2) }}</td>
                        <td>
                            <div class="budget-progress-wrap">
                                <div class="budget-progress-label">{{ number_format($b['util_rate'], 1) }}%</div>
                                <div class="budget-progress-bar">
                                    <span class="budget-progress-fill {{ $bUtilColor }}" style="width: {{ min(100, max(0, $b['util_rate'])) }}%;"></span>
                                </div>
                            </div>
                        </td>
                        <td style="text-align:center;"><span class="status-badge-small {{ $bStatusColor }}">{{ ucfirst($b['status']) }}</span></td>
                        <td style="text-align:center;"><a class="btn btn-sm btn-secondary" href="{{ route('admin.budgets.show', $b['id']) }}">View Details</a></td>
                    </tr>
                @endforeach
            @else
                <tr><td colspan="9" style="color:#64748b; text-align:center;">No linked approved budgets.</td></tr>
            @endif
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
// Utilization progress bar color
const utilPct = {{ $totals['utilization_pct'] }};
const utilFill = document.querySelector('.util-progress-fill');
if (utilFill) {
    utilFill.style.width = Math.min(100, utilPct) + '%';
}

// Transaction filter toolbar
document.addEventListener('DOMContentLoaded', function() {
    const filterType = document.getElementById('filterType');
    const filterDateFrom = document.getElementById('filterDateFrom');
    const filterDateTo = document.getElementById('filterDateTo');
    const filterSearch = document.getElementById('filterSearch');
    const filterReset = document.getElementById('filterReset');
    const filterApply = document.getElementById('filterApply');
    const tbody = document.getElementById('transactionsTbody');
    const rows = tbody ? tbody.querySelectorAll('tr') : [];

    function applyFilters() {
        const typeVal = filterType.value.toLowerCase();
        const dateFrom = filterDateFrom.value;
        const dateTo = filterDateTo.value;
        const searchVal = filterSearch.value.toLowerCase();

        let visibleCount = 0;
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length < 8) return; // skip empty-state/colspan row

            const typeCell = cells[1]?.textContent?.toLowerCase() || '';
            const dateCell = (cells[0]?.textContent || '').trim();
            const refCell = cells[3]?.textContent?.toLowerCase() || '';
            const descCell = cells[4]?.textContent?.toLowerCase() || '';

            let match = true;

            if (typeVal && !typeCell.includes(typeVal)) match = false;
            if (dateFrom && dateCell < dateFrom) match = false;
            if (dateTo && dateCell > dateTo) match = false;
            if (searchVal && !refCell.includes(searchVal) && !descCell.includes(searchVal)) match = false;

            row.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });

        // Show empty state if no visible rows
        const emptyRow = tbody ? tbody.querySelector('tr td[colspan]') : null;
        if (emptyRow) {
            emptyRow.parentElement.style.display = visibleCount > 0 ? 'none' : '';
        }
    }

    if (filterApply) filterApply.addEventListener('click', applyFilters);
    if (filterReset) filterReset.addEventListener('click', function() {
        filterType.value = '';
        filterDateFrom.value = '';
        filterDateTo.value = '';
        filterSearch.value = '';
        applyFilters();
    });
});
</script>
@endpush
@endsection
