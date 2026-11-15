<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Auth\EmployerRegistrationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\Employer;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ParticipationController;
use App\Http\Controllers\VacancyController;
use Illuminate\Support\Facades\Route;

// Publieke pagina's
Route::get('/', HomeController::class)->name('home');
Route::view('/over-ons', 'pages.about')->name('about');
Route::view('/werkgevers/pakketten', 'pages.packages')->name('packages');
Route::view('/privacy', 'pages.privacy')->name('privacy');

Route::get('/vacatures', [VacancyController::class, 'index'])->name('vacancies.index');
Route::get('/vacatures/{vacancy}', [VacancyController::class, 'show'])->name('vacancies.show');
Route::get('/vacatures/{vacancy}/solliciteren', [ApplicationController::class, 'create'])->name('applications.create');
Route::post('/vacatures/{vacancy}/solliciteren', [ApplicationController::class, 'store'])
    ->middleware('throttle:10,1')->name('applications.store');
Route::post('/vacatures/{vacancy}/bewaren', [VacancyController::class, 'toggleSave'])
    ->middleware('auth')->name('vacancies.save');

Route::get('/bedrijven', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/bedrijven/{company}', [CompanyController::class, 'show'])->name('companies.show');
Route::post('/bedrijven/{company}/volgen', [CompanyController::class, 'toggleFollow'])
    ->middleware('auth')->name('companies.follow');

Route::get('/meedoen', [ParticipationController::class, 'show'])->name('participate');
Route::post('/meedoen/aanvraag', [ParticipationController::class, 'store'])
    ->middleware('throttle:5,1')->name('participate.store');
Route::post('/contact', [ParticipationController::class, 'contact'])
    ->middleware('throttle:5,1')->name('contact.store');

Route::get('/alerts/afmelden/{token}', [AlertController::class, 'unsubscribe'])->name('alerts.unsubscribe');

// Inloggen en registreren
Route::middleware('guest')->group(function () {
    Route::get('/inloggen', [LoginController::class, 'create'])->name('login');
    Route::post('/inloggen', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/registreren', [RegisterController::class, 'create'])->name('register');
    Route::post('/registreren', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/werkgevers/inloggen', [LoginController::class, 'createEmployer'])->name('employer.login');
    Route::post('/werkgevers/inloggen', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/werkgevers/registreren', [EmployerRegistrationController::class, 'create'])->name('employer.register');
    Route::post('/werkgevers/registreren', [EmployerRegistrationController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/wachtwoord-vergeten', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/wachtwoord-vergeten', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/wachtwoord-resetten/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/wachtwoord-resetten', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::post('/uitloggen', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Werkzoekenden
Route::middleware(['auth', 'role:candidate'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', Account\DashboardController::class)->name('dashboard');
    Route::get('/profiel', [Account\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profiel', [Account\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/wachtwoord', [Account\ProfileController::class, 'password'])->name('password');
    Route::get('/cv', [Account\ProfileController::class, 'cv'])->name('cv');
    Route::delete('/cv', [Account\ProfileController::class, 'deleteCv'])->name('cv.delete');
    Route::delete('/', [Account\ProfileController::class, 'destroy'])->name('destroy');
});

// Werkgeversportaal
Route::middleware(['auth', 'role:employer'])->prefix('werkgevers')->name('employer.')->group(function () {
    Route::get('/dashboard', Employer\DashboardController::class)->name('dashboard');
    Route::get('/bedrijf', [Employer\CompanyController::class, 'edit'])->name('company');
    Route::put('/bedrijf', [Employer\CompanyController::class, 'update'])->name('company.update');
    Route::get('/pakket', [Employer\PackageController::class, 'edit'])->name('package');
    Route::put('/pakket', [Employer\PackageController::class, 'update'])->name('package.update');

    Route::resource('vacatures', Employer\VacancyController::class)
        ->parameters(['vacatures' => 'vacancy'])
        ->except('show')
        ->names('vacancies');
    Route::patch('/vacatures/{vacancy}/status', [Employer\VacancyController::class, 'status'])->name('vacancies.status');

    Route::get('/sollicitaties', [Employer\ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/sollicitaties/{application}', [Employer\ApplicationController::class, 'show'])->name('applications.show');
    Route::patch('/sollicitaties/{application}', [Employer\ApplicationController::class, 'update'])->name('applications.update');
    Route::get('/sollicitaties/{application}/cv', [Employer\ApplicationController::class, 'cv'])->name('applications.cv');

    Route::get('/cv-database', [Employer\CvDatabaseController::class, 'index'])->name('cvs.index');
    Route::get('/cv-database/{user}', [Employer\CvDatabaseController::class, 'download'])->name('cvs.download');
});

// Beheer (gemeente / MUSTANG)
Route::middleware(['auth', 'role:admin'])->prefix('beheer')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/bedrijven', [Admin\CompanyController::class, 'index'])->name('companies.index');
    Route::get('/bedrijven/{company:id}', [Admin\CompanyController::class, 'edit'])->name('companies.edit');
    Route::put('/bedrijven/{company:id}', [Admin\CompanyController::class, 'update'])->name('companies.update');
    Route::get('/vacatures', [Admin\VacancyController::class, 'index'])->name('vacancies.index');
    Route::patch('/vacatures/{vacancy:id}', [Admin\VacancyController::class, 'update'])->name('vacancies.update');
    Route::get('/meedoen', [Admin\ParticipationController::class, 'index'])->name('participation.index');
    Route::patch('/meedoen/{participationRequest}', [Admin\ParticipationController::class, 'update'])->name('participation.update');
    Route::get('/berichten', [Admin\MessageController::class, 'index'])->name('messages.index');
    Route::patch('/berichten/{contactMessage}', [Admin\MessageController::class, 'update'])->name('messages.update');
});
