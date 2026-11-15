<?php

namespace App\Http\Controllers\Employer;

use App\Enums\EmploymentType;
use App\Enums\VacancyStatus;
use App\Http\Controllers\Controller;
use App\Models\Sector;
use App\Models\Vacancy;
use App\Services\Geocoder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VacancyController extends Controller
{
    public function index(Request $request): View
    {
        return view('employer.vacancies.index', [
            'company' => $request->user()->company,
            'vacancies' => $request->user()->company->vacancies()->withCount('applications')->latest()->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $company = $request->user()->company;

        return view('employer.vacancies.form', [
            'vacancy' => new Vacancy([
                'sector_id' => $company->sector_id,
                'location' => $company->city,
                'employment_type' => EmploymentType::Fulltime,
                'apply_email' => $company->email,
                'apply_phone' => $company->phone,
            ]),
            'company' => $company,
            'sectors' => Sector::ordered()->get(),
        ]);
    }

    public function store(Request $request, Geocoder $geocoder): RedirectResponse
    {
        $company = $request->user()->company;
        $data = $this->validated($request, $geocoder);
        $publish = $request->input('action') === 'publish';

        $vacancy = $company->vacancies()->make($data);
        $vacancy->status = VacancyStatus::Draft;
        $vacancy->save();

        if ($publish) {
            return $this->publish($vacancy);
        }

        return redirect()->route('employer.vacancies.index')->with('status', 'Vacature opgeslagen als concept.');
    }

    public function edit(Request $request, Vacancy $vacancy): View
    {
        $this->authorizeOwner($request, $vacancy);

        return view('employer.vacancies.form', [
            'vacancy' => $vacancy,
            'company' => $request->user()->company,
            'sectors' => Sector::ordered()->get(),
        ]);
    }

    public function update(Request $request, Vacancy $vacancy, Geocoder $geocoder): RedirectResponse
    {
        $this->authorizeOwner($request, $vacancy);
        $data = $this->validated($request, $geocoder);

        // Een betaalde vacature die online staat mag niet stilletjes de limiet overschrijden.
        $newType = EmploymentType::from($data['employment_type']);
        if ($vacancy->status === VacancyStatus::Published && ! $newType->isFree()
            && $vacancy->employment_type->isFree()
            && ! $vacancy->company->canPublishPaidVacancy($vacancy->id)) {
            return back()->withInput()->withErrors(['employment_type' => 'Met dit soort werk kom je boven de limiet van je pakket. Kies een groter pakket of zet een andere vacature offline.']);
        }

        $vacancy->update($data);

        if ($request->input('action') === 'publish' && $vacancy->status !== VacancyStatus::Published) {
            return $this->publish($vacancy);
        }

        return redirect()->route('employer.vacancies.index')->with('status', 'Vacature bijgewerkt.');
    }

    public function status(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $this->authorizeOwner($request, $vacancy);
        $status = VacancyStatus::from($request->validate(['status' => ['required', Rule::enum(VacancyStatus::class)]])['status']);

        if ($status === VacancyStatus::Published) {
            return $this->publish($vacancy);
        }

        $vacancy->update(['status' => $status]);

        return back()->with('status', $status === VacancyStatus::Closed ? 'Vacature is offline gehaald.' : 'Vacature staat weer in concept.');
    }

    public function destroy(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $this->authorizeOwner($request, $vacancy);
        $vacancy->delete();

        return redirect()->route('employer.vacancies.index')->with('status', 'Vacature verwijderd.');
    }

    private function publish(Vacancy $vacancy): RedirectResponse
    {
        $company = $vacancy->company;

        if ($company->package === null) {
            return redirect()->route('employer.package')
                ->with('status', 'Je vacature staat klaar als concept. Kies een pakket om je bedrijfspagina en vacatures online te zetten. Stages en vrijwilligerswerk zijn bij elk pakket gratis.');
        }

        if (! $vacancy->employment_type->isFree() && ! $company->canPublishPaidVacancy($vacancy->id)) {
            return redirect()->route('employer.vacancies.index')
                ->withErrors(['limit' => "Je pakket {$company->package->label()} staat maximaal {$company->package->limit()} betaalde vacatures tegelijk toe. Haal een vacature offline of kies een groter pakket."]);
        }

        $vacancy->status = VacancyStatus::Published;
        $vacancy->published_at ??= now();
        if ($vacancy->closes_at?->isPast()) {
            $vacancy->closes_at = null;
        }
        $vacancy->save();

        return redirect()->route('employer.vacancies.index')->with('status', 'Je vacature staat online!');
    }

    private function validated(Request $request, Geocoder $geocoder): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'sector_id' => ['required', 'exists:sectors,id'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'hours_min' => ['nullable', 'integer', 'min:1', 'max:60'],
            'hours_max' => ['nullable', 'integer', 'min:1', 'max:60', 'gte:hours_min'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:100000', 'gte:salary_min'],
            'location' => ['required', 'string', 'max:120'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'description' => ['required', 'string', 'max:20000'],
            'apply_email' => ['nullable', 'email', 'max:190'],
            'apply_phone' => ['nullable', 'string', 'max:30'],
            'apply_url' => ['nullable', 'url', 'max:255'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'sector_id' => 'sector',
            'employment_type' => 'soort werk',
            'hours_min' => 'minimaal aantal uren',
            'hours_max' => 'maximaal aantal uren',
            'salary_min' => 'minimum salaris',
            'salary_max' => 'maximum salaris',
            'closes_at' => 'reageren kan tot',
        ]);

        $data['postcode'] = Geocoder::normalize($data['postcode'] ?? null);
        $point = $data['postcode'] ? $geocoder->locate($data['postcode']) : null;
        $company = $request->user()->company;
        $data['latitude'] = $point['lat'] ?? $company->latitude;
        $data['longitude'] = $point['lng'] ?? $company->longitude;

        return $data;
    }

    private function authorizeOwner(Request $request, Vacancy $vacancy): void
    {
        abort_unless($vacancy->company_id === $request->user()->company_id, 404);
    }
}
