<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Koppeling met Jortt (boekhouding). Nieuwe facturen gaan onder één handelsnaam
 * (JORTT_TRADENAME_ID); oude handelsnamen per site worden alleen nog gebruikt om
 * de betaalstatus van oudere facturen op te halen.
 *
 * Let op: endpoints en velden volgen de publieke Jortt API v1; controleer ze met
 * een testaccount voordat je dit in productie aanzet.
 */
class JorttClient
{
    public function enabled(): bool
    {
        return filled(config('hhw.jortt.client_id')) && filled(config('hhw.jortt.client_secret'));
    }

    protected function http(): PendingRequest
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Jortt is niet ingesteld (JORTT_CLIENT_ID en JORTT_CLIENT_SECRET).');
        }

        $token = Cache::remember('jortt.token', now()->addMinutes(50), function () {
            $response = Http::asForm()->post(config('hhw.jortt.token_url'), [
                'grant_type' => 'client_credentials',
                'client_id' => config('hhw.jortt.client_id'),
                'client_secret' => config('hhw.jortt.client_secret'),
                'scope' => 'invoices:read invoices:write customers:read customers:write organizations:read',
            ])->throw();

            return $response->json('access_token');
        });

        return Http::baseUrl(config('hhw.jortt.base_url'))->withToken($token)->acceptJson()->timeout(15);
    }

    /** @return list<array{id: string, name: string}> */
    public function tradenames(): array
    {
        return collect($this->http()->get('/v1/tradenames')->throw()->json('data', []))
            ->map(fn ($t) => ['id' => $t['id'] ?? '', 'name' => $t['company_name'] ?? $t['name'] ?? ''])
            ->all();
    }

    public function ensureCustomer(Company $company): string
    {
        if ($company->jortt_customer_id) {
            return $company->jortt_customer_id;
        }

        $id = $this->http()->post('/v1/customers', array_filter([
            'is_private' => false,
            'customer_name' => $company->name,
            'email' => $company->billingEmail(),
            'address_street' => $company->billing_street ?: $company->address,
            'address_postal_code' => $company->billing_postcode ?: $company->postcode,
            'address_city' => $company->billing_city ?: $company->city,
            'address_country_code' => 'NL',
            'coc_number' => $company->kvk_number,
        ]))->throw()->json('data.id');

        $company->forceFill(['jortt_customer_id' => $id])->save();

        return $id;
    }

    public function push(Invoice $invoice): string
    {
        $invoice->loadMissing('lines', 'company');

        $id = $this->http()->post('/v1/invoices', array_filter([
            'customer_id' => $this->ensureCustomer($invoice->company),
            'tradename_id' => config('hhw.jortt.tradename_id'),
            'invoice_date' => $invoice->invoice_date->toDateString(),
            'payment_term' => $invoice->invoice_date->diffInDays($invoice->due_date),
            'reference' => $invoice->number,
            'delivery_period' => $invoice->period_start?->toDateString(),
            'line_items' => $invoice->lines->map(fn ($l) => [
                'description' => $l->description,
                'units' => $l->quantity,
                'amount_per_unit' => ['value' => number_format($l->unit_price, 2, '.', ''), 'currency' => 'EUR'],
                'vat_percentage' => number_format($l->vat_rate, 1, '.', ''),
            ])->all(),
        ]))->throw()->json('data.id');

        $invoice->forceFill(['jortt_id' => $id, 'jortt_synced_at' => now()])->save();

        return $id;
    }

    /** Haal de betaalstatus op. Geeft true als de factuur (nu) betaald is. */
    public function refresh(Invoice $invoice): bool
    {
        if (! $invoice->jortt_id) {
            return false;
        }

        $data = $this->http()->get('/v1/invoices/'.$invoice->jortt_id)->throw()->json('data', []);
        $paid = ($data['invoice_status'] ?? null) === 'paid' || (float) ($data['amount_due']['value'] ?? 1) <= 0;

        $invoice->forceFill(['jortt_synced_at' => now()])->save();
        if ($paid && $invoice->status === InvoiceStatus::Open) {
            $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();
        }

        return $paid;
    }
}
