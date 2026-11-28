<?php

declare(strict_types=1);

namespace Modules\Sales\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Traits\BelongsToTenant;
use Modules\Users\Traits\Auditable;

class CreditNote extends Model
{
    use Auditable, BelongsToTenant, HasUlids, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_VOIDED = 'voided';

    protected $table = 'credit_notes';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'invoice_id',
        'credit_note_number',
        'issue_date',
        'amount',
        'reason',
        'status',
        'notes',
        'issued_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'amount' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
