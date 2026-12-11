<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Services\AuditService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetRequestController extends Controller
{
    protected array $categories = [
        'Academic Supplies', 'Office Supplies', 'Laboratory Equipment', 'Instructional Materials',
        'Equipment and Facilities', 'Training and Seminars', 'Maintenance and Repairs', 'Other Expenses',
    ];

    public function index(Request $request)
    {
        $plans = BudgetPlan::where('created_by', auth()->id())
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();
        return view('staff.budget-requests.index', compact('plans'));
    }

    public function create()
    {
        $department = auth()->user()->department;
        $academicYear = date('Y').'-'.(date('Y') + 1);
        $fundSources = \App\Models\Fund::query()->pluck('fund_name')->filter()->values();
        return view('staff.budget-requests.create', [
            'categories' => $this->categories,
            'fundSources' => $fundSources,
            'department' => $department,
            'academicYear' => $academicYear,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'budget_name' => 'required|string|max:255',
            'budget_category' => 'required|string|max:255',
            'funding_source' => 'required|string|max:255',
            'academic_year' => 'required|string|max:20',
            'date_needed' => 'required|date|after_or_equal:today',
            'requested_amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'purpose' => 'nullable|string|max:250',
            'justification' => 'required|string|max:500',
            'supporting_documents' => 'nullable|array',
            'supporting_documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'action' => 'required|in:draft,submit',
        ]);

        $isSubmit = $data['action'] === 'submit';

        // Duplicate-submission guard.
        $recent = BudgetPlan::where('created_by', auth()->id())
            ->where('budget_name', $data['budget_name'])
            ->where('department', auth()->user()->department)
            ->whereIn('status', ['draft', 'submitted', 'under_review'])
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();
        if ($recent) {
            return back()->withErrors(['budget_name' => 'A similar request was already created recently. Please wait before submitting again.'])->withInput();
        }

        $docPaths = [];
        if ($request->hasFile('supporting_documents')) {
            foreach ($request->file('supporting_documents') as $file) {
                $docPaths[] = $file->store('budget-docs', 'public');
            }
        }

        $plan = DB::transaction(function () use ($data, $docPaths) {
            return BudgetPlan::create([
                'budget_name' => $data['budget_name'],
                'academic_year' => $data['academic_year'],
                'department' => auth()->user()->department,
                'budget_category' => $data['budget_category'],
                'funding_source' => $data['funding_source'],
                'date_needed' => $data['date_needed'],
                'description' => $data['purpose'] ?? null,
                'justification' => $data['justification'],
                'requested_amount' => number_format((float) $data['requested_amount'], 2, '.', ''),
                'allocated_amount' => 0,
                'utilized_amount' => 0,
                'start_date' => $data['date_needed'],
                'end_date' => $data['date_needed'],
                'status' => 'draft',
                'supporting_documents' => $docPaths,
                'created_by' => auth()->id(),
            ]);
        });

        AuditService::log('create', 'budget_plans', (string) $plan->id, null, null,
            "Staff ".auth()->user()->name." created Budget Request {$plan->request_id} ({$plan->budget_name}) amount P".number_format((float) $data['requested_amount'], 2).".");

        if ($isSubmit) {
            WorkflowService::submit($plan->fresh(), 'budget_plans', 'Budget Request');
            return redirect()->route('staff.budget-requests.index')->with('success', 'Budget request submitted for review.');
        }

        return redirect()->route('staff.budget-requests.index')->with('success', 'Budget request saved as draft.');
    }

    public function show(BudgetPlan $budget)
    {
        abort_if($budget->created_by !== auth()->id(), 403);
        $budget->load(['creator']);
        return view('staff.budget-requests.show', compact('budget'));
    }

    public function edit(BudgetPlan $budget)
    {
        abort_if($budget->created_by !== auth()->id(), 403);
        abort_if(! in_array($budget->status, ['draft', 'for_revision', 'revision', 'rejected', 'cancelled'], true), 422);
        $fundSources = \App\Models\Fund::query()->pluck('fund_name')->filter()->values();
        return view('staff.budget-requests.edit', [
            'plan' => $budget,
            'categories' => $this->categories,
            'fundSources' => $fundSources,
            'department' => auth()->user()->department,
        ]);
    }

    public function update(Request $request, BudgetPlan $budget)
    {
        abort_if($budget->created_by !== auth()->id(), 403);
        abort_if(! in_array($budget->status, ['draft', 'for_revision', 'revision', 'rejected', 'cancelled'], true), 422);

        $data = $request->validate([
            'budget_name' => 'required|string|max:255',
            'budget_category' => 'required|string|max:255',
            'funding_source' => 'required|string|max:255',
            'academic_year' => 'required|string|max:20',
            'date_needed' => 'required|date|after_or_equal:today',
            'requested_amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'purpose' => 'nullable|string|max:250',
            'justification' => 'required|string|max:500',
            'supporting_documents' => 'nullable|array',
            'supporting_documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'action' => 'required|in:draft,submit',
        ]);

        $isSubmit = $data['action'] === 'submit';

        $docPaths = (array) $budget->supporting_documents;
        if ($request->hasFile('supporting_documents')) {
            foreach ($request->file('supporting_documents') as $file) {
                $docPaths[] = $file->store('budget-docs', 'public');
            }
        }

        DB::transaction(function () use ($budget, $data, $docPaths) {
            $budget->update([
                'budget_name' => $data['budget_name'],
                'budget_category' => $data['budget_category'],
                'funding_source' => $data['funding_source'],
                'academic_year' => $data['academic_year'],
                'date_needed' => $data['date_needed'],
                'description' => $data['purpose'] ?? null,
                'justification' => $data['justification'],
                'requested_amount' => number_format((float) $data['requested_amount'], 2, '.', ''),
                'start_date' => $data['date_needed'],
                'end_date' => $data['date_needed'],
                'supporting_documents' => array_values($docPaths),
            ]);
        });

        AuditService::log('update', 'budget_plans', (string) $budget->id, null, null,
            "Staff ".auth()->user()->name." updated Budget Request {$budget->request_id}.");

        if ($isSubmit) {
            WorkflowService::submit($budget->fresh(), 'budget_plans', 'Budget Request');
            return redirect()->route('staff.budget-requests.index')->with('success', 'Budget request submitted for review.');
        }

        return redirect()->route('staff.budget-requests.index')->with('success', 'Budget request updated.');
    }

    public function submit(BudgetPlan $budget)
    {
        abort_if($budget->created_by !== auth()->id(), 403);
        WorkflowService::submit($budget, 'budget_plans', 'Budget Request');
        return redirect()->route('staff.budget-requests.index')->with('success', 'Budget request submitted for review.');
    }
}
