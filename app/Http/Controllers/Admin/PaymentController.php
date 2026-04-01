<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\BookingStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $payments = Payment::query()
            ->with(['booking.service', 'booking.slot'])
            ->whereHas('booking', fn ($bookingQuery) => $bookingQuery->whereIn('service_id', $this->accessibleServiceIds()))
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('reference', 'like', "%{$query}%")
                        ->orWhere('reference_number', 'like', "%{$query}%")
                        ->orWhere('purpose', 'like', "%{$query}%")
                        ->orWhereHas('booking', function ($bookingQuery) use ($query) {
                            $bookingQuery->where('booking_number', 'like', "%{$query}%")
                                ->orWhere('customer_name', 'like', "%{$query}%")
                                ->orWhere('customer_email', 'like', "%{$query}%");
                        });
                });
            })
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest()
            ->get();

        return view('admin.payments.index', [
            'payments' => $payments,
            'pendingCount' => $payments->filter(fn (Payment $payment) => $payment->status === PaymentStatus::Pending)->count(),
            'paidCount' => $payments->filter(fn (Payment $payment) => $payment->status === PaymentStatus::Paid)->count(),
            'query' => $query,
            'status' => $status,
        ]);
    }

    public function confirm(Payment $payment): RedirectResponse
    {
        $this->authorizePayment($payment);

        if ($payment->status === PaymentStatus::Paid) {
            return redirect()
                ->route('admin.payments.index')
                ->with('success', 'Payment je vec oznacen kao placen.');
        }

        DB::transaction(function () use ($payment) {
            $payment->refresh();
            $payment->status = PaymentStatus::Paid;
            $payment->paid_at = now();
            $payment->save();

            $booking = $payment->booking()->lockForUpdate()->firstOrFail();
            $previousStatus = $booking->status;
            $booking->status = BookingStatus::Paid;
            $booking->paid_at = now();
            $booking->save();

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->id,
                'from_status' => $previousStatus,
                'to_status' => BookingStatus::Paid,
                'changed_by_user_id' => auth()->id(),
                'reason' => 'Rucna potvrda payment zapisa iz admin panela.',
                'metadata' => [
                    'payment_id' => $payment->id,
                    'payment_reference' => $payment->reference,
                ],
            ]);
        });

        return redirect()
            ->route('admin.payments.index')
            ->with('success', 'Payment je uspesno potvrdjen kao placen.');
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

    private function authorizePayment(Payment $payment): void
    {
        $serviceId = $payment->booking?->service_id ?? $payment->booking()->value('service_id');

        if (! in_array($serviceId, $this->accessibleServiceIds(), true)) {
            throw new HttpException(403, 'Nemate pristup ovom payment zapisu.');
        }
    }
}