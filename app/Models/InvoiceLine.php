<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $fillable = ['invoice_id', 'description', 'quantity', 'unit_price', 'vat_rate', 'position'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'unit_price' => 'float', 'vat_rate' => 'float'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function amount(): float
    {
        return round($this->quantity * $this->unit_price, 2);
    }
}
