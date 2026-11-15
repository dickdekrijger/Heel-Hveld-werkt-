<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Notifications\ApplicationStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $company = $request->user()->company;
        $status = ApplicationStatus::tryFrom((string) $request->query('status'));
        $vacancyId = $request->integer('vacature') ?: null;

        return view('employer.applications.index', [
            'applications' => Application::query()
                ->whereHas('vacancy', fn ($q) => $q->where('company_id', $company->id))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($vacancyId, fn ($q) => $q->where('vacancy_id', $vacancyId))
                ->with('vacancy')
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'vacancies' => $company->vacancies()->orderBy('title')->get(['id', 'title']),
            'status' => $status,
            'vacancyId' => $vacancyId,
        ]);
    }

    public function show(Request $request, Application $application): View
    {
        $this->authorizeOwner($request, $application);

        if ($application->status === ApplicationStatus::New) {
            $application->update(['status' => ApplicationStatus::Viewed]);
        }

        return view('employer.applications.show', ['application' => $application->load('vacancy', 'user')]);
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $this->authorizeOwner($request, $application);

        $data = $request->validate([
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'notify' => ['nullable', 'boolean'],
        ]);

        $application->update(['status' => $data['status']]);

        if ($request->boolean('notify') && in_array($application->status, [ApplicationStatus::Invited, ApplicationStatus::Rejected, ApplicationStatus::Hired], true)) {
            Notification::route('mail', $application->email)->notify(new ApplicationStatusChanged($application));
        }

        return back()->with('status', 'Status bijgewerkt naar "'.$application->status->label().'".');
    }

    public function cv(Request $request, Application $application): StreamedResponse
    {
        $this->authorizeOwner($request, $application);
        abort_unless($application->cv_path && Storage::disk('local')->exists($application->cv_path), 404);

        return Storage::disk('local')->download(
            $application->cv_path,
            'cv-'.str($application->name)->slug().'.'.pathinfo($application->cv_path, PATHINFO_EXTENSION)
        );
    }

    private function authorizeOwner(Request $request, Application $application): void
    {
        abort_unless($application->vacancy->company_id === $request->user()->company_id, 404);
    }
}
