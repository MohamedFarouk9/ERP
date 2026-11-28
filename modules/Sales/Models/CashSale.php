<?php

declare(strict_types=1);

namespace Modules\Sales\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Traits\BelongsToTenant;
use Modules\Inventory\Models\Product;
use Modules\Users\Traits\Auditable;

class CashSale extends Model
{
    use Auditable, BelongsToTenant, HasUlids, SoftDeletes;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_VOIDED = 'voided';

    protected $table = 'cash_sales';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'product_id',
        'sale_number',
        'sale_date',
        'customer_name',
        'item_description',
        'quantity',
        'unit_price',
        'tax_amount',
        'total_amount',
        'payment_method',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'tax_amount' => 'integer',
        'total_amount' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
