<?php

namespace App\Support;

use App\Jobs\SendMetaConversionEvent;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Meta-pixel en Conversions API.
 *
 * Een event wordt alleen gemeten als de bezoeker "alles accepteren" koos. Het gaat dan twee
 * keer naar Meta: via de pixel in de browser en via de server (Conversions API). Beide
 * krijgen hetzelfde event-ID, zodat Meta ze maar één keer telt.
 */
class MetaPixel
{
    private const SESSION_KEY = 'meta_events';

    public function __construct(private Request $request) {}

    public function pixelId(): ?string
    {
        return config('hhw.meta.pixel_id') ?: null;
    }

    public function enabled(): bool
    {
        return $this->pixelId() !== null;
    }

    /** Heeft de bezoeker toestemming gegeven voor marketingcookies? */
    public function consentGiven(): bool
    {
        return $this->request->cookie(config('hhw.consent_cookie')) === 'all';
    }

    /** Heeft de bezoeker al een keuze gemaakt (dan tonen we de cookiemelding niet meer)? */
    public function consentChosen(): bool
    {
        return in_array($this->request->cookie(config('hhw.consent_cookie')), ['all', 'necessary'], true);
    }

    /**
     * Meet een standaard-event, zoals CompleteRegistration of SubmitApplication.
     * Het browser-event komt op de eerstvolgende pagina die de bezoeker ziet (ook na een redirect).
     *
     * @param  array<string, mixed>  $params  Geen persoonsgegevens: die horen alleen in $email.
     */
    public function track(string $event, array $params = [], ?string $email = null): void
    {
        if (! $this->enabled() || ! $this->consentGiven()) {
            return;
        }

        $params['site'] = Site::current()->domain;
        $eventId = (string) Str::uuid();

        $this->request->session()->push(self::SESSION_KEY, [
            'event' => $event,
            'params' => $params,
            'id' => $eventId,
        ]);

        if (config('hhw.meta.capi_token')) {
            SendMetaConversionEvent::dispatch(
                event: $event,
                eventId: $eventId,
                params: $params,
                sourceUrl: $this->request->fullUrl(),
                userData: array_filter([
                    'em' => $email ? [hash('sha256', Str::lower(trim($email)))] : null,
                    'client_ip_address' => $this->request->ip(),
                    'client_user_agent' => $this->request->userAgent(),
                    'fbp' => $this->request->cookie('_fbp'),
                    'fbc' => $this->request->cookie('_fbc'),
                ]),
            );
        }
    }

    /**
     * De events die de browser nog moet versturen. Haalt ze meteen weg, zodat ze maar één keer gaan.
     *
     * @return list<array{event: string, params: array<string, mixed>, id: string}>
     */
    public function pullBrowserEvents(): array
    {
        if (! $this->request->hasSession()) {
            return [];
        }

        return $this->request->session()->pull(self::SESSION_KEY, []);
    }
}
