<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ParticipationStatus;
use App\Http\Controllers\Controller;
use App\Models\ParticipationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ParticipationController extends Controller
{
    public function index(Request $request): View
    {
        $status = ParticipationStatus::tryFrom((string) $request->query('status'));

        return view('admin.participation', [
            'requests' => ParticipationRequest::query()
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()
                ->paginate(30)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function update(Request $request, ParticipationRequest $participationRequest): RedirectResponse
    {
        $participationRequest->update($request->validate([
            'status' => ['required', Rule::enum(ParticipationStatus::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]));

        return back()->with('status', "Aanvraag van {$participationRequest->name} bijgewerkt.");
    }
}
