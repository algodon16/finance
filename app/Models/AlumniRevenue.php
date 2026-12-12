<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniRevenue extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_reference',
        'alumni_id',
        'alumni_name',
        'course_batch_name',
        'alumni_email',
        'batch_year',
        'campaign_name',
        'donation_type',
        'proof_of_donation',
        'amount',
        'payment_date',
        'source_system',
        'status',
        'payload',
        'notes',
        'received_by',
        'mapped_payment_id',
        'received_at',
        'posted_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'payload' => 'array',
        'received_at' => 'datetime',
        'posted_at' => 'datetime',
    ];

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function mappedPayment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'mapped_payment_id');
    }
}
