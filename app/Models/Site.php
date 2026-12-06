<?php

namespace App\Models;

use App\Support\BrandPalette;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Eén "Heel … Werkt"-site per gemeente. Alles wat publiek is (bedrijven, vacatures,
 * alerts, meedoen) hoort bij een site; de huisstijl en teksten zijn per site in te stellen.
 */
class Site extends Model
{
    use HasFactory;

    public const DEFAULT_COLOR = '#d20929';

    /** Teksten met hun standaardwaarde. Leeg laten = standaard. */
    public const TEXTS = [
        'home_eyebrow' => ['Home: label boven de kop', 'Voor en door {gemeente}'],
        'home_heading' => ['Home: kop', 'Werk vinden, dicht bij huis'],
        'home_intro' => ['Home: tekst onder de kop', 'Alle banen, bijbanen, stages en vrijwilligerswerk uit {ons_plaats} op één plek.'],
        'partners_intro' => ['Wie staan erachter: intro', 'Drie partijen dragen het initiatief, samen met {het_hele_plaats}.'],
        'about_mission' => ['Over ons: missie', '{gemeente} zit vol vakmensen, doeners en denkers. {site} zorgt dat dat talent hier aan de slag kan, bij het bedrijf om de hoek, de vereniging in de buurt of de zorg in {het_plaats}.'],
        'footer_text' => ['Footer: tekst onder het logo', 'Het vacatureplatform van en voor {gemeente}. Lokaal werk, lokale bedrijven, dichtbij huis.'],
        'footer_collaboration' => ['Footer: samenwerking (na de sitenaam)', 'is een samenwerking van de Gemeente {gemeente} en MUSTANG B.V.'],
    ];

    public const PHOTOS = [
        'home_top' => 'Home: bovenaan',
        'home_stats' => 'Home: cijferband',
        'home_employers' => 'Home: voor werkgevers',
        'about' => 'Over ons',
        'participate' => 'Meedoen',
    ];

    public const PLACE_KINDS = ['dorp' => 'Dorp', 'stad' => 'Stad', 'gemeente' => 'Gemeente', 'eiland' => 'Eiland', 'regio' => 'Regio'];

