@extends('layouts.staff')

@section('title', 'Edit Budget Request')

@section('content')
<div class="page-header no-print">
    <div><h2>Edit Budget Request</h2><p style="color:#64748b;margin:4px 0 0;">Edit draft or returned request.</p></div>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <form method="POST" action="{{ route('staff.budget-requests.update', $plan) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label>Request Title</label>
            <input type="text" name="budget_name" class="form-control" required value="{{ old('budget_name', $plan->budget_name) }}">
        </div>
        <div class="form-group">
            <label>Department</label>
            <input type="text" class="form-control" value="{{ $department }}" readonly>
        </div>
        <div class="form-group">
            <label>Budget Category</label>
            <select name="budget_category" class="form-control" required>
                <option value="">Select category</option>
                @foreach($categories as $c)
                    <option value="{{ $c }}" {{ old('budget_category', $plan->budget_category) === $c ? 'selected' : '' }}>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Requested Amount (₱)</label>
            <input type="number" name="requested_amount" class="form-control" required min="0.01" step="0.01" value="{{ old('requested_amount', $plan->requested_amount_value) }}">
        </div>
        <div class="form-group">
            <label>Required Date</label>
            <input type="date" name="required_date" class="form-control" required value="{{ old('required_date', optional($plan->start_date)->format('Y-m-d')) }}">
        </div>
        <div class="form-group">
            <label>Purpose</label>
            <textarea name="purpose" class="form-control" rows="3">{{ old('purpose', $plan->description) }}</textarea>
        </div>
        <div class="form-group">
            <label>Justification</label>
            <textarea name="justification" class="form-control" rows="4" required>{{ old('justification', $plan->justification) }}</textarea>
        </div>
        <div class="form-group">
            <label>Supporting Document (PDF/JPG/PNG, max 5MB)</label>
            <input type="file" name="supporting_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
            @if($plan->supporting_document)
                <p class="summary-desc">Current: {{ $plan->supporting_document }}</p>
            @endif
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="submit" name="action" value="draft" class="btn btn-secondary">Save as Draft</button>
            <button type="submit" name="action" value="submit" class="btn btn-primary">Submit Request</button>
            <a href="{{ route('staff.budget-requests.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection

