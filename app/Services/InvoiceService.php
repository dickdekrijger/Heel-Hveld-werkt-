<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\Package;
use App\Mail\InvoiceMail;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Facturatie: jaarfactuur bij een nieuw pakket, prorata bij een upgrade,
 * definitief maken (nummer), mailen met PDF, crediteren en herinneren.
 */
class InvoiceService
{
    public function __construct(private JorttClient $jortt) {}

    /** Jaarfactuur voor een pakket (facturatie jaarlijks vooraf). Null bij gratis bedrijven of 'op maat'. */
    public function annual(Company $company, Package $package, ?Carbon $start = null): ?Invoice
    {
        if ($company->is_free || $package->monthlyPrice() === null) {
            return null;
        }

        $start ??= today();
        $end = $start->copy()->addYear()->subDay();

        return $this->create($company, $start, $end, [[
            'description' => "Vacaturepakket {$package->label()} ({$package->range()}), {$company->site?->name}",
            'quantity' => 12,
            'unit_price' => $package->monthlyPrice(),
        ]]);
    }

    /** Upgrade binnen een lopende periode: verschil per maand × resterende maanden. */
    public function upgrade(Company $company, Package $from, Package $to): ?Invoice
    {
        if ($company->is_free || $from->monthlyPrice() === null || $to->monthlyPrice() === null || $to->monthlyPrice() <= $from->monthlyPrice()) {
            return null;
        }

        $current = $company->invoices()
            ->whereIn('status', [InvoiceStatus::Open, InvoiceStatus::Paid])
            ->whereNull('credits_invoice_id')
            ->whereDate('period_end', '>=', today())
            ->latest('period_end')
            ->first();

        $end = $current?->period_end ?? today()->addYear()->subDay();
        $months = max(1, (int) ceil(today()->diffInMonths($end->copy()->addDay())));

        return $this->create($company, today(), $end, [[
            'description' => "Upgrade vacaturepakket {$from->label()} → {$to->label()}, {$months} maanden",
            'quantity' => $months,
            'unit_price' => $to->monthlyPrice() - $from->monthlyPrice(),
        ]]);
    }

    /** @param list<array{description: string, quantity: float|int, unit_price: float|int, vat_rate?: float|int}> $lines */
    public function create(Company $company, Carbon $periodStart, Carbon $periodEnd, array $lines, ?Invoice $credits = null): Invoice
    {
        return DB::transaction(function () use ($company, $periodStart, $periodEnd, $lines, $credits) {
            $invoice = Invoice::create([
                'company_id' => $company->id,
                'site_id' => $company->site_id,
                'credits_invoice_id' => $credits?->id,
                'status' => InvoiceStatus::Concept,
                'invoice_date' => today(),
                'due_date' => today()->addDays(config('hhw.invoicing.payment_term_days', 14)),
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
            ]);

            foreach (array_values($lines) as $i => $line) {
                $invoice->lines()->create([
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'vat_rate' => $line['vat_rate'] ?? config('hhw.invoicing.vat_rate', 21),
                    'position' => $i,
                ]);
            }

            $invoice->recalculate();

            return $invoice->fresh('lines');
        });
    }

    /** Concept definitief maken: nummer YYYYMM-NNN, factuurdatum vandaag. */
    public function finalize(Invoice $invoice): Invoice
    {
        if ($invoice->status !== InvoiceStatus::Concept) {
            return $invoice;
        }

        DB::transaction(function () use ($invoice) {
            $prefix = today()->format('Ym').'-';
            $last = Invoice::withoutGlobalScopes()->where('number', 'like', $prefix.'%')->lockForUpdate()->max('number');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            $invoice->forceFill([
                'number' => $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT),
                'status' => InvoiceStatus::Open,
                'invoice_date' => today(),
                'due_date' => today()->addDays(config('hhw.invoicing.payment_term_days', 14)),
            ])->save();

            if ($invoice->isCreditNote()) {
                $invoice->creditedInvoice?->forceFill(['status' => InvoiceStatus::Credited])->save();
                $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();
            }
        });

        return $invoice->fresh();
    }

    /** Definitief maken (indien nodig), in Jortt zetten en mailen naar het factuuradres. */
    public function send(Invoice $invoice): Invoice
    {
        $invoice = $this->finalize($invoice);
        $email = $invoice->company->billingEmail();

        if (! $email) {
            throw new RuntimeException('Dit bedrijf heeft geen e-mailadres voor facturen.');
        }

        if ($this->jortt->enabled() && ! $invoice->jortt_id) {
            $this->jortt->push($invoice);
        }

        Mail::to($email)->send(new InvoiceMail($invoice));
        $invoice->forceFill(['mailed_at' => now()])->save();
        Activity::record('gemaild', $invoice, "Factuur {$invoice->number} gemaild naar {$email}");

        return $invoice;
    }

    /** Creditnota als concept: dezelfde regels, negatief. */
    public function credit(Invoice $invoice): Invoice
    {
        if ($invoice->status === InvoiceStatus::Concept) {
            throw new RuntimeException('Een concept kun je verwijderen; crediteren kan alleen bij een definitieve factuur.');
        }

        return $this->create(
            $invoice->company,
            $invoice->period_start ?? today(),
            $invoice->period_end ?? today(),
            $invoice->lines->map(fn ($l) => [
                'description' => 'Creditering '.$invoice->number.': '.$l->description,
                'quantity' => $l->quantity,
                'unit_price' => -1 * $l->unit_price,
                'vat_rate' => $l->vat_rate,
            ])->all(),
            $invoice,
        );
    }

    public function markPaid(Invoice $invoice, ?Carbon $at = null): void
    {
        $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => $at ?? now()])->save();
    }

    /** Herinnering voor vervallen facturen (hooguit één per week per factuur). */
    public function remindOverdue(): int
    {
        $count = 0;
        Invoice::withoutGlobalScopes()->overdue()->with('company')->get()
            ->filter(fn (Invoice $i) => $i->reminded_at === null || $i->reminded_at->lt(now()->subWeek()))
            ->each(function (Invoice $invoice) use (&$count) {
                if (! $email = $invoice->company?->billingEmail()) {
                    return;
                }
                Mail::to($email)->send(new InvoiceMail($invoice, reminder: true));
                $invoice->forceFill(['reminded_at' => now()])->save();
                Activity::record('gemaild', $invoice, "Herinnering factuur {$invoice->number} naar {$email}");
                $count++;
            });

        return $count;
    }

    public function pdf(Invoice $invoice): string
    {
        $invoice->loadMissing('lines', 'company', 'site');

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'seller' => config('hhw.invoicing.seller'),
        ])->setPaper('a4')->output();
    }

    public function pdfFilename(Invoice $invoice): string
    {
        return 'factuur-'.($invoice->number ?? 'concept-'.$invoice->id).'.pdf';
    }
}
