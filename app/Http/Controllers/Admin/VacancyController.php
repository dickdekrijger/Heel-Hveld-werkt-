<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VacancyStatus;
use App\Http\Controllers\Controller;
use App\Models\Vacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VacancyController extends Controller
{
    public function index(Request $request): View
    {
        $status = VacancyStatus::tryFrom((string) $request->query('status'));

        return view('admin.vacancies.index', [
            'vacancies' => Vacancy::query()
                ->with('company', 'sector')
                ->withCount('applications')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
                ->latest()
                ->paginate(30)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function update(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(VacancyStatus::class)]]);
        $vacancy->update($data);

        return back()->with('status', "\"{$vacancy->title}\" is nu: {$vacancy->status->label()}.");
    }
}
