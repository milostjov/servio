<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduleRule;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SlotController extends Controller
{
    private const DAY_OPTIONS = [
        1 => 'Ponedeljak',
        2 => 'Utorak',
        3 => 'Sreda',
        4 => 'Cetvrtak',
        5 => 'Petak',
        6 => 'Subota',
        0 => 'Nedelja',
    ];

    public function index(): View
    {
        $services = Service::query()
            ->with(['scheduleRules' => fn ($query) => $query->orderBy('day_of_week')])
            ->whereIn('id', $this->accessibleServiceIds())
            ->orderBy('name')
            ->get();

        return view('admin.slots.index', [
            'services' => $services,
            'dayLabels' => self::DAY_OPTIONS,
        ]);
    }

    public function editWeekly(Service $service): View
    {
        $this->authorizeServiceId($service->id);
        $service->load(['scheduleRules' => fn ($query) => $query->orderBy('day_of_week')]);

        return view('admin.slots.weekly', [
            'service' => $service,
            'dayLabels' => self::DAY_OPTIONS,
            'daySettings' => $this->buildDaySettings($service),
        ]);
    }

    public function updateWeekly(Request $request, Service $service): RedirectResponse
    {
        $this->authorizeServiceId($service->id);

        $validated = $request->validate([
            'days' => ['required', 'array'],
            'days.*.is_working_day' => ['nullable', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
            'days.*.capacity' => ['nullable', 'integer', 'min:1'],
        ]);

        $days = Arr::get($validated, 'days', []);

        foreach (array_keys(self::DAY_OPTIONS) as $dayOfWeek) {
            $dayData = $days[$dayOfWeek] ?? [];
            $isWorkingDay = filter_var($dayData['is_working_day'] ?? false, FILTER_VALIDATE_BOOL);

            if (! $isWorkingDay) {
                continue;
            }

            $startTime = $dayData['start_time'] ?? null;
            $endTime = $dayData['end_time'] ?? null;
            $capacity = isset($dayData['capacity']) ? (int) $dayData['capacity'] : null;

            if (! $startTime || ! $endTime || ! $capacity) {
                throw ValidationException::withMessages([
                    "days.$dayOfWeek.start_time" => 'Za radni dan moras uneti pocetak, kraj i kapacitet.',
                ]);
            }

            if ($endTime <= $startTime) {
                throw ValidationException::withMessages([
                    "days.$dayOfWeek.end_time" => 'Kraj radnog vremena mora biti posle pocetka.',
                ]);
            }
        }

        DB::transaction(function () use ($service, $days) {
            foreach (array_keys(self::DAY_OPTIONS) as $dayOfWeek) {
                $dayData = $days[$dayOfWeek] ?? [];
                $isWorkingDay = filter_var($dayData['is_working_day'] ?? false, FILTER_VALIDATE_BOOL);

                if (! $isWorkingDay) {
                    ScheduleRule::query()
                        ->where('service_id', $service->id)
                        ->where('day_of_week', $dayOfWeek)
                        ->delete();

                    continue;
                }

                ScheduleRule::query()->updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'day_of_week' => $dayOfWeek,
                    ],
                    [
                        'start_time' => $dayData['start_time'],
                        'end_time' => $dayData['end_time'],
                        'slot_interval_minutes' => $service->duration_minutes,
                        'capacity' => (int) $dayData['capacity'],
                        'valid_from' => null,
                        'valid_until' => null,
                        'is_active' => true,
                    ],
                );
            }
        });

        return redirect()
            ->route('admin.slots.weekly.edit', $service)
            ->with('success', 'Radna nedelja usluge je uspesno azurirana.');
    }

    private function buildDaySettings(Service $service): array
    {
        $rulesByDay = $service->scheduleRules->keyBy('day_of_week');
        $settings = [];

        foreach (self::DAY_OPTIONS as $dayOfWeek => $label) {
            $rule = $rulesByDay->get($dayOfWeek);
            $settings[$dayOfWeek] = [
                'label' => $label,
                'is_working_day' => (bool) $rule,
                'start_time' => $rule?->start_time ? substr($rule->start_time, 0, 5) : '08:00',
                'end_time' => $rule?->end_time ? substr($rule->end_time, 0, 5) : '16:00',
                'capacity' => $rule?->capacity ?? 4,
            ];
        }

        return $settings;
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

    private function authorizeServiceId(int $serviceId): void
    {
        if (! in_array($serviceId, $this->accessibleServiceIds(), true)) {
            throw new HttpException(403, 'Nemate pristup ovom rasporedu usluge.');
        }
    }
}
