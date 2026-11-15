<?php

namespace App\Http\Controllers;

use App\Models\VacancyAlert;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function unsubscribe(string $token): View
    {
        $alert = VacancyAlert::where('token', $token)->first();
        $alert?->delete();

        return view('pages.message', [
            'title' => 'Afgemeld',
            'heading' => $alert ? 'Je vacature-alert staat uit' : 'Deze alert bestaat niet meer',
            'body' => $alert
                ? 'Je ontvangt geen mails meer voor deze alert. Je kunt altijd een nieuwe alert aanzetten op de vacaturepagina.'
                : 'Mogelijk had je je al afgemeld. Je ontvangt geen mails meer voor deze alert.',
        ]);
    }
}
