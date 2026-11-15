<?php

namespace App\Http\Controllers\Employer;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CvDatabaseController extends Controller
{
    public function index(Request $request): View
    {
        $company = $request->user()->company;
        $term = $request->string('q')->trim()->value();

        return view('employer.cvs', [
            'company' => $company,
            'term' => $term,
            'candidates' => $company->hasCvDatabase()
                ? $this->searchable()
                    ->when($term, fn ($q) => $q->where(fn ($q) => $q
                        ->where('headline', 'like', "%{$term}%")
                        ->orWhere('about', 'like', "%{$term}%")
                        ->orWhere('city', 'like', "%{$term}%")))
                    ->latest('updated_at')
                    ->paginate(20)
                    ->withQueryString()
                : null,
        ]);
    }

    public function download(Request $request, User $user): StreamedResponse
    {
        abort_unless($request->user()->company->hasCvDatabase(), 403);
        abort_unless($this->searchable()->whereKey($user->id)->exists(), 404);
        abort_unless(Storage::disk('local')->exists($user->cv_path), 404);

        return Storage::disk('local')->download($user->cv_path, 'cv-'.str($user->name)->slug().'.'.pathinfo($user->cv_path, PATHINFO_EXTENSION));
    }

    private function searchable()
    {
        return User::query()
            ->where('role', Role::Candidate)
            ->where('cv_searchable', true)
            ->whereNotNull('cv_path');
    }
}
