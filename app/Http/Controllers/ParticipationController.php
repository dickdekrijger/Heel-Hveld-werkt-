<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationType;
use App\Models\ParticipationOffer;
use App\Models\ParticipationRequest;
use App\Models\Site;
use App\Notifications\ParticipationOfferReceived;
use App\Notifications\ParticipationRequested;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ParticipationController extends Controller
{
    public function show(): View
    {
        return view('pages.participate', ['types' => ParticipationType::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return back();
        }

        $data = $request->validateWithBag('participation', [
            'type' => ['required', Rule::enum(ParticipationType::class)],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:190'],
            'hours_per_week' => ['nullable', 'string', 'max:40'],
            'interests' => ['nullable', 'string', 'max:3000'],
        ], [
            'phone.required_without' => 'Vul je telefoonnummer of e-mailadres in, zodat de gemeente contact kan opnemen.',
            'email.required_without' => 'Vul je e-mailadres of telefoonnummer in, zodat de gemeente contact kan opnemen.',
        ]);

        $participation = ParticipationRequest::create($data + ['user_id' => $request->user()?->id]);

        Notification::route('mail', Site::current()->municipalityEmail())->notify(new ParticipationRequested($participation));

        return redirect(route('participate').'#aanvragen')
            ->with('participation_sent', 'Bedankt! Je aanvraag is bij de gemeente binnen. Je hoort snel van ons voor een kennismaking.');
    }

    public function contact(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return back();
        }

        $data = $request->validateWithBag('contact', [
            'type' => ['nullable', Rule::enum(ParticipationType::class)],
            'name' => ['required', 'string', 'max:120'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $offer = ParticipationOffer::create($data + [
            'company_id' => $request->user()?->company_id,
        ]);

        Notification::route('mail', Site::current()->municipalityEmail())->notify(new ParticipationOfferReceived($offer));

        return redirect(route('participate').'#aanbieden')
            ->with('contact_sent', 'Bedankt voor je bericht! We zorgen dat het bij de juiste persoon terechtkomt.');
    }
}
