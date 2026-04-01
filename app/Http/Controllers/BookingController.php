<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\SlotSource;
use App\Enums\SlotStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\City;
use App\Models\Municipality;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Slot;
use App\Models\Street;
use App\Services\IpsPaymentService;
use App\Services\VirtualSlotService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    public function __construct(
        private readonly IpsPaymentService $ipsPaymentService,
        private readonly VirtualSlotService $virtualSlotService,
    ) {
    }

    public function index(): View
    {
        $services = Service::query()
            ->with(['paymentRecipient', 'admins'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('booking.index', compact('services'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $service = Service::query()
            ->with(['paymentRecipient', 'admins', 'scheduleRules'])
            ->where('is_active', true)
            ->find($request->integer('service'));

        if (! $service) {
            return redirect()
                ->route('booking.index')
                ->withErrors(['service' => 'Izaberi aktivnu uslugu za rezervaciju.']);
        }

        $availabilityDaysAhead = max(14, config('booking.availability_days_ahead', 60));
        $slots = $this->virtualSlotService->listAvailableSlots($service, $availabilityDaysAhead);
        $cities = City::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $defaultCityId = City::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->value('id')
            ?? $cities->first()?->id;
        $selectedCityId = old('city_id', $defaultCityId);
        $municipalities = $selectedCityId
            ? Municipality::query()->where('city_id', $selectedCityId)->where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('booking.create', compact('service', 'slots', 'cities', 'municipalities', 'defaultCityId', 'selectedCityId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'scheduled_at' => ['required', 'date'],
            'quantity' => ['required', 'integer', 'min:1'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'city_id' => ['required', 'exists:cities,id'],
            'municipality_id' => ['required', 'exists:municipalities,id'],
            'street_id' => ['required', 'exists:streets,id'],
            'customer_street' => ['required', 'string', 'max:255'],
            'customer_street_number' => ['required', 'string', 'max:32'],
            'customer_apartment_number' => ['nullable', 'string', 'max:32'],
            'customer_note' => ['nullable', 'string'],
            'company_name' => ['nullable', 'max:0'],
            'form_rendered_at' => ['required', 'integer'],
        ]);

        $this->ensureHumanSubmission($validated);

        $city = City::query()->where('is_active', true)->findOrFail($validated['city_id']);
        $municipality = Municipality::query()
            ->where('city_id', $city->id)
            ->where('is_active', true)
            ->findOrFail($validated['municipality_id']);
        $street = Street::query()
            ->where('municipality_id', $municipality->id)
            ->where('is_active', true)
            ->findOrFail($validated['street_id']);

        try {
            $booking = DB::transaction(function () use ($validated, $city, $municipality, $street) {
                $service = Service::query()
                    ->with(['paymentRecipient', 'scheduleRules'])
                    ->where('is_active', true)
                    ->findOrFail($validated['service_id']);

                $startsAt = Carbon::parse($validated['scheduled_at']);
                $resolvedSlot = $this->virtualSlotService->resolveSlot($service, $startsAt);

                if (! $resolvedSlot || $startsAt->isPast()) {
                    return null;
                }

                $quantity = (int) $validated['quantity'];
                $bookedCount = $this->virtualSlotService->activeBookingCount(
                    $service,
                    $resolvedSlot['starts_at'],
                    $resolvedSlot['ends_at'],
                );

                if (($bookedCount + $quantity) > $resolvedSlot['capacity']) {
                    return null;
                }

                $expiryHours = (int) ($service->booking_expiry_hours ?: max(1, (int) ceil(config('booking.booking_expiry_minutes', 30) / 60)));
                $expiresAt = now()->addHours(max(1, $expiryHours));

                $slot = Slot::query()->firstOrNew([
                    'service_id' => $service->id,
                    'starts_at' => $resolvedSlot['starts_at'],
                ]);
                $slot->ends_at = $resolvedSlot['ends_at'];
                $slot->capacity = $resolvedSlot['capacity'];
                $slot->reserved_count = $bookedCount + $quantity;
                $slot->status = ($bookedCount + $quantity) >= $resolvedSlot['capacity'] ? SlotStatus::Full : SlotStatus::Available;
                $slot->source = SlotSource::Generated;
                $slot->notes = 'Automatski generisan iz schedule rule.';
                $slot->save();

                $booking = Booking::query()->create([
                    'booking_number' => $this->generateBookingNumber($service),
                    'service_id' => $service->id,
                    'slot_id' => $slot->id,
                    'scheduled_at' => $resolvedSlot['starts_at'],
                    'scheduled_until' => $resolvedSlot['ends_at'],
                    'city_id' => $city->id,
                    'municipality_id' => $municipality->id,
                    'street_id' => $street->id,
                    'quantity' => $quantity,
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_city' => $city->name,
                    'customer_municipality' => $municipality->name,
                    'customer_street' => $street->name_lat ?: $street->name,
                    'customer_street_number' => $validated['customer_street_number'],
                    'customer_apartment_number' => $validated['customer_apartment_number'] ?? null,
                    'customer_note' => $validated['customer_note'] ?? null,
                    'status' => BookingStatus::AwaitingPayment,
                    'price_amount' => $service->price_amount * $quantity,
                    'currency' => $service->currency,
                    'expires_at' => $expiresAt,
                ]);

                $paymentReference = $this->generatePaymentReference();
                $paymentData = $this->ipsPaymentService->buildPaymentData($booking, $paymentReference, $expiresAt);

                Payment::query()->create([
                    'booking_id' => $booking->id,
                    ...$paymentData,
                ]);

                BookingStatusHistory::query()->create([
                    'booking_id' => $booking->id,
                    'from_status' => null,
                    'to_status' => BookingStatus::AwaitingPayment,
                    'reason' => 'Javna rezervacija kreirana kroz booking flow.',
                    'metadata' => [
                        'slot_id' => $slot->id,
                        'service_id' => $service->id,
                        'payment_reference' => $paymentReference,
                        'quantity' => $quantity,
                        'scheduled_at' => $resolvedSlot['starts_at']->toIso8601String(),
                    ],
                ]);

                return $booking;
            });
        } catch (RuntimeException $exception) {
            return back()->withErrors(['service_id' => $exception->getMessage()])->withInput();
        }

        if (! $booking) {
            return back()
                ->withErrors(['scheduled_at' => 'Izabrani termin ili kolicina vise nisu dostupni.'])
                ->withInput();
        }

        return redirect()->route('booking.show', $booking);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['service.paymentRecipient', 'service.admins', 'slot', 'payments', 'city', 'municipality', 'street']);

        $payment = $booking->payments->first();
        $ipsPayload = $payment?->ips_payload_data ?? [];
        $ipsValidation = null;

        if ($payment && ! empty($ipsPayload['qr_string'])) {
            $ipsValidation = $this->ipsPaymentService->validateQrString($ipsPayload['qr_string']);
        }

        return view('booking.show', compact('booking', 'payment', 'ipsPayload', 'ipsValidation'));
    }

    public function pdf(Booking $booking): Response
    {
        $booking->load(['service.paymentRecipient', 'service.admins', 'payments', 'city', 'municipality', 'street']);

        $payment = $booking->payments->firstOrFail();
        $ipsPayload = $payment->ips_payload_data;
        $qrString = $ipsPayload['qr_string'] ?? null;
        $qrSvgDataUri = $qrString
            ? 'data:image/svg+xml;base64,'.base64_encode($this->ipsPaymentService->renderSvg($qrString))
            : null;
        $contactAdmin = $booking->service?->primaryAdmin();

        $pdf = Pdf::loadView('booking.pdf', [
            'booking' => $booking,
            'payment' => $payment,
            'ipsPayload' => $ipsPayload,
            'qrSvgDataUri' => $qrSvgDataUri,
            'contactAdmin' => $contactAdmin,
        ])->setPaper('a4');

        return $pdf->download($booking->booking_number.'-instrukcije-za-placanje.pdf');
    }

    public function qrSvg(Booking $booking): Response
    {
        $payment = $booking->payments()->oldest()->firstOrFail();
        $qrString = $payment->ips_payload_data['qr_string'] ?? null;

        abort_if(! $qrString, 404);

        return response($this->ipsPaymentService->renderSvg($qrString), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'inline; filename="'.$booking->booking_number.'.svg"',
        ]);
    }

    public function qrPng(Booking $booking): Response
    {
        $payment = $booking->payments()->oldest()->firstOrFail();
        $qrString = $payment->ips_payload_data['qr_string'] ?? null;

        abort_if(! $qrString, 404);

        return response($this->ipsPaymentService->renderPng($qrString), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="'.$booking->booking_number.'.png"',
        ]);
    }

    private function ensureHumanSubmission(array $validated): void
    {
        if (! empty($validated['company_name'] ?? null)) {
            throw ValidationException::withMessages([
                'customer_name' => 'Rezervacija nije prihvacena. Pokusaj ponovo.',
            ]);
        }

        $renderedAt = Carbon::createFromTimestamp((int) $validated['form_rendered_at']);

        if ($renderedAt->diffInSeconds(now(), false) < 3) {
            throw ValidationException::withMessages([
                'customer_name' => 'Forma je poslata previse brzo. Sacekaj trenutak i pokusaj ponovo.',
            ]);
        }
    }

    private function generateBookingNumber(Service $service): string
    {
        $prefix = $service->booking_prefix ?: 'SV';

        do {
            $bookingNumber = $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Booking::query()->where('booking_number', $bookingNumber)->exists());

        return $bookingNumber;
    }

    private function generatePaymentReference(): string
    {
        do {
            $reference = 'IPS-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Payment::query()->where('reference', $reference)->exists());

        return $reference;
    }
}