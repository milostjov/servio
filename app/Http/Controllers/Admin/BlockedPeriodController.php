<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedPeriod;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BlockedPeriodController extends Controller
{
    public function index(): View
    {
        $blockedPeriods = BlockedPeriod::query()
            ->with('service')
            ->where(function ($query) {
                $query->whereNull('service_id')
                    ->orWhereIn('service_id', $this->accessibleServiceIds());
            })
            ->orderBy('starts_at')
            ->get();

        return view('admin.blocked-periods.index', compact('blockedPeriods'));
    }

    public function create(): View
    {
        return view('admin.blocked-periods.create', [
            'blockedPeriod' => new BlockedPeriod(),
            'services' => $this->accessibleServices(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBlockedPeriod($request);

        BlockedPeriod::query()->create($validated);

        return redirect()
            ->route('admin.blocked-periods.index')
            ->with('success', 'Blokirani period je uspesno kreiran.');
    }

    public function edit(BlockedPeriod $blockedPeriod): View
    {
        $this->authorizeBlockedPeriod($blockedPeriod);

        return view('admin.blocked-periods.edit', [
            'blockedPeriod' => $blockedPeriod,
            'services' => $this->accessibleServices(),
        ]);
    }

    public function update(Request $request, BlockedPeriod $blockedPeriod): RedirectResponse
    {
        $this->authorizeBlockedPeriod($blockedPeriod);

        $validated = $this->validateBlockedPeriod($request);

        $blockedPeriod->update($validated);

        return redirect()
            ->route('admin.blocked-periods.index')
            ->with('success', 'Blokirani period je uspesno azuriran.');
    }

    public function destroy(BlockedPeriod $blockedPeriod): RedirectResponse
    {
        $this->authorizeBlockedPeriod($blockedPeriod);

        $blockedPeriod->delete();

        return redirect()
            ->route('admin.blocked-periods.index')
            ->with('success', 'Blokirani period je uspesno obrisan.');
    }

    private function validateBlockedPeriod(Request $request): array
    {
        $validated = $request->validate([
            'service_id' => ['nullable', Rule::in($this->accessibleServiceIds())],
            'name' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'is_all_day' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_all_day'] = $request->boolean('is_all_day');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['starts_at'] = Carbon::parse($validated['starts_at']);
        $validated['ends_at'] = Carbon::parse($validated['ends_at']);

        if ($validated['is_all_day']) {
            $validated['starts_at'] = $validated['starts_at']->copy()->startOfDay();
            $validated['ends_at'] = $validated['ends_at']->copy()->endOfDay();
        }

        if ($validated['ends_at']->lte($validated['starts_at'])) {
            throw ValidationException::withMessages([
                'ends_at' => 'Kraj blokade mora biti posle pocetka blokade.',
            ]);
        }

        return $validated;
    }

    private function accessibleServices()
    {
        return Service::query()
            ->whereIn('id', $this->accessibleServiceIds())
            ->orderBy('name')
            ->get();
    }

    private function accessibleServiceIds(): array
    {
        $user = auth()->user();

        if ($user?->isAdmin()) {
            return Service::query()->pluck('id')->all();
        }

        if ($user?->isServiceAdmin()) {
            return $user->services()->pluck('services.id')->all();
        }

        return [];
    }

    private function authorizeBlockedPeriod(BlockedPeriod $blockedPeriod): void
    {
        if ($blockedPeriod->service_id === null && ! auth()->user()?->isAdmin()) {
            throw new HttpException(403, 'Samo super administrator moze da menja globalne blokade.');
        }

        if ($blockedPeriod->service_id !== null && ! in_array($blockedPeriod->service_id, $this->accessibleServiceIds(), true)) {
            throw new HttpException(403, 'Nemate pristup ovom blokiranom periodu.');
        }
    }
}
