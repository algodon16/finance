@extends('layouts.admin')
@section('title', ($fund->exists ? 'Edit' : 'Create').' Fund')
@section('content')
<div class="fund-form-container">
    <div class="fund-form-card">
        <div class="fund-form-header">
            <div>
                <h2 class="fund-form-title">{{ $fund->exists ? 'Edit Fund' : 'Create Fund' }}</h2>
                <p class="fund-form-subtitle">{{ $fund->exists ? 'Update the fund details below.' : 'Enter the details for the new fund source.' }}</p>
            </div>
            <a class="btn btn-secondary" href="{{ route('admin.funds.index') }}">Back to List</a>
        </div>

        <form method="POST" action="{{ $fund->exists ? route('admin.funds.update', $fund) : route('admin.funds.store') }}">
            @csrf
            @if($fund->exists) @method('PUT') @endif

            <div class="fund-form-grid">
                <!-- Row 1: Fund Code + Fund Name -->
                <div class="form-group">
                    <label>Fund Code <span class="required">*</span></label>
                    <input type="text" name="fund_code" class="form-control" value="{{ old('fund_code', $fund->fund_code ?? ('FUND-' . strtoupper(uniqid()))) }}" readonly>
                </div>
                <div class="form-group">
                    <label>Fund Name <span class="required">*</span></label>
                    <input type="text" name="fund_name" class="form-control" value="{{ old('fund_name', $fund->fund_name) }}" required placeholder="e.g. General Fund">
                </div>

                <!-- Row 2: Fund Source + Restriction Type -->
                <div class="form-group">
                    <label>Fund Source <span class="required">*</span></label>
                    <input type="text" name="fund_source" class="form-control" value="{{ old('fund_source', $fund->fund_source) }}" required placeholder="e.g. Tuition Fees, Donations">
                </div>
                <div class="form-group">
                    <label>Restriction Type <span class="required">*</span></label>
                    <select name="restriction_type" class="form-control" required>
                        <option value="restricted" {{ old('restriction_type', $fund->restriction_type ?? 'restricted') === 'restricted' ? 'selected' : '' }}>Restricted</option>
                        <option value="unrestricted" {{ old('restriction_type', $fund->restriction_type) === 'unrestricted' ? 'selected' : '' }}>Unrestricted</option>
                    </select>
                    <p class="field-hint">
                        @php
                            $hint = old('restriction_type', $fund->restriction_type ?? 'restricted') === 'restricted'
                                ? 'Funds must be used only for their designated purpose or donor conditions.'
                                : 'Funds may be used for approved institutional purposes, subject to applicable budget authorization.';
                        @endphp
                        {{ $hint }}
                    </p>
                </div>

                <!-- Row 3: Responsible Department + Status -->
                <div class="form-group">
                    <label>Responsible Department</label>
                    <input type="text" name="responsible_department" class="form-control" value="{{ old('responsible_department', $fund->responsible_department) }}" placeholder="e.g. Accounting Office">
                </div>
                <div class="form-group">
                    <label>Status <span class="required">*</span></label>
                    <select name="status" class="form-control" required>
                        <option value="active" {{ old('status', $fund->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $fund->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="archived" {{ old('status', $fund->status) === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
            </div>

            <!-- Row 4: Description (full width) -->
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="4">{{ old('description', $fund->description) }}</textarea>
            </div>

            <div class="fund-form-actions">
                <a class="btn btn-outline" href="{{ route('admin.funds.index') }}">Cancel</a>
                <button class="btn btn-primary" type="submit">{{ $fund->exists ? 'Update Fund' : 'Create Fund' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
