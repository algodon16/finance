<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\Department;
use App\Models\AuditLog;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $dept = $user->department;

        $requests = BudgetPlan::where('department', $dept);

        $total = (clone $requests)->count();
        $pending = (clone $requests)->whereIn('status', ['submitted', 'under_review'])->count();
        $endorsed = (clone $requests)->where('status', 'endorsed')->count();
        $returned = (clone $requests)->whereIn('status', ['for_revision', 'revision'])->count();
        $rejected = (clone $requests)->where('status', 'rejected')->count();

        $pendingRequests = BudgetPlan::where('department', $dept)
            ->whereIn('status', ['submitted', 'under_review'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $recentReviewed = BudgetPlan::where('department', $dept)
            ->whereIn('status', ['endorsed', 'for_revision', 'revision', 'rejected'])
            ->orderByDesc('reviewed_at')
            ->limit(10)
            ->get();

        $planIds = BudgetPlan::where('department', $dept)->pluck('id');
        $activity = AuditLog::with('user')
            ->where('module', 'budget_plans')
            ->whereIn('record_id', $planIds)
            ->latest('id')
            ->limit(10)
            ->get();

        $department = Department::where('name', $dept)->first();
        $classification = $department?->classification ?? ($user->role === 'academic_officer' ? 'Academic' : 'Non-Academic');

        // Department breakdown
        $deptCounts = BudgetPlan::where('department', $dept)
            ->selectRaw('budget_category, count(*) as count')
            ->groupBy('budget_category')
            ->pluck('count', 'budget_category')
            ->toArray();

        // Monthly activity for last 6 months
        $monthLabels = [];
        $monthlyEndorsed = [];
        $monthlyReturned = [];
        $monthlyRejected = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthLabels[] = $month->format('M Y');
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $monthlyEndorsed[] = (clone $requests)
                ->where('status', 'endorsed')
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

        // Average review times
        $endorsedPlans = (clone $requests)->where('status', 'endorsed')->whereNotNull('reviewed_at')->get();
        $returnedPlans = (clone $requests)->whereIn('status', ['for_revision', 'revision'])->whereNotNull('reviewed_at')->get();
        $rejectedPlans = (clone $requests)->where('status', 'rejected')->whereNotNull('reviewed_at')->get();

        $avgEndorseDays = $endorsedPlans->count() ? round($endorsedPlans->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;
        $avgReturnDays = $returnedPlans->count() ? round($returnedPlans->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;
        $avgRejectDays = $rejectedPlans->count() ? round($rejectedPlans->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;

        $allReviewed = $endorsedPlans->merge($returnedPlans)->merge($rejectedPlans);
        $avgReviewDays = $allReviewed->count() ? round($allReviewed->avg(fn($p) => $p->created_at->diffInDays($p->reviewed_at)), 1) : 0;

        return view('officer.dashboard', compact(
            'total', 'pending', 'endorsed', 'returned', 'rejected',
            'pendingRequests', 'recentReviewed', 'activity',
            'dept', 'classification',
            'deptCounts', 'monthLabels', 'monthlyEndorsed', 'monthlyReturned', 'monthlyRejected',
            'avgReviewDays', 'avgEndorseDays', 'avgReturnDays', 'avgRejectDays'
        ));
    }
}