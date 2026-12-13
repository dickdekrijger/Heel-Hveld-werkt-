<?php

namespace App\Http\Controllers;

use App\Models\Vacancy;
use App\Support\MetaPixel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VacancyController extends Controller
{
    public function index(): View
    {
        return view('vacancies.index');
    }

    public function show(Request $request, Vacancy $vacancy): View
    {
        $vacancy->load('company', 'sector');
        $user = $request->user();
        $isOwner = $user && ($user->isAdmin() || $user->company_id === $vacancy->company_id);

        abort_unless($vacancy->isLive() || $isOwner, 404);

        if ($vacancy->isLive() && ! $isOwner) {
            $vacancy->increment('views');
            app(MetaPixel::class)->track('ViewContent', ['content_ids' => [(string) $vacancy->id], 'content_type' => 'vacature']);
        }

        return view('vacancies.show', [
            'vacancy' => $vacancy,
            'isPreview' => ! $vacancy->isLive(),
            'isSaved' => $user ? $user->savedVacancies()->whereKey($vacancy->id)->exists() : false,
            'hasApplied' => $user ? $vacancy->applications()->where('user_id', $user->id)->exists() : false,
            'more' => $vacancy->company->liveVacancies()->whereKeyNot($vacancy->id)->latest('published_at')->take(3)->get(),
        ]);
    }

    public function toggleSave(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $result = $request->user()->savedVacancies()->toggle($vacancy->id);

        return back()->with('status', $result['attached'] ? 'Vacature bewaard in je account.' : 'Vacature niet meer bewaard.');
    }
}
