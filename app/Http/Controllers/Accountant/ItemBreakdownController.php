<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ItemBreakdown;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemBreakdownController extends Controller
{
    public function index(Request $request)
    {
        $q = ItemBreakdown::with(['budgetPlan', 'creator'])
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'returned', 'rejected'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $q->whereHas('budgetPlan', function ($p) use ($s) {
                $p->where('budget_name', 'ilike', "%{$s}%")
                  ->orWhere('department', 'ilike', "%{$s}%");
            });
        }

        $breakdowns = $q->paginate(15)->withQueryString();
        return view('accountant.item-breakdowns.index', compact('breakdowns'));
    }

    public function show(ItemBreakdown $itemBreakdown)
    {
        $itemBreakdown->load(['budgetPlan.allocations', 'items', 'creator', 'submitter', 'reviewer', 'approver']);
        $history = AuditLog::with('user')->where('module', 'item_breakdowns')->where('record_id', (string) $itemBreakdown->id)->latest('id')->take(40)->get();

        $plan = $itemBreakdown->budgetPlan;
        $approvedAmount = 0.0;
        if ($plan) {
            $approvedAmount = (float) ($plan->approved_amount ?? 0);
            if ($approvedAmount <= 0) $approvedAmount = (float) ($plan->allocated_amount ?? 0);
            if ($approvedAmount <= 0) $approvedAmount = (float) $plan->requested_amount_value;
        }

        return view('accountant.item-breakdowns.show', [
            'breakdown' => $itemBreakdown,
            'plan' => $plan,
            'history' => $history,
            'approvedAmount' => round($approvedAmount, 2),
            'plannedAmount' => (float) $itemBreakdown->total_planned_amount,
            'remainingAmount' => max(0, round($approvedAmount - (float) $itemBreakdown->total_planned_amount, 2)),
        ]);
    }

    public function approve(Request $request, ItemBreakdown $itemBreakdown)
    {
        abort_unless(auth()->user()?->role === 'accountant', 403);
        $request->validate(['review_remarks' => 'nullable|string|max:2000']);

        DB::transaction(function () use ($request, $itemBreakdown) {
            $locked = ItemBreakdown::whereKey($itemBreakdown->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['submitted', 'under_review'], true)) {
                abort(422, 'Only submitted item breakdowns can be approved.');
            }
            $locked->status = 'approved';
            $locked->reviewed_by = auth()->id();
            $locked->reviewed_at = now();
            $locked->approved_by = auth()->id();
            $locked->approved_at = now();
            $locked->review_remarks = $request->input('review_remarks');
            $locked->rejection_reason = null;
            $locked->save();

            AuditService::log('approve', 'item_breakdowns', (string) $locked->id, null,
                ['status' => 'approved'],
                'Accountant '.auth()->user()->name.' approved item breakdown #'.$locked->id.'.');

            $this->notifyUser($locked->created_by, 'Item Breakdown Approved',
                'Your item breakdown for '.$locked->budgetPlan?->request_id.' was approved.');
        });

        return back()->with('success', 'Item breakdown approved.');
    }

    public function returnForRevision(Request $request, ItemBreakdown $itemBreakdown)
    {
        abort_unless(auth()->user()?->role === 'accountant', 403);
        $data = $request->validate(['review_remarks' => 'required|string|max:2000']);

        DB::transaction(function () use ($data, $itemBreakdown) {
            $locked = ItemBreakdown::whereKey($itemBreakdown->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['submitted', 'under_review'], true)) {
                abort(422, 'Only submitted item breakdowns can be returned.');
            }
            $locked->status = 'returned';
            $locked->reviewed_by = auth()->id();
            $locked->reviewed_at = now();
            $locked->review_remarks = $data['review_remarks'];
            $locked->save();

            AuditService::log('return', 'item_breakdowns', (string) $locked->id, null,
                ['status' => 'returned', 'review_remarks' => $data['review_remarks']],
                'Accountant '.auth()->user()->name.' returned item breakdown #'.$locked->id.' for revision.');

            $this->notifyUser($locked->created_by, 'Item Breakdown Returned',
                'Your item breakdown for '.$locked->budgetPlan?->request_id.' was returned for revision. Remarks: '.$data['review_remarks']);
        });

        return back()->with('success', 'Item breakdown returned for revision.');
    }

    public function reject(Request $request, ItemBreakdown $itemBreakdown)
    {
        abort_unless(auth()->user()?->role === 'accountant', 403);
        $data = $request->validate(['rejection_reason' => 'required|string|max:2000']);

        DB::transaction(function () use ($data, $itemBreakdown) {
            $locked = ItemBreakdown::whereKey($itemBreakdown->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['submitted', 'under_review'], true)) {
                abort(422, 'Only submitted item breakdowns can be rejected.');
            }
            $locked->status = 'rejected';
            $locked->reviewed_by = auth()->id();
            $locked->reviewed_at = now();
            $locked->rejection_reason = $data['rejection_reason'];
            $locked->review_remarks = $data['rejection_reason'];
            $locked->save();

            AuditService::log('reject', 'item_breakdowns', (string) $locked->id, null,
                ['status' => 'rejected', 'rejection_reason' => $data['rejection_reason']],
                'Accountant '.auth()->user()->name.' rejected item breakdown #'.$locked->id.'.');

            $this->notifyUser($locked->created_by, 'Item Breakdown Rejected',
                'Your item breakdown for '.$locked->budgetPlan?->request_id.' was rejected. Reason: '.$data['rejection_reason']);
        });

        return back()->with('success', 'Item breakdown rejected.');
    }

    private function notifyUser(?int $userId, string $title, string $message): void
    {
        if (! $userId) return;
        DB::table('notifications')->insert([
            'user_id' => $userId,
            'type' => 'item_breakdown_review',
            'title' => $title,
            'message' => $message,
            'is_read' => false,
            'priority' => 'normal',
            'data' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
