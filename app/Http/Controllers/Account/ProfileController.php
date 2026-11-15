<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:160'],
            'about' => ['nullable', 'string', 'max:3000'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        if ($request->hasFile('cv')) {
            if ($user->cv_path && ! $user->applications()->where('cv_path', $user->cv_path)->exists()) {
                Storage::disk('local')->delete($user->cv_path);
            }
            $data['cv_path'] = $request->file('cv')->store('cvs', 'local');
        }
        unset($data['cv']);

        $data['cv_searchable'] = $request->boolean('cv_searchable');
        $user->update($data);

        return back()->with('status', 'Je profiel is bijgewerkt.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('status', 'Je wachtwoord is gewijzigd.');
    }

    public function cv(Request $request): StreamedResponse
    {
        $path = $request->user()->cv_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'cv-'.str($request->user()->name)->slug().'.'.pathinfo($path, PATHINFO_EXTENSION));
    }

    public function deleteCv(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->cv_path && ! $user->applications()->where('cv_path', $user->cv_path)->exists()) {
            Storage::disk('local')->delete($user->cv_path);
        }
        $user->update(['cv_path' => null, 'cv_searchable' => false]);

        return back()->with('status', 'Je cv is verwijderd.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('delete', ['password' => ['required', 'current_password']]);
        $user = $request->user();

        Auth::logout();
        if ($user->cv_path) {
            Storage::disk('local')->delete($user->cv_path);
        }
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Je account is verwijderd.');
    }
}
