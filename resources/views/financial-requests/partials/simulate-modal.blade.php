<div class="modal-overlay" id="simulateModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>Simulate Incoming Financial Request</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" action="{{ $simulateAction }}" id="simulateRequestForm">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label>Source System <span class="required">*</span></label>
                        <select name="source_system" class="form-control" required>
                            @foreach(['property_custodian' => 'Property Custodian', 'academic_hr' => 'Academic HR', 'crad' => 'CRAD / Research', 'procurement' => 'Procurement System', 'school_events' => 'School Events / Co-curricular', 'other' => 'Other Subsystem'] as $sk => $sl)
                                <option value="{{ $sk }}">{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Request Type <span class="required">*</span></label>
                        <input type="text" name="request_type" class="form-control" value="budget" required placeholder="e.g. budget">
                    </div>
                </div>
                <div class="form-group">
                    <label>Department <span class="required">*</span></label>
                    <select name="department" class="form-control" required>
                        @foreach(($departments ?? []) as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Linked Budget (Approved) <span class="required">*</span></label>
                    <select name="budget_plan_id" class="form-control" required>
                        @foreach(($budgets ?? []) as $b)
                            <option value="{{ $b->id }}" @if(old('budget_plan_id') == $b->id) selected @endif>#{{ $b->id }} — {{ $b->budget_name }} ({{ $b->department ?? '' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (PHP) <span class="required">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Purpose / Description <span class="required">*</span></label>
                    <textarea name="purpose" class="form-control" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Source Request ID <span style="color:#64748b;">(optional)</span></label>
                    <input type="text" name="source_request_id" class="form-control" placeholder="Auto-generated if empty">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-simulate>Cancel</button>
            <button type="submit" form="simulateRequestForm" class="btn btn-primary">Simulate Request</button>
        </div>
    </div>
</div>
