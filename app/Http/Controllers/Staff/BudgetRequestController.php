<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\BudgetPlanItem;
use App\Services\AuditService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BudgetRequestController extends Controller
{
    protected array $categories = [
        'Academic Supplies', 'Office Supplies', 'Laboratory Equipment', 'Instructional Materials',
        'Equipment and Facilities', 'Training and Seminars', 'Maintenance and Repairs', 'Other Expenses',
    ];

    protected array $requestTypes = ['New Request', 'Additional Budget', 'Reimbursement'];

    protected array $priorityLevels = ['Low', 'Normal', 'High', 'Urgent'];

    protected array $subcategories = [
        'Academic Supplies' => ['Books', 'Stationery', 'Teaching Aids'],
        'Office Supplies' => ['Paper', 'Writing Materials', 'Filing', 'Printer Consumables'],
        'Laboratory Equipment' => ['Glassware', 'Instruments', 'Chemicals', 'Safety Gear'],
        'Instructional Materials' => ['Handouts', 'Visual Aids', 'E-Learning'],
        'Equipment and Facilities' => ['Furniture', 'Appliances', 'Fixtures'],
        'Training and Seminars' => ['Registration', 'Materials', 'Travel'],
        'Maintenance and Repairs' => ['Repairs', 'Parts', 'Labor'],
        'Other Expenses' => ['Miscellaneous'],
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
            'subcategory' => 'nullable|string|max:255',
            'request_type' => 'nullable|string|max:100',
            'funding_source' => 'required|string|max:255',
            'academic_year' => 'required|string|max:20',
            'date_needed' => 'required|date|after_or_equal:today',
            'priority_level' => 'nullable|string|max:20',
            'priority_explanation' => 'nullable|string|max:1000',
            'project_name' => 'nullable|string|max:255',
            'beneficiary_target_users' => 'nullable|string|max:500',
            'expected_outcome' => 'nullable|string|max:1000',
            'purpose' => 'nullable|string|max:250',
            'justification' => 'required|string|max:500',
            'items' => 'required|string',
            'supporting_documents' => 'nullable|array',
            'supporting_documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'action' => 'required|in:draft,submit',
        ]);

        $isSubmit = $data['action'] === 'submit';

        // Duplicate-submission guard: block an identical pending request created within the last 5 minutes.
        $recent = BudgetPlan::where('created_by', auth()->id())
            ->where('budget_name', $data['budget_name'])
            ->where('department', auth()->user()->department)
            ->whereIn('status', ['draft', 'submitted', 'under_review'])
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();
        if ($recent) {
            return back()->withErrors(['budget_name' => 'A similar request was already created recently. Please wait before submitting again.'])->withInput();
        }

        // Decode and validate item lines on the backend. Prices are entered manually by Staff.
        $lines = json_decode($data['items'] ?? '[]', true);
        if (! is_array($lines) || $lines === []) {
            throw ValidationException::withMessages(['items' => 'Add at least one budget item.']);
        }

        $validatedLines = [];
        $total = 0.0;
        foreach ($lines as $index => $line) {
            $itemName = trim((string) ($line['item_name'] ?? ''));
            $itemDescription = trim((string) ($line['item_description'] ?? ''));
            $category = trim((string) ($line['category'] ?? ''));
            if ($category === '') {
                $category = $data['budget_category'];
            }
            $unitOfMeasurement = trim((string) ($line['unit_of_measurement'] ?? ''));
            $quantity = (int) ($line['quantity'] ?? 0);
            $unitPrice = (float) ($line['unit_price'] ?? 0);

            if ($itemName === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.item_name" => 'Item name is required.',
                ]);
            }
            if ($unitOfMeasurement === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_of_measurement" => 'Unit of measurement is required.',
                ]);
            }
            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Quantity must be greater than zero.',
                ]);
            }
            if ($unitPrice <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_price" => 'Unit price must be greater than zero.',
                ]);
            }

            $subtotal = bcadd(bcmul((string) $quantity, (string) $unitPrice, 2), '0', 2);
            $total = bcadd((string) $total, $subtotal, 2);
            $validatedLines[] = [
                'item_name' => $itemName,
                'item_description' => $itemDescription,
                'category' => $category,
                'unit_of_measurement' => $unitOfMeasurement,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => (float) $subtotal,
            ];
        }
        if ((float) $total <= 0) {
            throw ValidationException::withMessages(['items' => 'Total requested amount must be greater than zero.']);
        }

        // Handle supporting documents.
        $docPaths = [];
        if ($request->hasFile('supporting_documents')) {
            foreach ($request->file('supporting_documents') as $file) {
                $docPaths[] = $file->store('budget-docs', 'public');
            }
        }

        $plan = DB::transaction(function () use ($data, $validatedLines, $total, $docPaths, $isSubmit) {
            $plan = BudgetPlan::create([
                'budget_name' => $data['budget_name'],
                'academic_year' => $data['academic_year'],
                'department' => auth()->user()->department,
                'budget_category' => $data['budget_category'],
                'subcategory' => $data['subcategory'] ?? null,
                'request_type' => $data['request_type'] ?? 'New Request',
                'funding_source' => $data['funding_source'],
                'priority_level' => $data['priority_level'] ?? 'Normal',
                'date_needed' => $data['date_needed'],
                'project_name' => $data['project_name'] ?? null,
                'beneficiary_target_users' => $data['beneficiary_target_users'] ?? null,
                'expected_outcome' => $data['expected_outcome'] ?? null,
                'description' => $data['purpose'] ?? null,
                'justification' => $data['justification'],
                'requested_amount' => number_format($total, 2, '.', ''),
                'allocated_amount' => number_format($total, 2, '.', ''),
                'utilized_amount' => 0,
                'start_date' => $data['date_needed'],
                'end_date' => $data['date_needed'],
                'status' => 'draft',
                'supporting_documents' => $docPaths,
                'created_by' => auth()->id(),
            ]);

            foreach ($validatedLines as $line) {
                BudgetPlanItem::create([
                    'budget_plan_id' => $plan->id,
                    'item_name' => $line['item_name'],
                    'item_code' => null,
                    'external_item_id' => null,
                    'category' => $line['category'],
                    'unit_of_measurement' => $line['unit_of_measurement'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_price'],
                    'line_total' => $line['subtotal'],
                    'created_by' => auth()->id(),
                ]);
            }

            return $plan;
        });

        AuditService::log('create', 'budget_plans', (string) $plan->id, null, null,
            "Staff ".auth()->user()->name." created Budget Request {$plan->request_id} ({$plan->budget_name}) total P".number_format($total, 2)." with ".count($validatedLines)." items.");

        if ($isSubmit) {
            WorkflowService::submit($plan->fresh(), 'budget_plans', 'Budget Request');
            return redirect()->route('staff.budget-requests.index')->with('success', 'Budget request submitted for review.');
        }

        return redirect()->route('staff.budget-requests.index')->with('success', 'Budget request saved as draft.');
    }

    public function show(BudgetPlan $budget)
    {
        abort_if($budget->created_by !== auth()->id(), 403);
        $budget->load(['items', 'creator']);
        return view('staff.budget-requests.show', compact('budget'));
    }

    public function edit(BudgetPlan $budget)
    {
        abort_if($budget->created_by !== auth()->id(), 403);
        abort_if(! in_array($budget->status, ['draft', 'for_revision', 'revision', 'rejected', 'cancelled'], true), 422);
        $budget->load('items');
        return view('staff.budget-requests.edit', [
            'plan' => $budget,
            'categories' => $this->categories,
            'requestTypes' => $this->requestTypes,
            'priorityLevels' => $this->priorityLevels,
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
            'subcategory' => 'nullable|string|max:255',
            'request_type' => 'nullable|string|max:100',
            'funding_source' => 'nullable|string|max:255',
            'academic_year' => 'required|string|max:20',
            'date_needed' => 'required|date|after_or_equal:today',
            'priority_level' => 'nullable|string|max:20',
            'priority_explanation' => 'nullable|string|max:1000',
            'project_name' => 'nullable|string|max:255',
            'beneficiary_target_users' => 'nullable|string|max:500',
            'expected_outcome' => 'nullable|string|max:1000',
            'purpose' => 'nullable|string|max:250',
            'justification' => 'required|string|max:500',
            'items' => 'required|string',
            'supporting_documents' => 'nullable|array',
            'supporting_documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'action' => 'required|in:draft,submit',
        ]);

        $isSubmit = $data['action'] === 'submit';

        $lines = json_decode($data['items'] ?? '[]', true);
        if (! is_array($lines) || $lines === []) {
            throw ValidationException::withMessages(['items' => 'Add at least one budget item.']);
        }

        $validatedLines = [];
        $total = 0.0;
        foreach ($lines as $index => $line) {
            $itemName = trim((string) ($line['item_name'] ?? ''));
            $itemDescription = trim((string) ($line['item_description'] ?? ''));
            $category = trim((string) ($line['category'] ?? ''));
            if ($category === '') {
                $category = $data['budget_category'];
            }
            $unitOfMeasurement = trim((string) ($line['unit_of_measurement'] ?? ''));
            $quantity = (int) ($line['quantity'] ?? 0);
            $unitPrice = (float) ($line['unit_price'] ?? 0);

            if ($itemName === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.item_name" => 'Item name is required.',
                ]);
            }
            if ($unitOfMeasurement === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_of_measurement" => 'Unit of measurement is required.',
                ]);
            }
            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Quantity must be greater than zero.',
                ]);
            }
            if ($unitPrice <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_price" => 'Unit price must be greater than zero.',
                ]);
            }

            $subtotal = bcadd(bcmul((string) $quantity, (string) $unitPrice, 2), '0', 2);
            $total = bcadd((string) $total, $subtotal, 2);
            $validatedLines[] = [
                'item_name' => $itemName,
                'item_description' => $itemDescription,
                'category' => $category,
                'unit_of_measurement' => $unitOfMeasurement,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => (float) $subtotal,
            ];
        }
        if ((float) $total <= 0) {
            throw ValidationException::withMessages(['items' => 'Total requested amount must be greater than zero.']);
        }

        $docPaths = [];
        if ($request->hasFile('supporting_documents')) {
            foreach ($request->file('supporting_documents') as $file) {
                $docPaths[] = $file->store('budget-docs', 'public');
            }
        }

        DB::transaction(function () use ($budget, $data, $validatedLines, $total, $docPaths) {
            $budget->update([
                'budget_name' => $data['budget_name'],
                'budget_category' => $data['budget_category'],
                'request_type' => $data['request_type'] ?? $budget->request_type,
                'funding_source' => $data['funding_source'] ?? $budget->funding_source,
                'academic_year' => $data['academic_year'],
                'priority_level' => $data['priority_level'] ?? $budget->priority_level,
                'date_needed' => $data['date_needed'],
                'project_name' => $data['project_name'] ?? null,
                'beneficiary_target_users' => $data['beneficiary_target_users'] ?? null,
                'expected_outcome' => $data['expected_outcome'] ?? null,
                'description' => $data['purpose'] ?? null,
                'justification' => $data['justification'],
                'requested_amount' => number_format($total, 2, '.', ''),
                'allocated_amount' => number_format($total, 2, '.', ''),
                'start_date' => $data['date_needed'],
                'end_date' => $data['date_needed'],
                'supporting_documents' => array_merge((array) $budget->supporting_documents, $docPaths),
            ]);

            $budget->items()->delete();
            foreach ($validatedLines as $line) {
                BudgetPlanItem::create([
                    'budget_plan_id' => $budget->id,
                    'item_name' => $line['item_name'],
                    'item_code' => null,
                    'external_item_id' => null,
                    'category' => $line['category'],
                    'unit_of_measurement' => $line['unit_of_measurement'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_price'],
                    'line_total' => $line['subtotal'],
                    'created_by' => auth()->id(),
                ]);
            }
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
