@extends('layouts.staff')

@section('title', 'Edit Budget Request')

@section('content')
<div class="page-header no-print">
    <div><h2>Edit Budget Request</h2><p style="color:#64748b;margin:4px 0 0;">Edit draft or returned request. Item breakdown is managed separately after approval.</p></div>
</div>

<div class="dashboard-card" style="margin-top:16px;">
    <form method="POST" action="{{ route('staff.budget-requests.update', $plan) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label>Request Title <span style="color:#dc2626">*</span></label>
            <input type="text" name="budget_name" class="form-control" required value="{{ old('budget_name', $plan->budget_name) }}">
        </div>
        <div class="form-group">
            <label>Department</label>
            <input type="text" class="form-control" value="{{ $department }}" readonly>
        </div>
        <div class="form-group">
            <label>Budget Category <span style="color:#dc2626">*</span></label>
            <select name="budget_category" class="form-control" required>
                <option value="">Select category</option>
                @foreach($categories as $c)
                    <option value="{{ $c }}" {{ old('budget_category', $plan->budget_category) === $c ? 'selected' : '' }}>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Fund Source <span style="color:#dc2626">*</span></label>
            <select name="funding_source" class="form-control" required>
                <option value="">Select fund source</option>
                @foreach($fundSources as $fs)
                    <option value="{{ $fs }}" {{ old('funding_source', $plan->funding_source) === $fs ? 'selected' : '' }}>{{ $fs }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Academic Year / Budget Period <span style="color:#dc2626">*</span></label>
            <input type="text" name="academic_year" class="form-control" required value="{{ old('academic_year', $plan->academic_year) }}">
        </div>
        <div class="form-group">
            <label>Date Needed <span style="color:#dc2626">*</span></label>
            <input type="date" name="date_needed" class="form-control" required value="{{ old('date_needed', optional($plan->date_needed ?? $plan->start_date)->format('Y-m-d')) }}">
        </div>
        <div class="form-group">
            <label>Requested Amount (PHP) <span style="color:#dc2626">*</span></label>
            <input type="number" name="requested_amount" class="form-control" required min="0.01" step="0.01" value="{{ old('requested_amount', $plan->requested_amount_value) }}">
        </div>
        <div class="form-group">
            <label>Purpose</label>
            <textarea name="purpose" class="form-control" rows="3" maxlength="250">{{ old('purpose', $plan->description) }}</textarea>
        </div>
        <div class="form-group">
            <label>Justification <span style="color:#dc2626">*</span></label>
            <textarea name="justification" class="form-control" rows="4" maxlength="500" required>{{ old('justification', $plan->justification) }}</textarea>
        </div>
        <div class="form-group">
            <label>Supporting Documents (PDF/JPG/PNG, max 10MB each)</label>
            <input type="file" name="supporting_documents[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple>
            @php $docs = is_array($plan->supporting_documents) ? $plan->supporting_documents : ($plan->supporting_document ? [$plan->supporting_document] : []); @endphp
            @if(count($docs))
                <div style="margin-top:8px;font-size:0.82rem;color:#64748b;">
                    Existing: 
                    @foreach($docs as $doc)
                        <a href="{{ asset('storage/'.$doc) }}" target="_blank">Document {{ $loop->iteration }}</a>@if(!$loop->last), @endif
                    @endforeach
                </div>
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
