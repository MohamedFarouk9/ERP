<?php

declare(strict_types=1);

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Traits\BelongsToTenant;
use Modules\Users\Traits\Auditable;

class InvoiceTemplate extends Model
{
    use Auditable, BelongsToTenant, HasUlids, SoftDeletes;

    protected $table = 'invoice_templates';

    protected $fillable = [
        'tenant_id',
        'name',
        'layout_style',
        'primary_color',
        'header_text',
        'footer_text',
        'terms_and_conditions',
        'show_logo',
        'show_tax_number',
        'is_default',
    ];

    protected $casts = [
        'show_logo' => 'boolean',
        'show_tax_number' => 'boolean',
        'is_default' => 'boolean',
    ];
}
