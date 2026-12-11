<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\Department;
use App\Models\AuditLog;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = auth()->id();
        $user = auth()->user();

        $requests = BudgetPlan::where('created_by', $userId);

        $total = (clone $requests)->count();
        $pending = (clone $requests)->whereIn('status', ['submitted', 'under_review'])->count();
        $approved = (clone $requests)->whereIn('status', ['approved', 'active'])->count();
        $returned = (clone $requests)->whereIn('status', ['for_revision', 'revision'])->count();
        $rejected = (clone $requests)->whereIn('status', ['rejected'])->count();

        $recent = BudgetPlan::where('created_by', $userId)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $dept = Department::where('name', $user->department)->first();
        $departmentName = $user->department ?? '—';
        $departmentClassification = $dept?->classification ?? 'Academic';

        // Recent updates from audit logs for this staff's requests.
        $planIds = BudgetPlan::where('created_by', $userId)->pluck('id');
        $updates = AuditLog::with('user')
            ->where('module', 'budget_plans')
            ->whereIn('record_id', $planIds)
            ->latest('id')
            ->limit(10)
            ->get();

        // Category breakdown
        $categoryAmounts = BudgetPlan::where('created_by', $userId)
            ->selectRaw('budget_category, sum(requested_amount) as requested_sum, sum(allocated_amount) as allocated_sum, count(*) as count')
            ->groupBy('budget_category')
            ->get()
            ->mapWithKeys(function ($r) {
                $amount = ($r->requested_sum ?? 0) > 0 ? (float) $r->requested_sum : (float) $r->allocated_sum;
                return [$r->budget_category => ['amount' => $amount, 'count' => $r->count]];
            })
            ->toArray();

        // Monthly activity for last 6 months
        $monthLabels = [];
        $monthlySubmitted = [];
        $monthlyApproved = [];
        $monthlyReturned = [];
        $monthlyRejected = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthLabels[] = $month->format('M Y');
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $monthlySubmitted[] = (clone $requests)
                ->whereBetween('created_at', [$start, $end])
                ->count();
            $monthlyApproved[] = (clone $requests)
                ->whereIn('status', ['approved', 'active'])
                ->whereBetween('reviewed_at', [$start, $end])
                ->count();
            $monthlyReturned[] = (clone $requests)
                ->whereIn('status', ['for_revision', 'revision'])
                ->whereBetween('reviewed_at', [$start, $end])
                ->count();
            $monthlyRejected[] = (clone $requests)
                ->where('status', 'rejected')
                ->whereBetween('reviewed_at', [$start, $end])
                ->count();
        }

        $monthlyReturnedRejected = array_map(fn($a, $b) => $a + $b, $monthlyReturned, $monthlyRejected);

        // Average processing times
        $approvedPlans = (clone $requests)->whereIn('status', ['approved', 'active'])->whereNotNull('reviewed_at')->get();
        $returnedPlans = (clone $requests)->whereIn('status', ['for_revision', 'revision'])->whereNotNull('reviewed_at')->get();
        $rejectedPlans = (clone $requests)->where('status', 'rejected')->whereNotNull('reviewed_at')->get();

        $avgApprovedDays = $approvedPlans->count() ? round($approvedPlans->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;
        $avgReturnedDays = $returnedPlans->count() ? round($returnedPlans->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;
        $avgRejectedDays = $rejectedPlans->count() ? round($rejectedPlans->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;

        $allDecided = $approvedPlans->merge($returnedPlans)->merge($rejectedPlans);
        $avgProcessingDays = $allDecided->count() ? round($allDecided->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;

        return view('staff.dashboard', compact(
            'total', 'pending', 'approved', 'returned', 'rejected',
            'recent', 'departmentName', 'departmentClassification', 'updates',
            'categoryAmounts', 'monthLabels', 'monthlySubmitted', 'monthlyApproved', 'monthlyReturned', 'monthlyRejected',
            'monthlyReturnedRejected',
            'avgProcessingDays', 'avgApprovedDays', 'avgReturnedDays', 'avgRejectedDays'
        ));
    }
}