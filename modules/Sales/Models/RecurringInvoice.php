<?php

declare(strict_types=1);

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Traits\BelongsToTenant;
use Modules\Users\Traits\Auditable;

class RecurringInvoice extends Model
{
    use Auditable, BelongsToTenant, HasUlids, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_COMPLETED = 'completed';

    protected $table = 'recurring_invoices';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'profile_code',
        'title',
        'frequency',
        'start_date',
        'next_run_date',
        'end_date',
        'amount',
        'tax_amount',
        'total_amount',
        'status',
        'occurrences_count',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'next_run_date' => 'date',
        'end_date' => 'date',
        'amount' => 'integer',
        'tax_amount' => 'integer',
        'total_amount' => 'integer',
        'occurrences_count' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
