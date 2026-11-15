<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationType;
use App\Models\ContactMessage;
use App\Models\ParticipationRequest;
use App\Notifications\ContactMessageReceived;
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

        $participation = ParticipationRequest::create($data);

        Notification::route('mail', config('hhw.municipality_email'))->notify(new ParticipationRequested($participation));

        return redirect(route('participate').'#aanvragen')
            ->with('participation_sent', 'Bedankt! Je aanvraag is bij de gemeente binnen. Je hoort snel van ons voor een kennismaking.');
    }

    public function contact(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return back();
        }

        $data = $request->validateWithBag('contact', [
            'source' => ['nullable', Rule::in(['contact', 'aanbod', 'werkgever'])],
            'name' => ['required', 'string', 'max:120'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $message = ContactMessage::create($data + ['source' => $data['source'] ?? 'contact']);

        Notification::route('mail', config('hhw.contact.email'))->notify(new ContactMessageReceived($message));

        return redirect(url()->previous().'#aanbieden')
            ->with('contact_sent', 'Bedankt voor je bericht! We zorgen dat het bij de juiste persoon terechtkomt.');
    }
}
