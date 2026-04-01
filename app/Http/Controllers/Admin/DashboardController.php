<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\ScheduleRule;
use App\Models\Service;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $serviceIds = $this->accessibleServiceIds();

        return view('admin.dashboard', [
            'serviceCount' => Service::query()->whereIn('id', $serviceIds)->count(),
            'scheduleRuleCount' => ScheduleRule::query()->whereIn('service_id', $serviceIds)->count(),
            'bookingCount' => Booking::query()->whereIn('service_id', $serviceIds)->count(),
            'awaitingPaymentCount' => Booking::query()
                ->whereIn('service_id', $serviceIds)
                ->where('status', BookingStatus::AwaitingPayment)
                ->count(),
            'paidCount' => Payment::query()
                ->whereHas('booking', fn ($query) => $query->whereIn('service_id', $serviceIds))
                ->where('status', PaymentStatus::Paid)
                ->count(),
        ]);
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
}
