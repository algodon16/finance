<?php

namespace App\Http\Controllers\Admin\Fms;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Fund;
use App\Models\FundTransaction;
use App\Models\IntegrationLog;
use App\Models\Payment;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RevenueController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'all');
        if (! in_array($tab, ['all', 'student', 'alumni'], true)) {
            $tab = 'all';
        }

        $q = $this->filteredQuery($request, $tab);
        $sort = $request->get('sort', 'payment_date');
        $dir = $request->get('dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $q->orderBy(in_array($sort, ['payment_date', 'amount', 'created_at']) ? $sort : 'payment_date', $dir)
          ->orderByDesc('id');

        $records = $q->paginate(15)->withQueryString();

        $counts = [
            'all' => $this->filteredQuery($request, 'all', false)->count(),
            'student' => $this->filteredQuery($request, 'student', false)->count(),
            'alumni' => $this->filteredQuery($request, 'alumni', false)->count(),
        ];

        $summary = $this->buildSummary($request);
        $chart = $this->buildChart($request);
        $methods = Payment::query()
            ->select('payment_method')
            ->whereNotNull('payment_method')
            ->where('payment_method', '<>', '')
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method');

        return view('admin.fms.revenues.index', compact('records', 'summary', 'chart', 'tab', 'counts', 'methods'));
    }

    private function filteredQuery(Request $request, string $tab, bool $applyTab = true)
    {
        $q = Payment::with(['student', 'fund']);

        if ($applyTab) {
            if ($tab === 'student') $q->studentSource();
            if ($tab === 'alumni') $q->donationSource();
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $q->where(function ($w) use ($s) {
                $w->where('reference_number', 'ilike', "%{$s}%")
                    ->orWhere('external_reference', 'ilike', "%{$s}%")
                    ->orWhere('transaction_number', 'ilike', "%{$s}%")
                    ->orWhere('payer_name', 'ilike', "%{$s}%")
                    ->orWhere('description', 'ilike', "%{$s}%")
                    ->orWhereHas('student', function ($ss) use ($s) {
                        $ss->where('first_name', 'ilike', "%{$s}%")
                           ->orWhere('last_name', 'ilike', "%{$s}%")
                           ->orWhere('student_number', 'ilike', "%{$s}%");
                    });
            });
        }

        if ($request->filled('source')) {
            $src = $request->source;
            if ($src === 'student_payment') $q->studentSource();
            elseif ($src === 'alumni_donation') $q->donationSource();
            elseif ($src === 'other_revenue') $q->otherSource();
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'rejected') {
                $q->where('status', 'rejected');
            } elseif ($status === 'recorded') {
                $q->whereIn('status', ['approved', 'verified', 'posted']);
            } elseif ($status === 'received') {
                $q->whereNotIn('status', ['rejected', 'approved', 'verified', 'posted']);
            }
        }

        if ($request->filled('verification_status')) {
            $v = $request->verification_status;
            if ($v === 'failed') {
                $q->where(function ($w) {
                    $w->whereIn('verification_status', ['rejected', 'failed'])
                      ->orWhere('status', 'rejected');
                });
            } elseif ($v === 'verified') {
                $q->where(function ($w) {
                    $w->whereIn('verification_status', ['verified', 'reconciled'])
                      ->orWhereIn('status', ['approved', 'verified', 'posted']);
                })->where('status', '!=', 'rejected')
                  ->where(function ($w) {
                      $w->whereNull('verification_status')->orWhereNotIn('verification_status', ['rejected', 'failed']);
                  });
            } elseif ($v === 'pending') {
                $q->where(function ($w) {
                    $w->whereNull('verification_status')
                      ->orWhereNotIn('verification_status', ['verified', 'reconciled', 'rejected', 'failed']);
                })->whereNotIn('status', ['rejected', 'cancelled']);
            }
        }

        if ($request->filled('payment_method')) {
            $q->where('payment_method', $request->payment_method);
        }

        if ($request->filled('date_from')) $q->whereDate('payment_date', '>=', $request->date_from);
        if ($request->filled('date_to')) $q->whereDate('payment_date', '<=', $request->date_to);

        return $q;
    }

    private function buildSummary(Request $request): array
    {
        $base = $this->filteredQuery($request, 'all', false);
        $verifiedBase = (clone $base)->verifiedRevenue();

        $today = Carbon::today();
        $yesterday = Carbon::yesterday();
        $monthStart = Carbon::now()->startOfMonth();
        $prevMonthStart = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = Carbon::now()->subMonthNoOverflow()->endOfMonth();
        $yearStart = Carbon::now()->startOfYear();

        $totalVerified = (float) (clone $verifiedBase)->sum('amount');
        $todayRevenue = (float) (clone $verifiedBase)->whereDate('payment_date', $today)->sum('amount');
        $yesterdayRevenue = (float) (clone $verifiedBase)->whereDate('payment_date', $yesterday)->sum('amount');

        $pendingQ = (clone $base)->where(function ($q) {
            $q->whereNull('verification_status')
              ->orWhereNotIn('verification_status', ['verified', 'reconciled', 'rejected', 'failed']);
        })->whereNotIn('status', ['rejected', 'cancelled']);
        $pendingAmount = (float) (clone $pendingQ)->sum('amount');
        $pendingCount = (int) (clone $pendingQ)->count();

        $monthlyRevenue = (float) (clone $verifiedBase)
            ->whereBetween('payment_date', [$monthStart->toDateString(), Carbon::now()->toDateString()])
            ->sum('amount');
        $prevMonthRevenue = (float) (clone $verifiedBase)
            ->whereBetween('payment_date', [$prevMonthStart->toDateString(), $prevMonthEnd->toDateString()])
            ->sum('amount');
        $annualRevenue = (float) (clone $verifiedBase)
            ->whereBetween('payment_date', [$yearStart->toDateString(), Carbon::now()->toDateString()])
            ->sum('amount');

        $totalDonations = (float) (clone $verifiedBase)->donationSource()
            ->whereBetween('payment_date', [$yearStart->toDateString(), Carbon::now()->toDateString()])
            ->sum('amount');

        $monthChange = $this->pctChange($monthlyRevenue, $prevMonthRevenue);
        $todayChange = $this->pctChange($todayRevenue, $yesterdayRevenue);
        $variance = $monthlyRevenue - $prevMonthRevenue;

        return [
            'total_verified' => $totalVerified,
            'today_revenue' => $todayRevenue,
            'today_change' => $todayChange,
            'today_direction' => $todayRevenue >= $yesterdayRevenue ? 'up' : 'down',
            'pending_amount' => $pendingAmount,
            'pending_count' => $pendingCount,
            'total_donations' => $totalDonations,
            'monthly_revenue' => $monthlyRevenue,
            'annual_revenue' => $annualRevenue,
            'prev_month_revenue' => $prevMonthRevenue,
            'variance' => $variance,
            'month_change' => $monthChange,
            'month_direction' => $monthlyRevenue >= $prevMonthRevenue ? 'up' : 'down',
            'period_label' => 'Year-to-Date',
        ];
    }

    private function buildChart(Request $request): array
    {
        $verifiedBase = $this->filteredQuery($request, 'all', false)->verifiedRevenue();
        $student = (float) (clone $verifiedBase)->studentSource()->sum('amount');
        $alumni = (float) (clone $verifiedBase)->donationSource()->sum('amount');
        $other = (float) (clone $verifiedBase)->otherSource()->sum('amount');
        $total = $student + $alumni + $other;

        $pct = function (float $v) use ($total): float {
            return $total > 0 ? round(($v / $total) * 100, 1) : 0.0;
        };

        $items = [
            ['label' => 'Student Payments', 'amount' => $student, 'percent' => $pct($student), 'color' => '#1a56db'],
            ['label' => 'Alumni Donations', 'amount' => $alumni, 'percent' => $pct($alumni), 'color' => '#16a34a'],
        ];
        if ($other > 0 || $total == 0.0) {
            $items[] = ['label' => 'Other Revenue', 'amount' => $other, 'percent' => $pct($other), 'color' => '#f59e0b'];
        } else {
            // keep 3rd only when meaningful; but reference shows 3 segments
            $items[] = ['label' => 'Other Revenue', 'amount' => $other, 'percent' => $pct($other), 'color' => '#f59e0b'];
        }

        // normalize rounding drift
        $sumPct = array_sum(array_column($items, 'percent'));
        if ($total > 0 && abs($sumPct - 100) > 0.01) {
            $items[0]['percent'] = round($items[0]['percent'] + (100 - $sumPct), 1);
        }

        return ['items' => $items, 'total' => $total];
    }

    private function pctChange(float $current, float $previous): ?float
    {
        if ($previous == 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    public function show(Payment $revenue)
    {
        $revenue->load(['student', 'paymentProofs', 'reviewer', 'creator', 'poster', 'fund']);
        $history = AuditLog::whereIn('module', ['revenues', 'payments'])
            ->where('record_id', (string) $revenue->id)
            ->with('user')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json($this->detailPayload($revenue, $history));
        }

        return view('admin.fms.revenues.show', ['record' => $revenue, 'history' => $history]);
    }

    private function detailPayload(Payment $r, $history): array
    {
        $student = $r->student;
        $proof = $r->proof_of_payment;
        $proofUrl = $proof ? asset('storage/'.$proof) : null;
        return [
            'id' => $r->id,
            'transaction_number' => $r->transaction_number ?? ('REV-'.str_pad((string)$r->id, 6, '0', STR_PAD_LEFT)),
            'external_reference' => $r->external_reference ?? $r->reference_number,
            'source' => $r->source_label,
            'source_system' => $this->sourceSystem($r),
            'payer' => $r->payer_display,
            'student_id' => $student?->student_number,
            'donor_info' => $r->source_label === 'Alumni Donation' ? $r->description : null,
            'payment_date' => optional($r->payment_date)->format('M d, Y'),
            'payment_method' => $this->methodLabel($r->payment_method),
            'reference_number' => $r->reference_number ?? $r->external_reference,
            'category' => $r->category_display,
            'amount' => (float) $r->amount,
            'amount_formatted' => '₱'.number_format((float)$r->amount, 2),
            'fund_source' => $r->fund?->fund_name,
            'proof_url' => $proofUrl,
            'status' => $this->statusLabel($r),
            'verification_status' => $this->verificationLabel($r),
            'verified_by' => $r->reviewer?->name,
            'verified_at' => optional($r->reviewed_at ?? $r->verified_at ?? $r->reconciled_at)->format('M d, Y h:i A'),
            'remarks' => $r->admin_remarks ?? $r->rejection_reason ?? $r->description,
            'can_verify' => $r->isPendingVerification() && auth()->user()?->role === 'admin',
            'can_reject' => $r->isPendingVerification() && auth()->user()?->role === 'admin',
            'verify_url' => route('admin.revenues.verify', $r),
            'reject_url' => route('admin.revenues.reject', $r),
            'history' => $history->map(fn($h) => [
                'action' => ucfirst(str_replace('_', ' ', (string)$h->action)),
                'user' => $h->user?->name ?? 'System',
                'date' => optional($h->created_at)->format('M d, Y h:i A'),
                'description' => $h->description,
            ])->values(),
        ];
    }

    private function sourceSystem(Payment $r): string
    {
        $src = strtolower((string)($r->revenue_source ?? ''));
        if (in_array($src, ['alumni','alumni_donation','donation'], true)) return 'Alumni Donation System';
        if (in_array($src, ['student','student_payment','payment_management'], true)) return 'Payment Management System';
        if ($r->student_id) return 'Payment Management System';
        return 'Manual / Other';
    }

    private function methodLabel(?string $method): string
    {
        if (!$method) return '—';
        $map = [
            'cash' => 'Cash', 'bank_transfer' => 'Bank Transfer', 'gcash' => 'GCash',
            'maya' => 'Maya', 'check' => 'Check', 'online_payment' => 'Online Payment', 'other' => 'Other',
        ];
        $k = strtolower(trim($method));
        return $map[$k] ?? ucwords(str_replace('_', ' ', $method));
    }

    private function statusLabel(Payment $r): string
    {
        if (in_array($r->status, ['approved','verified','posted'], true)) return 'Recorded';
        if ($r->status === 'rejected') return 'Rejected';
        return 'Received';
    }

    private function verificationLabel(Payment $r): string
    {
        $v = strtolower((string) $r->verification_status);
        if (in_array($v, ['rejected','failed'], true) || $r->status === 'rejected') return 'Failed';
        if (in_array($v, ['verified','reconciled'], true) || in_array($r->status, ['approved','verified','posted'], true)) return 'Verified';
        return 'Pending';
    }

    public function edit(Payment $revenue)
    {
        $revenue->load('student');
        return view('admin.fms.revenues.form', ['record' => $revenue, 'students' => collect()]);
    }

    public function update(Request $request, Payment $revenue)
    {
        $data = $request->validate([
            'payment_date' => 'required|date|before_or_equal:today',
            'payment_method' => 'required|string|max:50',
            'amount' => 'required|numeric|min:0.01|max:999999999.99',
            'fee_category' => 'nullable|string|max:100',
            'revenue_category' => 'nullable|string|max:100',
            'reference_number' => 'nullable|string|max:100|unique:payments,reference_number,'.$revenue->id,
            'description' => 'nullable|string|max:2000',
            'payer_name' => 'nullable|string|max:255',
        ]);
        $old = $revenue->toArray();
        DB::transaction(function () use ($revenue, $data) {
            $revenue->update($data);
            \App\Models\AccountReceivable::resyncPayment($revenue->fresh());
            $this->syncStudentAccount($revenue->student_id);
        });
        AuditService::log('update', 'revenues', (string) $revenue->id, $old, $revenue->fresh()->toArray(), "Admin ".auth()->user()->name." updated Revenue Transaction #".($revenue->transaction_number ?? $revenue->id).".");
        return redirect()->route('admin.revenues.index')->with('success', 'Revenue transaction updated.');
    }

    public function setStatus(Request $request, Payment $revenue, string $action)
    {
        abort_unless(auth()->user()?->role === 'admin', 403, 'Only admin can perform this action.');
        abort_unless(in_array($action, ['verify', 'reject', 'reconcile', 'approve'], true), 404);

        if ($action === 'reject') {
            $request->validate(['rejection_reason' => 'required|string|max:5000']);
        }

        // idempotency / state guards
        if (in_array($action, ['verify', 'approve', 'reconcile'], true)) {
            if ($this->verificationLabel($revenue) === 'Verified') {
                $msg = 'Transaction is already verified.';
                return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg]) : back()->with('success', $msg);
            }
            if ($revenue->status === 'rejected' || in_array($revenue->verification_status, ['rejected','failed'], true)) {
                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => 'Rejected transactions cannot be verified.'], 422)
                    : back()->with('error', 'Rejected transactions cannot be verified.');
            }
        }

        if ($action === 'reject') {
            if (in_array($revenue->verification_status, ['rejected','failed'], true) || $revenue->status === 'rejected') {
                $msg = 'Transaction is already rejected.';
                return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg]) : back()->with('success', $msg);
            }
            if ($this->verificationLabel($revenue) === 'Verified') {
                return $request->expectsJson()
                    ? response()->json(['ok' => false, 'message' => 'Verified transactions cannot be rejected.'], 422)
                    : back()->with('error', 'Verified transactions cannot be rejected.');
            }
        }

        $old = $revenue->toArray();
        DB::transaction(function () use ($request, $revenue, $action) {
            $locked = Payment::whereKey($revenue->id)->lockForUpdate()->firstOrFail();
            $revenue = $locked;

            $actionType = $action;
            $now = now();
            $patch = [
                'reviewed_by' => auth()->id(),
                'reviewed_at' => $now,
            ];

            if (in_array($actionType, ['verify', 'approve', 'reconcile'], true)) {
                $patch['status'] = $actionType === 'reconcile' ? 'verified' : 'approved';
                $patch['verification_status'] = $actionType === 'reconcile' ? 'reconciled' : 'verified';
                $patch['verified_at'] = $revenue->verified_at ?: $now;
                $patch['posted_by'] = $revenue->posted_by ?: auth()->id();
                $patch['posted_at'] = $revenue->posted_at ?: $now;
                $patch['admin_remarks'] = $request->input('admin_remarks') ?? $revenue->admin_remarks;
                if ($actionType === 'reconcile') $patch['reconciled_at'] = $now;
            } else { // reject
                $patch['status'] = 'rejected';
                $patch['verification_status'] = 'rejected';
                $patch['rejection_reason'] = $request->input('rejection_reason');
                $patch['admin_remarks'] = $request->input('admin_remarks') ?? $request->input('rejection_reason');
            }

            $revenue->update($patch);
            $fresh = $revenue->fresh();

            if (in_array($actionType, ['verify', 'approve', 'reconcile'], true)) {
                // Student payment: post ledger once + sync student account + reconcile AR
                if ($fresh->student_id) {
                    $account = \App\Models\StudentAccount::firstOrCreate(['student_id' => $fresh->student_id]);
                    $exists = \App\Models\AccountLedger::where('payment_id', $fresh->id)->exists();
                    if (! $exists) {
                        \App\Models\AccountLedger::create([
                            'student_id' => $fresh->student_id,
                            'transaction_date' => $fresh->payment_date ?? today(),
                            'reference_number' => $fresh->reference_number ?? ($fresh->transaction_number ?? ('PAY-'.$fresh->id)),
                            'description' => $fresh->description ?? 'Revenue verified',
                            'debit' => 0,
                            'credit' => $fresh->amount,
                            'balance' => max(0, (float) $account->outstanding_balance - (float) $fresh->amount),
                            'payment_id' => $fresh->id,
                        ]);
                    }
                    \App\Models\AccountReceivable::resyncPayment($fresh);
                    $this->syncStudentAccount($fresh->student_id);
                }

                // Alumni donation / other with fund: post a single inflow transaction
                if (! $fresh->student_id && $fresh->fund_id) {
                    $ref = 'REV-'.$fresh->id;
                    $exists = FundTransaction::where('fund_id', $fresh->fund_id)
                        ->where('reference_number', $ref)
                        ->exists();
                    if (! $exists) {
                        $fund = Fund::whereKey($fresh->fund_id)->lockForUpdate()->first();
                        if ($fund) {
                            $fund->increment('current_balance', (float) $fresh->amount);
                            FundTransaction::create([
                                'fund_id' => $fund->id,
                                'transaction_type' => 'inflow',
                                'amount' => $fresh->amount,
                                'transaction_date' => $fresh->payment_date ?? today(),
                                'reference_number' => $ref,
                                'description' => 'Verified revenue: '.($fresh->transaction_number ?? ('REV-'.$fresh->id)).' - '.($fresh->payer_name ?? $fresh->revenue_category ?? 'Revenue'),
                                'created_by' => auth()->id(),
                            ]);
                        }
                    }
                }
            } else {
                // reject: reverse student-side effects if previously collected
                if ($fresh->student_id) {
                    \App\Models\AccountReceivable::resyncPayment($fresh);
                    $this->syncStudentAccount($fresh->student_id);
                    // remove ledger entry for this payment if it exists (rejected should not count)
                    \App\Models\AccountLedger::where('payment_id', $fresh->id)->delete();
                    $this->syncStudentAccount($fresh->student_id);
                }
            }
        });

        $fresh = $revenue->fresh();
        $verb = $action === 'reject' ? 'rejected' : ($action === 'reconcile' ? 'reconciled' : 'verified');
        AuditService::log($action === 'approve' ? 'verify' : $action, 'revenues', (string) $fresh->id,
            ['status' => $old['status'] ?? null, 'verification_status' => $old['verification_status'] ?? null],
            ['status' => $fresh->status, 'verification_status' => $fresh->verification_status, 'rejection_reason' => $fresh->rejection_reason],
            "Admin ".auth()->user()->name." {$verb} Revenue Transaction #".($fresh->transaction_number ?? $fresh->id).".");

        $msg = 'Transaction '.$verb.' successfully. Same record updated — no duplicate created.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg, 'status' => $this->statusLabel($fresh), 'verification' => $this->verificationLabel($fresh)]);
        }
        return back()->with('success', $msg);
    }

    public function export(Request $request)
    {
        $tab = $request->get('tab', 'all');
        if (! in_array($tab, ['all', 'student', 'alumni'], true)) $tab = 'all';
        $records = $this->filteredQuery($request, $tab)
            ->orderBy('payment_date', 'desc')
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        AuditService::log('export', 'revenues', null, null, ['tab' => $tab, 'filters' => $request->except(['_token'])],
            "Admin ".auth()->user()->name." exported revenue records (CSV).");

        $csv = "Transaction Number,Source,Payer/Donor,Date,Payment Method,Revenue Category,Amount,Status,Verification Status,Reference Number\n";
        foreach ($records as $r) {
            $cols = [
                $r->transaction_number ?? ('REV-'.$r->id),
                $r->source_label,
                $r->payer_display,
                optional($r->payment_date)->format('Y-m-d'),
                $this->methodLabel($r->payment_method),
                $r->category_display,
                number_format((float)$r->amount, 2, '.', ''),
                $this->statusLabel($r),
                $this->verificationLabel($r),
                $r->reference_number ?? $r->external_reference ?? '',
            ];
            $escaped = array_map(fn($v) => '"'.str_replace('"', '""', (string)$v).'"', $cols);
            $csv .= implode(',', $escaped)."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="revenue-transactions-'.now()->format('Ymd-His').'.csv"',
        ]);
    }

    public function integrationLogs(Request $request)
    {
        $q = IntegrationLog::query()->orderByDesc('received_at')->orderByDesc('id');
        if ($request->filled('source_system')) $q->where('source_system', $request->source_system);
        if ($request->filled('processing_status')) $q->where('processing_status', $request->processing_status);
        if ($request->filled('date_from')) $q->whereDate('received_at', '>=', $request->date_from);
        if ($request->filled('date_to')) $q->whereDate('received_at', '<=', $request->date_to);
        $logs = $q->paginate(20)->withQueryString();
        $sources = IntegrationLog::query()->select('source_system')->whereNotNull('source_system')->distinct()->orderBy('source_system')->pluck('source_system');
        return view('admin.fms.revenues.integration-logs', compact('logs', 'sources'));
    }

    protected function syncStudentAccount(?int $studentId): void
    {
        if (!$studentId) return;
        $account = \App\Models\StudentAccount::firstOrNew(['student_id' => $studentId]);
        $paid = (float) Payment::where('student_id', $studentId)
            ->where(fn($q) => $q->where('status', 'approved')->orWhere('status', 'verified')->orWhere('verification_status', 'verified')->orWhere('verification_status', 'reconciled'))
            ->sum('amount');
        $account->total_paid = $paid;
        $charges = (float) ($account->total_charges ?? 0);
        $account->outstanding_balance = max(0, $charges - $paid);
        $account->clearance_status = $account->outstanding_balance <= 0 ? 'cleared' : 'not_cleared';
        $account->save();
    }
}
