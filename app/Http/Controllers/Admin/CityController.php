<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CityController extends Controller
{
    public function index(): View
    {
        $this->ensureSuperAdmin();

        $cities = City::query()->withCount('municipalities')->latest()->get();

        return view('admin.cities.index', compact('cities'));
    }

    public function create(): View
    {
        $this->ensureSuperAdmin();

        return view('admin.cities.create', ['city' => new City()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validateCity($request);

        DB::transaction(function () use ($validated) {
            $this->syncDefaultCityFlag($validated['is_default']);
            City::query()->create($validated);
        });

        return redirect()->route('admin.cities.index')->with('success', 'Grad je uspesno kreiran.');
    }

    public function edit(City $city): View
    {
        $this->ensureSuperAdmin();

        return view('admin.cities.edit', compact('city'));
    }

    public function update(Request $request, City $city): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validateCity($request, $city);

        DB::transaction(function () use ($city, $validated) {
            $this->syncDefaultCityFlag($validated['is_default'], $city->id);
            $city->update($validated);
        });

        return redirect()->route('admin.cities.index')->with('success', 'Grad je uspesno azuriran.');
    }

    public function destroy(City $city): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $city->delete();

        return redirect()->route('admin.cities.index')->with('success', 'Grad je uspesno obrisan.');
    }

    private function validateCity(Request $request, ?City $city = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255', Rule::unique('cities', 'code')->ignore($city?->id)],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_default'] = $request->boolean('is_default');

        if ($validated['is_default']) {
            $validated['is_active'] = true;
        }

        return $validated;
    }

    private function syncDefaultCityFlag(bool $shouldBeDefault, ?int $ignoreCityId = null): void
    {
        if (! $shouldBeDefault) {
            return;
        }

        $query = City::query()->where('is_default', true);

        if ($ignoreCityId) {
            $query->whereKeyNot($ignoreCityId);
        }

        $query->update(['is_default' => false]);
    }

    private function ensureSuperAdmin(): void
    {
        if (! auth()->user()?->isAdmin()) {
            throw new HttpException(403, 'Ova akcija je dozvoljena samo super administratoru.');
        }
    }
}
