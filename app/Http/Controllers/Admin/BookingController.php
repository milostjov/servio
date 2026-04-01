<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Service;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(): View
    {
        $bookings = Booking::query()
            ->with(['service', 'slot', 'payments'])
            ->whereIn('service_id', $this->accessibleServiceIds())
            ->latest()
            ->get();

        return view('admin.bookings.index', compact('bookings'));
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
