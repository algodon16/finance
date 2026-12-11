<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BCP Financial Management System â€” RESTful API (admin-only via Sanctum)
|--------------------------------------------------------------------------
*/

// External revenue integrations (server-to-server). Secured by per-source HMAC secret + timestamp.
Route::post('/integrations/revenue/student-payment', [\App\Http\Controllers\Api\RevenueIntegrationController::class, 'studentPayment'])
    ->name('api.integrations.revenue.student-payment');
Route::post('/integrations/revenue/alumni-donation', [\App\Http\Controllers\Api\RevenueIntegrationController::class, 'alumniDonation'])
    ->name('api.integrations.revenue.alumni-donation');

Route::middleware(['auth:sanctum', 'api.fresh'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:sanctum', 'api.fresh', 'role:admin'])->prefix('fms')->name('api.fms.')->group(function () {
    Route::get('/dashboard', function () {
        return response()->json([
            'total_revenue' => (float) \App\Models\Payment::where(fn($q) => $q->where('status', 'approved')->orWhere('status', 'verified')->orWhere('verification_status', 'verified')->orWhere('verification_status', 'reconciled'))->sum('amount'),
            'total_expenses' => (float) \App\Models\Expense::financiallyActive()->where('approval_status', 'approved')->sum('amount'),
            'accounts_receivable' => (float) \App\Models\StudentAccount::sum('outstanding_balance'),
            'available_funds' => (float) \App\Models\Fund::where('status', 'active')->sum('current_balance'),
        ]);
    });
    Route::get('/budgets', fn() => response()->json(\App\Models\BudgetPlan::paginate(15)));
    Route::post('/budgets', function (Request $r) {
        $data = $r->validate([
            'budget_name' => 'required|string|max:255', 'academic_year' => 'required|string|max:20',
            'budget_category' => 'required|string|max:255', 'allocated_amount' => 'required|numeric|min:0.01',
            'start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:active,inactive,closed,draft',
        ]);
        return response()->json(\App\Models\BudgetPlan::create($data + ['created_by' => auth()->id()]), 201);
    });
    Route::get('/revenues', fn() => response()->json(\App\Models\Payment::with('student')->paginate(15)));
    Route::post('/revenues', function (Request $r) {
        $data = $r->validate([
            'student_id' => 'required|exists:students,id', 'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|max:50', 'payment_date' => 'required|date|before_or_equal:today',
        ]);
        return response()->json(\App\Models\Payment::create($data + ['status' => 'pending', 'verification_status' => 'pending']), 201);
    });
    Route::get('/expenses', fn() => response()->json(\App\Models\Expense::paginate(15)));
    Route::post('/expenses', function (Request $r) {
        $data = $r->validate([
            'expense_category' => 'required|string|max:100', 'payee' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01', 'expense_date' => 'required|date|before_or_equal:today',
            'reference_number' => 'required|string|max:100|unique:expenses,reference_number',
        ]);
        return response()->json(\App\Models\Expense::create($data + ['created_by' => auth()->id()]), 201);
    });
    Route::get('/accounts-receivable', fn() => response()->json(\App\Models\StudentAccount::with('student')->paginate(15)));
    Route::get('/accounts-payable', fn() => response()->json(\App\Models\AccountsPayable::paginate(15)));
    Route::get('/funds', fn() => response()->json(\App\Models\Fund::paginate(15)));
    Route::get('/procurement', fn() => response()->json(\App\Models\ProcurementRequest::paginate(15)));
    Route::get('/financial-requests', fn() => response()->json(\App\Models\FinancialRequest::with('budgetPlan')->paginate(15)));
    // Integration intake: subsystems POST their original request; the source
    // identity (source_system + source_request_id) is unique so the same
    // external request can never be imported twice. Nothing is recreated â€”
    // the original request ID stays the primary reference.
    Route::post('/financial-requests/receive', function (Request $r) {
        $data = $r->validate([
            'source_system' => 'required|string|max:50|in:'.implode(',', array_keys(\App\Models\FinancialRequest::SOURCES)),
            'source_request_id' => 'required|string|max:100',
            'department' => 'required|string|max:255',
            'request_type' => 'nullable|string|max:50',
            'budget_plan_id' => 'nullable|exists:budget_plans,id',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:5000',
            'purpose' => 'nullable|string|max:5000',
            'request_date' => 'nullable|date',
            'supporting_document' => 'nullable|string|max:500',
            'metadata' => 'nullable|array',
        ]);
        $existing = \App\Models\FinancialRequest::where('source_system', $data['source_system'])
            ->where('source_request_id', $data['source_request_id'])->first();
        if ($existing) {
            return response()->json(['received' => false, 'duplicate' => true, 'record' => $existing], 200);
        }
        $budget = ! empty($data['budget_plan_id']) ? \App\Models\BudgetPlan::find($data['budget_plan_id']) : null;
        if ($budget && ! in_array($budget->status, ['approved', 'active'], true)) {
            return response()->json(['message' => 'Linked budget is not approved/active.'], 422);
        }
        $validation = $budget ? \App\Models\FinancialRequest::budgetValidation($budget, (float) $data['amount']) : null;
        if ($validation && ! $validation['valid']) {
            return response()->json(['message' => 'Budget insufficient.', 'validation' => [
                'approved' => $validation['approved'], 'allocated' => $validation['allocated'],
                'committed' => $validation['committed'], 'utilized' => $validation['utilized'],
                'available' => $validation['available'],
            ]], 422);
        }
        $record = \App\Models\FinancialRequest::create([
            'request_number' => 'FR-'.now()->format('Ymd').'-'.strtoupper(uniqid()),
            'source_system' => $data['source_system'], 'source_request_id' => $data['source_request_id'],
            'department' => $data['department'], 'request_type' => $data['request_type'] ?? 'other',
            'budget_plan_id' => $data['budget_plan_id'] ?? null,
            'description' => ($data['purpose'] ?? '').(($data['purpose'] ?? '') && $data['description'] ? "\n" : '').$data['description'],
            'amount' => $data['amount'], 'request_date' => $data['request_date'] ?? today(),
            'supporting_document' => $data['supporting_document'] ?? null,
            'metadata' => $data['metadata'] ?? null, 'status' => 'submitted',
            'prepared_by' => auth()->id(), 'submitted_at' => now(), 'received_at' => now(),
        ]);
        \App\Services\AuditService::log('receive', 'financial_requests', (string) $record->id, null,
            ['source' => $data['source_system'].':'.$data['source_request_id'], 'status' => 'submitted'],
            'Received '.$data['source_system'].' request '.$data['source_request_id'].' as '.$record->request_number.'.');
        return response()->json(['received' => true, 'record' => $record->fresh(), 'validation' => $validation
            ? ['available' => $validation['available'], 'valid' => $validation['valid']] : null], 201);
    });
    Route::get('/assets', fn() => response()->json(\App\Models\Asset::paginate(15)));
    Route::get('/reports', function () {
        if (session('reports.unlocked') !== true) {
            return response()->json(['message' => 'Reports access requires password verification via the web interface.'], 403);
        }
        return response()->json(['reports' => ['revenue', 'expenses', 'receivables', 'payables', 'budgets', 'assets', 'executive']]);
    });
    Route::get('/audit-logs', fn() => response()->json(\App\Models\AuditLog::with('user')->latest()->paginate(20)));
});

