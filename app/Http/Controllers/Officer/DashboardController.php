<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\Department;
use App\Models\AuditLog;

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

        return view('officer.dashboard', compact(
            'total', 'pending', 'endorsed', 'returned', 'rejected',
            'pendingRequests', 'recentReviewed', 'activity',
            'dept', 'classification'
        ));
    }
}
