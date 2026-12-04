<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\Department;
use App\Models\AuditLog;
use Illuminate\Http\Request;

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
            ->limit(5)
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
            ->limit(5)
            ->get();

        return view('staff.dashboard', compact(
            'total', 'pending', 'approved', 'returned', 'rejected',
            'recent', 'departmentName', 'departmentClassification', 'updates'
        ));
    }
}
