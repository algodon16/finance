<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'student_id',
        'amount',
        'payment_method',
        'reference_number',
        'reference_ocr_text',
        'reference_ocr_result',
        'reference_match_status',
        'verification_message',
        'verified_at',
        'payment_date',
        'description',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'admin_remarks',
        'submitted_at',
        'transaction_number',
        'fee_category',
        'verification_status',
        'proof_of_payment',
        'reconciled_at',
        'revenue_source',
        'payer_name',
        'revenue_category',
        'external_reference',
        'fund_id',
        'created_by',
        'posted_by',
        'posted_at',
        'reversal_requested_by',
        'reversal_requested_at',
        'reversal_reason',
        'reversed_by',
        'reversed_at',
        'reversal_of',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'reviewed_at' => 'datetime',
        'verified_at' => 'datetime',
        'reconciled_at' => 'datetime',
        'submitted_at' => 'datetime',
        'posted_at' => 'datetime',
        'reversal_requested_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster()
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function fund()
    {
        return $this->belongsTo(Fund::class);
    }

    public function paymentProofs()
    {
        return $this->hasMany(PaymentProof::class);
    }

    public function accountLedgerEntries()
    {
        return $this->hasMany(AccountLedger::class);
    }

    public function scopeVerifiedRevenue($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('verification_status', ['verified', 'reconciled'])
              ->orWhereIn('status', ['approved', 'verified', 'posted']);
        })->where('status', '!=', 'rejected')
          ->where(function ($q) {
              $q->whereNull('verification_status')
                ->orWhere('verification_status', '!=', 'rejected');
          });
    }

    public function scopeStudentSource($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('revenue_source', ['student', 'student_payment', 'payment_management'])
              ->orWhere(function ($qq) {
                  $qq->whereNull('revenue_source')->whereNotNull('student_id');
              });
        });
    }

    public function scopeDonationSource($query)
    {
        return $query->whereIn('revenue_source', ['alumni', 'alumni_donation', 'donation']);
    }

    public function scopeOtherSource($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('revenue_source', ['other', 'other_revenue'])
              ->orWhere(function ($qq) {
                  $qq->whereNull('revenue_source')->whereNull('student_id');
              });
        })->whereNotIn('revenue_source', ['alumni', 'alumni_donation', 'donation', 'student', 'student_payment', 'payment_management']);
    }

    public function getSourceLabelAttribute(): string
    {
        $src = strtolower((string) ($this->revenue_source ?? ''));
        if (in_array($src, ['alumni', 'alumni_donation', 'donation'], true)) return 'Alumni Donation';
        if (in_array($src, ['other', 'other_revenue'], true)) return 'Other Revenue';
        if (in_array($src, ['student', 'student_payment', 'payment_management'], true)) return 'Student Payment';
        return $this->student_id ? 'Student Payment' : 'Other Revenue';
    }

    public function getPayerDisplayAttribute(): string
    {
        if ($this->payer_name) return $this->payer_name;
        if ($this->relationLoaded('student') ? $this->student : $this->student()->exists()) {
            $s = $this->relationLoaded('student') ? $this->student : $this->student;
            return $s?->full_name ?? '—';
        }
        return '—';
    }

    public function getCategoryDisplayAttribute(): string
    {
        return $this->revenue_category ?: ($this->fee_category ?: '—');
    }

    public function isVerifiedRevenue(): bool
    {
        if ($this->status === 'rejected') return false;
        if (in_array($this->verification_status, ['rejected', 'failed'], true)) return false;
        return in_array($this->verification_status, ['verified', 'reconciled'], true)
            || in_array($this->status, ['approved', 'verified', 'posted'], true);
    }

    public function isPendingVerification(): bool
    {
        if (in_array($this->status, ['rejected', 'cancelled'], true)) return false;
        if (in_array($this->verification_status, ['verified', 'reconciled', 'rejected', 'failed'], true)) return false;
        return true;
    }
}
