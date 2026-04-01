<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\BlockedPeriod;
use App\Models\Booking;
use App\Models\ScheduleRule;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class VirtualSlotService
{
    public function listAvailableSlots(Service $service, int $daysAhead = 14): Collection
    {
        $service->loadMissing(['scheduleRules', 'blockedPeriods']);

        $rules = $this->activeRules($service);

        if ($rules->isEmpty()) {
            return collect();
        }

        $from = now()->startOfDay();
        $until = now()->copy()->addDays($daysAhead)->endOfDay();
        $bookings = $this->activeBookings($service, $from, $until);
        $blockedPeriods = $this->activeBlockedPeriods($service, $from, $until);
        $slots = collect();

        for ($date = $from->copy(); $date->lte($until); $date->addDay()) {
            $dailyRules = $rules->filter(fn (ScheduleRule $rule) => $this->ruleAppliesToDate($rule, $date));

            foreach ($dailyRules as $rule) {
                $slots = $slots->merge($this->buildSlotsForRule($service, $rule, $date, $bookings, $blockedPeriods));
            }
        }

        return $slots
            ->sortBy('starts_at')
            ->values();
    }

    public function resolveSlot(Service $service, Carbon $startsAt): ?array
    {
        $service->loadMissing(['scheduleRules', 'blockedPeriods']);
        $rules = $this->activeRules($service);

        foreach ($rules as $rule) {
            if (! $this->ruleAppliesToDate($rule, $startsAt)) {
                continue;
            }

            $candidate = $startsAt->copy()->seconds(0);
            $ruleStart = Carbon::parse($startsAt->toDateString().' '.$rule->start_time);
            $ruleEnd = Carbon::parse($startsAt->toDateString().' '.$rule->end_time);
            $slotEnd = $candidate->copy()->addMinutes($service->duration_minutes);

            if ($candidate->lt($ruleStart) || $slotEnd->gt($ruleEnd)) {
                continue;
            }

            $diffMinutes = $ruleStart->diffInMinutes($candidate);

            if ($rule->slot_interval_minutes > 0 && $diffMinutes % $rule->slot_interval_minutes !== 0) {
                continue;
            }

            if ($this->isBlocked($service, $candidate, $slotEnd)) {
                continue;
            }

            return [
                'schedule_rule_id' => $rule->id,
                'starts_at' => $candidate,
                'ends_at' => $slotEnd,
                'capacity' => $rule->capacity,
            ];
        }

        return null;
    }

    public function activeBookingCount(Service $service, Carbon $startsAt, Carbon $endsAt): int
    {
        return (int) Booking::query()
            ->where('service_id', $service->id)
            ->whereNotIn('status', [
                BookingStatus::Draft->value,
                BookingStatus::Expired->value,
                BookingStatus::Canceled->value,
            ])
            ->where('scheduled_at', '<', $endsAt)
            ->where('scheduled_until', '>', $startsAt)
            ->where(function ($query) {
                $query->where('status', '!=', BookingStatus::AwaitingPayment->value)
                    ->orWhereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->sum('quantity');
    }

    public function isBlocked(Service $service, Carbon $startsAt, Carbon $endsAt): bool
    {
        return BlockedPeriod::query()
            ->where('is_active', true)
            ->where(function ($query) use ($service) {
                $query->whereNull('service_id')
                    ->orWhere('service_id', $service->id);
            })
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }

    private function buildSlotsForRule(Service $service, ScheduleRule $rule, Carbon $date, Collection $bookings, Collection $blockedPeriods): Collection
    {
        $slots = collect();
        $cursor = Carbon::parse($date->toDateString().' '.$rule->start_time);
        $ruleEnd = Carbon::parse($date->toDateString().' '.$rule->end_time);

        while ($cursor->copy()->addMinutes($service->duration_minutes)->lte($ruleEnd)) {
            if ($cursor->lt(now())) {
                $cursor->addMinutes($rule->slot_interval_minutes);
                continue;
            }

            $slotEnd = $cursor->copy()->addMinutes($service->duration_minutes);

            if ($this->overlapsBlockedPeriod($blockedPeriods, $cursor, $slotEnd)) {
                $cursor->addMinutes($rule->slot_interval_minutes);
                continue;
            }

            $bookedCount = $bookings->filter(function (Booking $booking) use ($cursor, $slotEnd) {
                if ($booking->status === BookingStatus::AwaitingPayment && $booking->expires_at && $booking->expires_at->isPast()) {
                    return false;
                }

                return $booking->scheduled_at
                    && $booking->scheduled_until
                    && $booking->scheduled_at->lt($slotEnd)
                    && $booking->scheduled_until->gt($cursor);
            })->sum(fn (Booking $booking) => max(1, (int) $booking->quantity));

            if ($bookedCount < $rule->capacity) {
                $slots->push([
                    'schedule_rule_id' => $rule->id,
                    'starts_at' => $cursor->copy(),
                    'ends_at' => $slotEnd,
                    'capacity' => $rule->capacity,
                    'booked_count' => $bookedCount,
                    'remaining_capacity' => $rule->capacity - $bookedCount,
                ]);
            }

            $cursor->addMinutes($rule->slot_interval_minutes);
        }

        return $slots;
    }

    private function activeRules(Service $service): Collection
    {
        return $service->scheduleRules
            ->where('is_active', true)
            ->sortBy(fn (ScheduleRule $rule) => sprintf('%d-%s', $rule->day_of_week, $rule->start_time))
            ->values();
    }

    private function activeBookings(Service $service, Carbon $from, Carbon $until): Collection
    {
        return Booking::query()
            ->where('service_id', $service->id)
            ->whereNotIn('status', [
                BookingStatus::Draft->value,
                BookingStatus::Expired->value,
                BookingStatus::Canceled->value,
            ])
            ->where('scheduled_at', '<', $until)
            ->where('scheduled_until', '>', $from)
            ->get();
    }

    private function activeBlockedPeriods(Service $service, Carbon $from, Carbon $until): Collection
    {
        return BlockedPeriod::query()
            ->where('is_active', true)
            ->where(function ($query) use ($service) {
                $query->whereNull('service_id')
                    ->orWhere('service_id', $service->id);
            })
            ->where('starts_at', '<', $until)
            ->where('ends_at', '>', $from)
            ->get();
    }

    private function overlapsBlockedPeriod(Collection $blockedPeriods, Carbon $startsAt, Carbon $endsAt): bool
    {
        return $blockedPeriods->contains(fn (BlockedPeriod $blockedPeriod) => $blockedPeriod->starts_at->lt($endsAt) && $blockedPeriod->ends_at->gt($startsAt));
    }

    private function ruleAppliesToDate(ScheduleRule $rule, Carbon $date): bool
    {
        if (! $rule->is_active) {
            return false;
        }

        if ((int) $date->dayOfWeek !== $rule->day_of_week) {
            return false;
        }

        if ($rule->valid_from && $date->lt($rule->valid_from)) {
            return false;
        }

        if ($rule->valid_until && $date->gt($rule->valid_until)) {
            return false;
        }

        return true;
    }
}
