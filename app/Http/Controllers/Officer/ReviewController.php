<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\Department;
use App\Services\AuditService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    protected function authorizeBudget(BudgetPlan $budget): void
    {
        $user = auth()->user();
        abort_if($budget->department !== $user->department, 403);
    }

    public function index(Request $request)
    {
        $plans = BudgetPlan::where('department', auth()->user()->department)
            ->whereIn('status', ['submitted', 'under_review'])
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();
        return view('officer.review.index', compact('plans'));
    }

    public function endorsed(Request $request)
    {
        $plans = BudgetPlan::where('department', auth()->user()->department)
            ->where('status', 'endorsed')
            ->orderByDesc('reviewed_at')
            ->paginate(12)
            ->withQueryString();
        return view('officer.review.endorsed', compact('plans'));
    }

    public function returned(Request $request)
    {
        $plans = BudgetPlan::where('department', auth()->user()->department)
            ->whereIn('status', ['for_revision', 'revision', 'rejected'])
            ->orderByDesc('reviewed_at')
            ->paginate(12)
            ->withQueryString();
        return view('officer.review.returned', compact('plans'));
    }

    public function show(BudgetPlan $budget)
    {
        $this->authorizeBudget($budget);
        $budget->load(['items', 'creator', 'submitter']);
        return view('officer.review.show', compact('budget'));
    }

    public function endorse(Request $request, BudgetPlan $budget)
    {
        $this->authorizeBudget($budget);
        abort_if(! in_array($budget->status, ['submitted', 'under_review'], true), 422);
        $data = $request->validate(['remarks' => 'nullable|string|max:5000']);
        $old = $budget->status;
        DB::transaction(function () use ($budget, $data) {
            $budget->update([
                'status' => 'endorsed',
                'accountant_remarks' => $data['remarks'] ?? $budget->accountant_remarks,
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);
        });
        AuditService::log('endorse', 'budget_plans', (string) $budget->id, ['status' => $old], ['status' => 'endorsed'],
            "Officer ".auth()->user()->name." endorsed {$budget->request_id}.");
        // Notify accountants
        $accountantIds = \App\Models\User::where('role', 'accountant')->where('is_active', true)->pluck('id');
        foreach ($accountantIds as $id) {
            try { \App\Services\NotificationService::create($id, "Budget request {$budget->request_id} endorsed.", "Officer endorsed {$budget->request_id} for financial validation."); } catch (\Throwable $e) {}
        }
        return redirect()->route('officer.review.index')->with('success', 'Request endorsed to Accountant.');
    }

    public function returnForRevision(Request $request, BudgetPlan $budget)
    {
        $this->authorizeBudget($budget);
        abort_if(! in_array($budget->status, ['submitted', 'under_review'], true), 422);
        $data = $request->validate(['remarks' => 'required|string|max:5000']);
        $old = $budget->status;
        DB::transaction(function () use ($budget, $data) {
            $budget->update([
                'status' => 'for_revision',
                'accountant_remarks' => $data['remarks'],
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
                'revision_number' => ((int) $budget->revision_number) + 1,
            ]);
        });
        AuditService::log('return', 'budget_plans', (string) $budget->id, ['status' => $old], ['status' => 'for_revision'],
            "Officer ".auth()->user()->name." returned {$budget->request_id} for revision: {$data['remarks']}");
        if ($budget->created_by) {
            try { \App\Services\NotificationService::create($budget->created_by, "{$budget->request_id} returned for revision.", $data['remarks']); } catch (\Throwable $e) {}
        }
        return redirect()->route('officer.review.index')->with('success', 'Request returned for revision.');
    }

    public function reject(Request $request, BudgetPlan $budget)
    {
        $this->authorizeBudget($budget);
        abort_if(! in_array($budget->status, ['submitted', 'under_review'], true), 422);
        $data = $request->validate(['reason' => 'required|string|max:5000']);
        $old = $budget->status;
        DB::transaction(function () use ($budget, $data) {
            $budget->update([
                'status' => 'rejected',
                'rejection_reason' => $data['reason'],
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
                'revision_number' => ((int) $budget->revision_number) + 1,
            ]);
        });
        AuditService::log('reject', 'budget_plans', (string) $budget->id, ['status' => $old], ['status' => 'rejected'],
            "Officer ".auth()->user()->name." rejected {$budget->request_id}: {$data['reason']}");
        if ($budget->created_by) {
            try { \App\Services\NotificationService::create($budget->created_by, "{$budget->request_id} rejected.", $data['reason']); } catch (\Throwable $e) {}
        }
        return redirect()->route('officer.review.index')->with('success', 'Request rejected.');
    }
}
