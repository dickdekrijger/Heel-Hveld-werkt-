<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use App\Support\MetaPixel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'cv_searchable' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'postcode' => $data['postcode'] ?? null,
            'password' => $data['password'],
            'role' => Role::Candidate,
            'cv_path' => $request->file('cv')?->store('cvs', 'local'),
            'cv_searchable' => $request->boolean('cv_searchable'),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        app(MetaPixel::class)->track('CompleteRegistration', ['content_name' => 'werkzoekende'], $user->email);

        return redirect()->intended(route('account.dashboard'))
            ->with('status', 'Welkom bij '.Site::current()->name.', '.$user->firstName().'!');
    }
}
