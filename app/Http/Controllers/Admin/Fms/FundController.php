<?php

namespace App\Http\Controllers\Admin\Fms;

use App\Http\Controllers\Controller;
use App\Models\Fund;
use App\Models\FundTransaction;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FundController extends Controller
{
    public function index(Request $request)
    {
        $q = Fund::query();
        if ($request->filled('search')) $q->where('fund_name', 'ilike', '%'.$request->search.'%');
        if ($request->filled('fund_type')) $q->where('fund_type', $request->fund_type);
        if ($request->filled('status')) $q->where('status', $request->status);
        $funds = $q->orderBy('fund_name')->paginate(15)->withQueryString();

        $totals = [
            'initial' => (float) Fund::sum('initial_balance'),
            'current' => (float) Fund::sum('current_balance'),
            'reserved' => (float) Fund::sum('reserved_amount'),
            'available' => (float) Fund::where('status', 'active')
                ->selectRaw('COALESCE(SUM(current_balance - reserved_amount), 0) as total')
                ->value('total'),
        ];

        return view('admin.fms.funds.index', compact('funds', 'totals'));
    }

    public function create()
    {
        return view('admin.fms.funds.form', ['fund' => new Fund()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fund_code' => 'nullable|string|max:50|unique:funds,fund_code',
            'fund_name' => 'required|string|max:255|unique:funds,fund_name',
            'fund_source' => 'required|string|max:255',
            'restriction_type' => 'required|in:restricted,unrestricted',
            'responsible_department' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'status' => 'required|in:active,inactive,archived',
        ]);

        $data['fund_code'] = $data['fund_code'] ?: 'FUND-' . strtoupper(uniqid());
        $data['initial_balance'] = 0;
        $data['current_balance'] = 0;
        $data['reserved_amount'] = 0;
        $data['created_by'] = auth()->id();
        $fund = DB::transaction(function () use ($data) {
            $f = Fund::create($data);
            FundTransaction::create([
                'fund_id' => $f->id, 'transaction_type' => 'inflow',
                'amount' => $f->initial_balance, 'transaction_date' => today(),
                'reference_number' => 'OPENING-'.$f->id,
                'description' => 'Opening balance', 'created_by' => auth()->id(),
            ]);
            return $f;
        });
        AuditService::log('create', 'funds', (string) $fund->id, null, null, "Admin ".auth()->user()->name." created Fund #{$fund->fund_name}.");
        return redirect()->route('admin.funds.index')->with('success', 'Fund created.');
    }

    public function show(Fund $fund)
    {
        $fund->load([
            'transactions' => fn($q) => $q->latest(),
            'allocations.budgetPlan',
        ]);

        $outflowSum = (float) $fund->transactions->where('transaction_type', 'outflow')->sum('amount');
        $reservationSum = (float) $fund->transactions->where('transaction_type', 'reservation')->sum('amount');
        $inflowSum = (float) $fund->transactions->where('transaction_type', 'inflow')->sum('amount');

        $usedAmount = $outflowSum;
        $committedAmount = $reservationSum;
        $remainingBalance = (float) $fund->current_balance - (float) $fund->reserved_amount;

        // Utilization %: use initial balance as denominator when available
        $initialBalance = (float) $fund->initial_balance;
        $utilizationPct = $initialBalance > 0 ? round(($usedAmount / $initialBalance) * 100, 1) : 0.0;
        if ($utilizationPct > 100) $utilizationPct = 100.0;
        $utilColor = $utilizationPct >= 90 ? 'st-red' : ($utilizationPct >= 70 ? 'st-amber' : ($utilizationPct >= 40 ? 'st-green' : 'st-blue'));

        // Linked approved budgets via allocations
        $linkedBudgets = $fund->allocations->filter(function ($a) {
            $b = $a->budgetPlan;
            return $b && in_array($b->status, ['approved', 'active'], true);
        })->map(function ($a) {
            $b = $a->budgetPlan;
            return [
                'id' => $b->id,
                'name' => $b->budget_name,
                'department' => $b->department,
                'allocated' => (float) $a->amount,
                'utilized' => (float) $b->utilized_amount,
                'remaining' => (float) $b->remaining_amount,
                'util_rate' => $b->utilization_rate,
                'status' => $b->status,
            ];
        })->values();

        $totals = [
            'initial' => $initialBalance,
            'current' => (float) $fund->current_balance,
            'reserved' => (float) $fund->reserved_amount,
            'available' => $remainingBalance,
            'used' => $usedAmount,
            'committed' => $committedAmount,
            'utilization_pct' => $utilizationPct,
            'inflow_sum' => $inflowSum,
            'outflow_sum' => $outflowSum,
            'linked_budgets' => $linkedBudgets,
        ];

        return view('admin.fms.funds.show', compact('fund', 'totals', 'utilColor'));
    }

    public function edit(Fund $fund)
    {
        return view('admin.fms.funds.form', compact('fund'));
    }

    public function update(Request $request, Fund $fund)
    {
        $data = $request->validate([
            'fund_code' => 'nullable|string|max:50|unique:funds,fund_code,'.$fund->id,
            'fund_name' => 'required|string|max:255|unique:funds,fund_name,'.$fund->id,
            'fund_source' => 'required|string|max:255',
            'restriction_type' => 'required|in:restricted,unrestricted',
            'responsible_department' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'status' => 'required|in:active,inactive,archived',
        ]);
        $old = $fund->toArray();
        $fund->update($data);
        AuditService::log('update', 'funds', (string) $fund->id, $old, $fund->fresh()->toArray(), "Admin ".auth()->user()->name." updated Fund #{$fund->fund_name}.");
        return redirect()->route('admin.funds.show', $fund)->with('success', 'Fund updated.');
    }

    public function destroy(Fund $fund)
    {
        abort_if($fund->allocations()->exists(), 422, 'Fund has allocations — archive instead of delete.');
        abort_if($fund->transactions()->exists(), 422, 'Fund has transactions — archive instead of delete.');
        $old = $fund->toArray();
        $fund->delete();
        AuditService::log('delete', 'funds', (string) $fund->id, $old, null, "Admin ".auth()->user()->name." deleted Fund #{$old['fund_name']}.");
        return redirect()->route('admin.funds.index')->with('success', 'Fund deleted.');
    }

    public function transaction(Request $request, Fund $fund)
    {
        $data = $request->validate([
            'transaction_type' => 'required|in:inflow,outflow',
            'amount' => 'required|numeric|min:0.01|max:999999999999.99',
            'transaction_date' => 'required|date|before_or_equal:today',
            'reference_number' => 'required|string|max:100|unique:fund_transactions,reference_number',
            'description' => 'nullable|string|max:2000',
            'supporting_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $documentPath = null;
        if ($request->hasFile('supporting_document')) {
            $documentPath = $request->file('supporting_document')->store('fund_transactions', 'public');
        }

        DB::transaction(function () use ($fund, $data, $documentPath) {
            $fund->lockForUpdate()->first();
            switch ($data['transaction_type']) {
                case 'inflow':
                    $fund->increment('current_balance', $data['amount']);
                    break;
                case 'outflow':
                    abort_if((float) $fund->current_balance - (float) $fund->reserved_amount < (float) $data['amount'], 422, 'Insufficient available balance.');
                    $fund->decrement('current_balance', $data['amount']);
                    break;
            }
            FundTransaction::create(array_merge($data, [
                'fund_id' => $fund->id,
                'supporting_document' => $documentPath,
                'created_by' => auth()->id(),
            ]));
        });
        AuditService::log('fund_transaction', 'funds', (string) $fund->id, null, null, "Admin ".auth()->user()->name." posted {$data['transaction_type']} of P".number_format($data['amount'], 2)." to Fund #{$fund->fund_name}.");
        return back()->with('success', 'Fund transaction posted.');
    }
}