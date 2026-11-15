<?php

namespace App\Livewire;

use App\Enums\EmploymentType;
use App\Models\Sector;
use App\Models\Site;
use App\Models\Vacancy;
use App\Services\Geocoder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class VacancySearch extends Component
{
    use WithPagination;

    public const PER_PAGE = 20;

    public const HOUR_BUCKETS = [
        'lt12' => 'Minder dan 12 uur',
        '12-24' => '12–24 uur',
        '24-32' => '24–32 uur',
        '32plus' => '32 uur of meer',
    ];

    #[Url(except: '')]
    public string $q = '';

    #[Url(as: 'soort', except: [])]
    public $types = [];

    #[Url(as: 'uren', except: [])]
    public $hours = [];

    #[Url(as: 'sector', except: [])]
    public $sectors = [];

    #[Url(as: 'sorteer', except: 'nieuwste')]
    public string $sort = 'nieuwste';

    #[Url(except: '')]
    public string $postcode = '';

    #[Url(as: 'vervoer', except: 'fietsen')]
    public string $mode = 'fietsen';

    #[Url(as: 'reistijd', except: 15)]
    public int $maxMinutes = 15;

    #[Url(as: 'kaart', except: false)]
    public bool $showMap = false;

    public ?string $postcodeError = null;

    public function mount(): void
    {
        // Ondersteun ?sector=bouw-infra (enkele waarde) zoals in de links op de homepage.
        $this->sectors = array_values(array_filter((array) $this->sectors));
        $this->types = array_values(array_filter((array) $this->types));
        $this->hours = array_values(array_filter((array) $this->hours));
    }

    public function updated(string $property): void
    {
        if ($property !== 'showMap' && ! str_starts_with($property, 'paginators')) {
            $this->resetPage();
        }

        if (in_array($property, ['postcode'], true)) {
            unset($this->origin);
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['q', 'types', 'hours', 'sectors', 'postcode', 'sort']);
        $this->maxMinutes = 15;
        $this->mode = 'fietsen';
        $this->resetPage();
    }

    /** @return array{lat: float, lng: float}|null */
    #[Computed]
    public function origin(): ?array
    {
        $this->postcodeError = null;

        if (trim($this->postcode) === '') {
            return null;
        }

        if (Geocoder::normalize($this->postcode) === null) {
            $this->postcodeError = 'Vul een geldige postcode in, bijvoorbeeld 3371 AS.';

            return null;
        }

        $point = app(Geocoder::class)->locate($this->postcode);
        if ($point === null) {
            $this->postcodeError = 'Deze postcode konden we niet vinden.';
        }

        return $point;
    }

    /** Basisquery met alle filters behalve het filter waarvoor we facetten tellen. */
    protected function baseQuery(?string $except = null): Builder
    {
        $term = trim($this->q);

        return Vacancy::live()
            ->forSite(Site::current())
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%")
                ->orWhereHas('company', fn (Builder $q) => $q->where('name', 'like', "%{$term}%"))))
            ->when($except !== 'types' && $this->types, fn (Builder $q) => $q->whereIn('employment_type', $this->types))
            ->when($except !== 'sectors' && $this->sectors, fn (Builder $q) => $q->whereHas('sector', fn (Builder $q) => $q->whereIn('slug', $this->sectors)))
            ->when($except !== 'hours' && $this->hours, fn (Builder $q) => $q->where(function (Builder $q) {
                $h = 'COALESCE(hours_max, hours_min)';
                foreach ($this->hours as $bucket) {
                    match ($bucket) {
                        'lt12' => $q->orWhereRaw("{$h} < 12"),
                        '12-24' => $q->orWhereRaw("{$h} >= 12 AND {$h} < 24"),
                        '24-32' => $q->orWhereRaw("{$h} >= 24 AND {$h} < 32"),
                        '32plus' => $q->orWhereRaw("{$h} >= 32"),
                        default => null,
                    };
                }
            }));
    }

    /** Filter op reistijd en bereken afstand per vacature. */
    protected function applyDistance(Collection $vacancies): Collection
    {
        $origin = $this->origin;

        if ($origin === null) {
            return $vacancies;
        }

        return $vacancies
            ->each(function (Vacancy $v) use ($origin) {
                if ($v->latitude === null) {
                    $v->setAttribute('travel_minutes', null);

                    return;
                }
                $km = Geocoder::distanceKm($origin['lat'], $origin['lng'], $v->latitude, $v->longitude);
                $v->setAttribute('distance_km', round($km, 1));
                $v->setAttribute('travel_minutes', Geocoder::travelMinutes($km, $this->mode));
            })
            ->filter(fn (Vacancy $v) => $v->travel_minutes !== null && $v->travel_minutes <= $this->maxMinutes)
            ->values();
    }

    #[Computed]
    public function results(): Collection
    {
        $vacancies = $this->baseQuery()->with('company', 'sector')->get();
        $vacancies = $this->applyDistance($vacancies);

        return match ($this->sort) {
            'salaris' => $vacancies->sortByDesc(fn ($v) => $v->salary_max ?? $v->salary_min ?? -1)->values(),
            'afstand' => $this->origin ? $vacancies->sortBy('travel_minutes')->values() : $vacancies->sortByDesc('published_at')->values(),
            default => $vacancies->sortByDesc('published_at')->values(),
        };
    }

    protected function facet(string $except, callable $key): Collection
    {
        $items = $this->applyDistance($this->baseQuery($except)->with('sector')->get());

        return $items->countBy($key);
    }

    #[Computed]
    public function facets(): array
    {
        $bucket = function (Vacancy $v) {
            $h = $v->hours_max ?? $v->hours_min;

            return match (true) {
                $h === null => 'onbekend',
                $h < 12 => 'lt12',
                $h < 24 => '12-24',
                $h < 32 => '24-32',
                default => '32plus',
            };
        };

        return [
            'types' => $this->facet('types', fn (Vacancy $v) => $v->employment_type->value),
            'hours' => $this->facet('hours', $bucket),
            'sectors' => $this->facet('sectors', fn (Vacancy $v) => $v->sector?->slug),
        ];
    }

    public function render()
    {
        $results = $this->results;
        $page = max(1, (int) $this->getPage());

        $paginator = new LengthAwarePaginator(
            $results->forPage($page, self::PER_PAGE)->values(),
            $results->count(),
            self::PER_PAGE,
            $page,
        );

        $markers = $results->filter(fn ($v) => $v->latitude !== null)->map(fn (Vacancy $v) => [
            'lat' => $v->latitude,
            'lng' => $v->longitude,
            'title' => $v->title,
            'company' => $v->company->name,
            'url' => route('vacancies.show', $v),
        ])->values()->all();

        if ($this->showMap) {
            $this->dispatch('map-markers', markers: $markers);
        }

        return view('livewire.vacancy-search', [
            'vacancies' => $paginator,
            'markers' => $markers,
            'allSectors' => Sector::ordered()->get(),
            'typeOptions' => EmploymentType::cases(),
            'hourOptions' => self::HOUR_BUCKETS,
            'origin' => $this->origin,
            'site' => Site::current(),
        ]);
    }
}
