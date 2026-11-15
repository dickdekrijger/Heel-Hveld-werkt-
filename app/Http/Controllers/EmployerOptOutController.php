<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\CompanyCrm;
use Illuminate\View\View;

class EmployerOptOutController extends Controller
{
    public function __invoke(int $company, CompanyCrm $crm): View
    {
        $company = Company::withoutGlobalScopes()->findOrFail($company);
        if (! $company->mail_refused_at) {
            $crm->refuseMail($company);
        }

        return view('pages.message', [
            'title' => 'Afgemeld',
            'heading' => 'Je bent afgemeld',
            'body' => "We sturen {$company->name} geen mails meer over dit platform. Toch interesse? Je bent altijd welkom om je aan te melden.",
        ]);
    }
}
