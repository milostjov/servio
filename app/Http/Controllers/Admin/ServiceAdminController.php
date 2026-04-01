<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ServiceAdminController extends Controller
{
    public function index(): View
    {
        $this->ensureSuperAdmin();

        $serviceAdmins = User::query()
            ->where('role', UserRole::ServiceAdmin->value)
            ->with('services')
            ->orderBy('name')
            ->get();

        return view('admin.service-admins.index', compact('serviceAdmins'));
    }

    public function create(): View
    {
        $this->ensureSuperAdmin();

        return view('admin.service-admins.create', [
            'serviceAdmin' => new User(),
            'services' => Service::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validateServiceAdmin($request);
        $serviceIds = $validated['service_ids'] ?? [];
        unset($validated['service_ids']);

        $validated['role'] = UserRole::ServiceAdmin;
        $validated['password'] = Hash::make($validated['password']);

        $serviceAdmin = User::query()->create($validated);
        $serviceAdmin->services()->sync($serviceIds);

        return redirect()
            ->route('admin.service-admins.index')
            ->with('success', 'Servisni admin je uspesno kreiran.');
    }

    public function edit(User $serviceAdmin): View
    {
        $this->ensureSuperAdmin();
        $this->ensureServiceAdmin($serviceAdmin);

        return view('admin.service-admins.edit', [
            'serviceAdmin' => $serviceAdmin->load('services'),
            'services' => Service::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $serviceAdmin): RedirectResponse
    {
        $this->ensureSuperAdmin();
        $this->ensureServiceAdmin($serviceAdmin);

        $validated = $this->validateServiceAdmin($request, $serviceAdmin);
        $serviceIds = $validated['service_ids'] ?? [];
        unset($validated['service_ids']);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $serviceAdmin->update($validated);
        $serviceAdmin->services()->sync($serviceIds);

        return redirect()
            ->route('admin.service-admins.index')
            ->with('success', 'Servisni admin je uspesno azuriran.');
    }

    public function destroy(User $serviceAdmin): RedirectResponse
    {
        $this->ensureSuperAdmin();
        $this->ensureServiceAdmin($serviceAdmin);

        if ((int) auth()->id() === (int) $serviceAdmin->id) {
            return redirect()
                ->route('admin.service-admins.index')
                ->withErrors(['service_admin' => 'Ne mozes obrisati trenutno ulogovan servisni admin nalog.']);
        }

        $primaryServices = $serviceAdmin->services()
            ->wherePivot('is_primary', true)
            ->pluck('services.name')
            ->all();

        if ($primaryServices !== []) {
            return redirect()
                ->route('admin.service-admins.index')
                ->withErrors([
                    'service_admin' => 'Ne mozes obrisati servisnog admina koji je primarni kontakt za usluge: '.implode(', ', $primaryServices).'.',
                ]);
        }

        $serviceAdmin->services()->detach();
        $serviceAdmin->delete();

        return redirect()
            ->route('admin.service-admins.index')
            ->with('success', 'Servisni admin je uspesno obrisan.');
    }

    private function validateServiceAdmin(Request $request, ?User $serviceAdmin = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($serviceAdmin?->id)],
            'phone' => ['required', 'string', 'max:64'],
            'password' => [$serviceAdmin ? 'nullable' : 'required', 'string', 'min:8'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:services,id'],
        ]);
    }

    private function ensureSuperAdmin(): void
    {
        if (! auth()->user()?->isAdmin()) {
            throw new HttpException(403, 'Ova akcija je dozvoljena samo super administratoru.');
        }
    }

    private function ensureServiceAdmin(User $user): void
    {
        if (! $user->isServiceAdmin()) {
            throw new HttpException(404);
        }
    }
}