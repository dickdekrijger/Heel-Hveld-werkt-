<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

class Invoice extends Model
{
    use BelongsToSite, LogsActivity;

    public const PAYMENT_TERM_DAYS = 14;

    protected $fillable = [
        'number', 'site_id', 'company_id', 'credits_invoice_id', 'status', 'invoice_date', 'due_date',
        'period_start', 'period_end', 'subtotal', 'vat', 'total', 'notes', 'mailed_at', 'reminded_at',
        'paid_at', 'jortt_id', 'jortt_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'invoice_date' => 'date',
            'due_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'subtotal' => 'decimal:2',
            'vat' => 'decimal:2',
            'total' => 'decimal:2',
            'mailed_at' => 'datetime',
            'reminded_at' => 'datetime',
            'paid_at' => 'datetime',
            'jortt_synced_at' => 'datetime',
        ];
    }

    protected function inferSiteId(): ?int
    {
        return $this->company_id ? Company::withoutGlobalScopes()->withTrashed()->whereKey($this->company_id)->value('site_id') : null;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position');
    }

    public function creditedInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'credits_invoice_id');
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', InvoiceStatus::Open)->whereDate('due_date', '<', today());
    }

    public function isOverdue(): bool
    {
        return $this->status === InvoiceStatus::Open && $this->due_date->lt(today());
    }

    public function isCreditNote(): bool
    {
        return $this->credits_invoice_id !== null;
    }

    public function recalculate(): void
    {
        $this->load('lines');
        $subtotal = $this->lines->sum(fn (InvoiceLine $l) => $l->amount());
        $vat = $this->lines->sum(fn (InvoiceLine $l) => round($l->amount() * $l->vat_rate / 100, 2));

        $this->forceFill([
            'subtotal' => round($subtotal, 2),
            'vat' => round($vat, 2),
            'total' => round($subtotal + $vat, 2),
        ])->save();
    }

    public function displayNumber(): string
    {
        return $this->number ?? 'Concept';
    }

    public function money(float|string $amount): string
    {
        return Number::currency((float) $amount, 'EUR', 'nl');
    }

    public function periodLabel(): ?string
    {
        return $this->period_start && $this->period_end
            ? $this->period_start->format('d-m-Y').' – '.$this->period_end->format('d-m-Y')
            : null;
    }
}
