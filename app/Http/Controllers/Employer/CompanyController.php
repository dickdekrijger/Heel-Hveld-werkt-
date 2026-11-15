<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Sector;
use App\Services\Geocoder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function edit(Request $request): View
    {
        return view('employer.company', [
            'company' => $request->user()->company,
            'sectors' => Sector::ordered()->get(),
        ]);
    }

    public function update(Request $request, Geocoder $geocoder): RedirectResponse
    {
        $company = $request->user()->company;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'kvk_number' => ['nullable', 'digits:8'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:190'],
            'address' => ['nullable', 'string', 'max:190'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:120'],
            'about' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ], [], ['sector_id' => 'sector', 'kvk_number' => 'KvK-nummer']);

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }
        unset($data['logo']);

        $data['postcode'] = Geocoder::normalize($data['postcode'] ?? null) ?? ($data['postcode'] ?? null);
        if ($data['postcode'] !== $company->postcode || $company->latitude === null) {
            if ($point = $geocoder->locate($data['postcode'])) {
                $data['latitude'] = $point['lat'];
                $data['longitude'] = $point['lng'];
            }
        }

        $company->update($data);

        // Vacatures zonder eigen postcode volgen de bedrijfslocatie.
        if (isset($data['latitude'])) {
            $company->vacancies()->whereNull('postcode')->update([
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
            ]);
        }

        return back()->with('status', 'Je bedrijfspagina is bijgewerkt.');
    }
}
