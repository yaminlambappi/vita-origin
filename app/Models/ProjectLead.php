<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectLead extends Model
{
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'qualified' => 'Qualified',
        'won' => 'Won',
        'lost' => 'Lost',
        'spam' => 'Spam',
    ];

    public const BUDGETS = [
        'under_5k' => 'Under $5,000',
        'under_250' => 'Under $250',
        '250_499' => '$250 – $499',
        '500_1499' => '$500 – $1,499',
        '1500_4999' => '$1,500 – $4,999',
        '5k_15k' => '$5,000 – $15,000',
        '15k_40k' => '$15,000 – $40,000',
        '40k_plus' => '$40,000 or more',
        'unsure' => 'Not sure yet',
    ];

    public const TIMELINES = [
        'asap' => 'As soon as possible',
        '1_month' => 'Within a month',
        '1_3_months' => 'One to three months',
        'flexible' => 'Flexible',
    ];

    protected $fillable = [
        'name', 'email', 'company', 'service_id', 'service_name', 'description', 'budget', 'timeline',
        'offer_slug', 'offer_name', 'deadline', 'reference_url',
        'phone', 'source_page',
        'status', 'notes', 'ip_address', 'user_agent',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function statusBadge(): string
    {
        $class = ['new' => 'primary', 'contacted' => 'info', 'qualified' => 'warning', 'won' => 'success', 'lost' => 'secondary', 'spam' => 'danger'][$this->status] ?? 'secondary';

        return '<span class="badge badge-light-' . $class . '">' . e(self::STATUSES[$this->status] ?? $this->status) . '</span>';
    }
}
