<?php

declare(strict_types=1);

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Traits\BelongsToTenant;
use Modules\Inventory\Models\Warehouse;
use Modules\Users\Traits\Auditable;

class DeliveryNote extends Model
{
    use Auditable, BelongsToTenant, HasUlids, SoftDeletes;

    public const STATUS_PREPARING = 'preparing';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'delivery_notes';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'sales_order_id',
        'warehouse_id',
        'delivery_number',
        'delivery_date',
        'shipping_address',
        'carrier',
        'tracking_number',
        'items_count',
        'status',
        'notes',
        'delivered_at',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'items_count' => 'integer',
        'delivered_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
}
