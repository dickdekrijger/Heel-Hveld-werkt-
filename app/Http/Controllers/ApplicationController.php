<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Vacancy;
use App\Notifications\ApplicationReceived;
use App\Notifications\NewApplication;
use App\Support\MetaPixel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function create(Request $request, Vacancy $vacancy): View|RedirectResponse
    {
        abort_unless($vacancy->isLive(), 404);

        if ($vacancy->apply_url) {
            return redirect()->away($vacancy->apply_url);
        }

        return view('vacancies.apply', [
            'vacancy' => $vacancy->load('company'),
            'user' => $request->user(),
        ]);
    }

    public function store(Request $request, Vacancy $vacancy): RedirectResponse
    {
        abort_unless($vacancy->isLive(), 404);

        // Honeypot ingevuld: bewaren als spam (zichtbaar in beheer), niemand mailen.
        if (filled($request->input('website'))) {
            $vacancy->applications()->create([
                'name' => Str::limit((string) $request->input('name', 'Onbekend'), 120, ''),
                'email' => Str::limit((string) $request->input('email', 'spam@onbekend'), 190, ''),
                'motivation' => Str::limit((string) $request->input('motivation'), 2000),
                'is_spam' => true,
            ]);

            return redirect()->route('vacancies.show', $vacancy);
        }

        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'motivation' => ['nullable', 'string', 'max:5000'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'use_profile_cv' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ], [], ['cv' => 'cv', 'consent' => 'toestemming']);

        if ($user && $vacancy->applications()->where('user_id', $user->id)->exists()) {
            return redirect()->route('vacancies.show', $vacancy)->with('status', 'Je hebt al op deze vacature gesolliciteerd.');
        }

        $cvPath = null;
        if ($request->hasFile('cv')) {
            $cvPath = $request->file('cv')->store('applications', 'local');
        } elseif ($user?->cv_path && $request->boolean('use_profile_cv')) {
            $cvPath = $user->cv_path;
        }

        $application = $vacancy->applications()->create([
            'user_id' => $user?->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'motivation' => $data['motivation'] ?? null,
            'cv_path' => $cvPath,
        ]);

        $this->notifyEmployer($application);
        Notification::route('mail', $application->email)->notify(new ApplicationReceived($application));

        app(MetaPixel::class)->track('SubmitApplication', ['content_ids' => [(string) $vacancy->id], 'content_type' => 'vacature'], $application->email);

        return redirect()->route('vacancies.show', $vacancy)
            ->with('status', 'Je sollicitatie is verstuurd! '.$vacancy->company->name.' neemt zelf contact met je op.');
    }

    private function notifyEmployer(Application $application): void
    {
        $company = $application->vacancy->company;
        $recipients = $company->users()->pluck('email')
            ->push($application->vacancy->apply_email)
            ->filter()
            ->unique();

        if ($recipients->isEmpty() && $company->email) {
            $recipients->push($company->email);
        }

        foreach ($recipients as $email) {
            Notification::route('mail', $email)->notify(new NewApplication($application));
        }
    }
}
