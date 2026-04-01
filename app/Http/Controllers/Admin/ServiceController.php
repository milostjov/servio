<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\PaymentRecipient;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = $this->serviceQuery()
            ->with(['paymentRecipient', 'admins'])
            ->latest()
            ->get();

        return view('admin.services.index', compact('services'));
    }

    public function create(): View
    {
        $this->ensureSuperAdmin();

        return view('admin.services.create', [
            'service' => new Service(),
            'paymentRecipients' => PaymentRecipient::query()->where('is_active', true)->orderBy('name')->get(),
            'serviceAdmins' => $this->serviceAdmins(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validateService($request);
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);
        $serviceSyncData = $this->extractServiceAdminSyncData($validated);

        $service = Service::query()->create($validated);
        $service->admins()->sync($serviceSyncData);

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Usluga je uspesno kreirana.');
    }

    public function edit(Service $service): View
    {
        $this->ensureSuperAdmin();

        return view('admin.services.edit', [
            'service' => $service->load('admins'),
            'paymentRecipients' => PaymentRecipient::query()->where('is_active', true)->orderBy('name')->get(),
            'serviceAdmins' => $this->serviceAdmins(),
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validateService($request, $service);
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);
        $serviceSyncData = $this->extractServiceAdminSyncData($validated);

        $service->update($validated);
        $service->admins()->sync($serviceSyncData);

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Usluga je uspesno azurirana.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $service->delete();

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Usluga je uspesno obrisana.');
    }

    private function validateService(Request $request, ?Service $service = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('services', 'slug')->ignore($service?->id),
            ],
            'booking_prefix' => ['nullable', 'string', 'max:16', 'regex:/^[A-Za-z0-9_-]+$/'],
            'booking_expiry_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'payment_recipient_id' => ['nullable', 'exists:payment_recipients,id'],
            'service_admin_ids' => ['nullable', 'array'],
            'service_admin_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', UserRole::ServiceAdmin->value)),
            ],
            'primary_service_admin_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string'],
            'price_amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'buffer_before_minutes' => ['required', 'integer', 'min:0'],
            'buffer_after_minutes' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['booking_prefix'] = isset($validated['booking_prefix']) && $validated['booking_prefix'] !== ''
            ? strtoupper(trim($validated['booking_prefix']))
            : null;
        $validated['currency'] = strtoupper($validated['currency']);
        $validated['is_active'] = $request->boolean('is_active');

        $selectedAdminIds = collect($validated['service_admin_ids'] ?? [])->map(fn ($id) => (int) $id)->values();
        $primaryAdminId = $validated['primary_service_admin_id'] ?? null;

        if ($primaryAdminId !== null && ! $selectedAdminIds->contains((int) $primaryAdminId)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'primary_service_admin_id' => 'Primarni servisni admin mora biti izabran medju administratorima usluge.',
            ]);
        }

        if ($primaryAdminId === null && $selectedAdminIds->count() === 1) {
            $validated['primary_service_admin_id'] = $selectedAdminIds->first();
        }

        return $validated;
    }

    private function extractServiceAdminSyncData(array &$validated): array
    {
        $adminIds = collect($validated['service_admin_ids'] ?? [])->map(fn ($id) => (int) $id)->values();
        $primaryAdminId = isset($validated['primary_service_admin_id']) ? (int) $validated['primary_service_admin_id'] : null;

        unset($validated['service_admin_ids'], $validated['primary_service_admin_id']);

        return $adminIds
            ->mapWithKeys(fn (int $adminId) => [
                $adminId => ['is_primary' => $primaryAdminId === $adminId],
            ])
            ->all();
    }

    private function serviceQuery()
    {
        $query = Service::query();
        $user = auth()->user();

        if ($user && $user->isServiceAdmin()) {
            $query->whereHas('admins', fn ($adminQuery) => $adminQuery->where('users.id', $user->id));
        }

        return $query;
    }

    private function serviceAdmins()
    {
        return User::query()
            ->where('role', UserRole::ServiceAdmin->value)
            ->orderBy('name')
            ->get();
    }

    private function ensureSuperAdmin(): void
    {
        if (! auth()->user()?->isAdmin()) {
            throw new HttpException(403, 'Ova akcija je dozvoljena samo super administratoru.');
        }
    }
}