    protected $fillable = [
        'name', 'domain', 'municipality', 'province', 'place_kind', 'gtm_id', 'email', 'mail_from',
        'phone', 'street', 'postcode', 'city', 'walk_in_hours', 'municipality_contact', 'brand_color',
        'logo_path', 'favicon_path', 'coat_of_arms_path', 'photos', 'texts', 'partners',
        'jortt_tradename', 'jortt_tradename_id', 'is_active', 'claimable_pages',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'texts' => 'array',
            'partners' => 'array',
            'is_active' => 'boolean',
            'claimable_pages' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Site $site) {
            $site->domain = Str::of($site->domain)->lower()->replaceMatches('#^https?://#', '')->replaceMatches('#^www\.#', '')->rtrim('/')->value();
        });
    }

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class);
    }

    /** De site die bij het huidige verzoek hoort, of de standaardsite. */
    public static function current(): self
    {
        return app()->bound('site') ? app('site') : static::default();
    }

    public static function default(): self
    {
        return once(fn () => static::where('domain', config('hhw.default_domain'))->first()
            ?? static::orderBy('id')->first()
            ?? static::createDefault());
    }

    public static function forHost(string $host): ?self
    {
        $host = Str::of($host)->lower()->replaceMatches('#^www\.#', '')->value();

        return static::where('domain', $host)->where('is_active', true)->first();
    }

    protected static function createDefault(): self
    {
        return static::create([
            'name' => 'Heel Hardinxveld Werkt',
            'domain' => config('hhw.default_domain'),
            'municipality' => 'Hardinxveld-Giessendam',
            'province' => 'Zuid-Holland',
            'place_kind' => 'dorp',
            'email' => config('hhw.contact.email'),
            'phone' => config('hhw.contact.phone'),
            'street' => config('hhw.contact.street'),
            'postcode' => '3371 AS',
            'city' => 'Hardinxveld-Giessendam',
            'walk_in_hours' => config('hhw.contact.walk_in'),
            'municipality_contact' => config('hhw.municipality_email'),
            'partners' => static::defaultPartners('Hardinxveld-Giessendam'),
        ]);
    }

    public static function defaultPartners(string $municipality): array
    {
        return [
            ['name' => "Gemeente {$municipality}", 'role' => 'Lokale partner', 'description' => 'Ondersteunt het platform en verbindt het met lokale voorzieningen, van werkplein tot vrijwilligerscentrale.', 'website' => null, 'logo' => null, 'in_footer' => true, 'footer_name' => null],
            ['name' => 'Mustang BV', 'role' => 'Founding partner', 'description' => 'Bouwt en onderhoudt het platform en zorgt dat vacatures snel en zichtbaar online staan.', 'website' => 'https://www.mustang.dev', 'logo' => 'images/partners/mustang.png', 'in_footer' => true, 'footer_name' => 'MUSTANG B.V.'],
            ['name' => 'Lokale ondernemers', 'role' => 'Dragende partners', 'description' => 'Van bakker tot scheepsbouwer: de bedrijven uit het dorp plaatsen de vacatures en nemen dorpsgenoten aan.', 'website' => null, 'logo' => null, 'in_footer' => false, 'footer_name' => null],
        ];
    }

    /** Tekst met site-specifieke invulling van {gemeente}, {site}, {ons_plaats} enz. */
    public function text(string $key): string
    {
        $value = trim((string) ($this->texts[$key] ?? '')) ?: (self::TEXTS[$key][1] ?? '');

        return $this->fillPlaceholders($value);
    }

    public function defaultText(string $key): string
    {
        return $this->fillPlaceholders(self::TEXTS[$key][1] ?? '');
    }

    public function fillPlaceholders(string $value): string
    {
        $kind = $this->place_kind ?: 'dorp';
        $article = in_array($kind, ['regio', 'stad', 'gemeente'], true) ? 'de' : 'het';
        $possessive = $article === 'de' ? 'onze' : 'ons';

        return strtr($value, [
            '{gemeente}' => $this->municipality,
            '{site}' => $this->name,
            '{ons_plaats}' => "{$possessive} {$kind}",
            '{het_plaats}' => "{$article} {$kind}",
            '{het_hele_plaats}' => "{$article} hele {$kind}",
            '{plaats}' => $kind,
        ]);
    }

    /** "dorpsgenoten", "stadsgenoten" … */
    public function residentsWord(): string
    {
        return match ($this->place_kind) {
            'stad' => 'stadsgenoten',
            'eiland' => 'eilandgenoten',
            'dorp' => 'dorpsgenoten',
            default => 'inwoners',
        };
    }

    /** "het dorp", "de stad" … */
    public function thePlace(): string
    {
        return $this->fillPlaceholders('{het_plaats}');
    }

    public function ourPlace(): string
    {
        return $this->fillPlaceholders('{ons_plaats}');
    }

    public function url(string $path = '/'): string
    {
        $scheme = app()->isProduction() ? 'https' : request()->getScheme();

        return $scheme.'://'.$this->domain.'/'.ltrim($path, '/');
    }

    public function asset(?string $path, string $fallback): string
    {
        if (! $path) {
            return asset($fallback);
        }

        return str_starts_with($path, 'images/') ? asset($path) : Storage::disk('public')->url($path);
    }

    public function logoUrl(): string
    {
        return $this->asset($this->logo_path, 'images/logo.png');
    }

    public function faviconUrl(): string
    {
        return $this->asset($this->favicon_path, 'favicon.svg');
    }

    public function coatOfArmsUrl(): ?string
    {
        return $this->coat_of_arms_path ? $this->asset($this->coat_of_arms_path, '') : null;
    }

    public function photoUrl(string $key): ?string
    {
        $path = $this->photos[$key] ?? null;

        return $path ? $this->asset($path, '') : null;
    }

    public function brandColor(): string
    {
        return $this->brand_color ?: self::DEFAULT_COLOR;
    }

    /** CSS-variabelen die de Tailwind-merkkleuren voor deze site overschrijven. */
    public function brandCss(): string
    {
        return BrandPalette::css($this->brandColor());
    }

    /** @return list<array{name: string, role: ?string, description: ?string, website: ?string, logo_url: ?string, in_footer: bool, footer_name: string}> */
    public function partnerList(): array
    {
        return collect($this->partners ?: static::defaultPartners($this->municipality))
            ->map(fn (array $p) => [
                'name' => $p['name'] ?? '',
                'role' => $p['role'] ?? null,
                'description' => $p['description'] ?? null,
                'website' => $p['website'] ?? null,
                'logo_url' => ! empty($p['logo']) ? $this->asset($p['logo'], '') : null,
                'mail_logo_url' => ! empty($p['mail_logo']) ? $this->asset($p['mail_logo'], '') : null,
                'in_footer' => (bool) ($p['in_footer'] ?? false),
                'footer_name' => ($p['footer_name'] ?? null) ?: ($p['name'] ?? ''),
            ])
            ->filter(fn ($p) => $p['name'] !== '')
            ->values()
            ->all();
    }

    public function contactEmail(): string
    {
        return $this->email ?: config('hhw.contact.email');
    }

    public function mailFromAddress(): string
    {
        return $this->mail_from ?: config('mail.from.address');
    }

    public function municipalityEmail(): string
    {
        return filter_var($this->municipality_contact, FILTER_VALIDATE_EMAIL) ? $this->municipality_contact : $this->contactEmail();
    }

    public function phoneHref(): ?string
    {
        if (! $this->phone) {
            return null;
        }
        $digits = preg_replace('/[^0-9+]/', '', $this->phone);

        return str_starts_with($digits, '0') ? '+31'.substr($digits, 1) : $digits;
    }
}
