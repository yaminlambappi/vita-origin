<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealershipApplication extends Model
{
    public const STATUSES = [
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'additional_info_required' => 'Additional Information Required',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
    ];

    protected $fillable = [
        'reference', 'applicant_type', 'applicant_name', 'business_name',
        'contact_number', 'email', 'business_address', 'city',
        'preferred_territory', 'business_experience', 'distribution_capacity',
        'product_categories', 'supporting_document_path', 'additional_info',
        'status', 'internal_notes', 'assigned_territory',
        'approved_credit_limit', 'approved_payment_terms',
        'partner_id', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'product_categories' => 'array',
            'approved_credit_limit' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
