<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentRecipient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentRecipientController extends Controller
{
    public function index(): View
    {
        $this->ensureSuperAdmin();

        $paymentRecipients = PaymentRecipient::query()->latest()->get();

        return view('admin.payment-recipients.index', compact('paymentRecipients'));
    }

    public function create(): View
    {
        $this->ensureSuperAdmin();

        return view('admin.payment-recipients.create', [
            'paymentRecipient' => new PaymentRecipient(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validatePaymentRecipient($request);
        $this->syncDefaultFlag($validated['is_default']);

        PaymentRecipient::query()->create($validated);

        return redirect()->route('admin.payment-recipients.index')->with('success', 'Primalac uplate je uspesno kreiran.');
    }

    public function edit(PaymentRecipient $paymentRecipient): View
    {
        $this->ensureSuperAdmin();

        return view('admin.payment-recipients.edit', compact('paymentRecipient'));
    }

    public function update(Request $request, PaymentRecipient $paymentRecipient): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $validated = $this->validatePaymentRecipient($request);
        $this->syncDefaultFlag($validated['is_default'], $paymentRecipient->id);

        $paymentRecipient->update($validated);

        return redirect()->route('admin.payment-recipients.index')->with('success', 'Primalac uplate je uspesno azuriran.');
    }

    public function destroy(PaymentRecipient $paymentRecipient): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $paymentRecipient->delete();

        return redirect()->route('admin.payment-recipients.index')->with('success', 'Primalac uplate je uspesno obrisan.');
    }

    private function validatePaymentRecipient(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:64'],
            'payment_code' => ['required', 'string', 'max:8'],
            'currency' => ['required', 'string', 'size:3'],
            'purpose_prefix' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! PaymentRecipient::isValidAccountNumber($validated['account_number'])) {
            throw ValidationException::withMessages([
                'account_number' => 'Broj racuna mora biti validan u formatu 105-860-68 ili 105000000000086068.',
            ]);
        }

        $validated['account_number'] = PaymentRecipient::formatDisplayAccountNumber($validated['account_number']);
        $validated['currency'] = strtoupper($validated['currency']);
        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    private function syncDefaultFlag(bool $isDefault, ?int $ignoreId = null): void
    {
        if (! $isDefault) {
            return;
        }

        $query = PaymentRecipient::query()->where('is_default', true);

        if ($ignoreId) {
            $query->whereKeyNot($ignoreId);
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