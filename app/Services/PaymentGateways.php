<?php

namespace App\Services;

use App\Models\GatewaySetting;
use App\Models\Invoice;
use Illuminate\Validation\ValidationException;

class PaymentGateways
{
    public const LABELS = ['tap' => 'تاب (Tap)', 'moyasar' => 'ميسّر (Moyasar)'];

    public const MODES = ['test' => 'تجريبي', 'live' => 'فعلي'];

    /** @return array<string,GatewaySetting> */
    public function settings(): array
    {
        $stored = GatewaySetting::all()->keyBy('gateway');
        $settings = [];
        foreach (self::LABELS as $name => $label) {
            $settings[$name] = $stored->get($name) ?? $this->defaults($name);
        }

        return $settings;
    }

    public function defaults(string $name): GatewaySetting
    {
        $setting = new GatewaySetting([
            'gateway' => $name, 'mode' => config('services.payments.mode'),
            'merchant_id' => $name === 'tap' ? config('services.tap.merchant_id') : null,
        ]);
        $setting->enabled = $setting->secretFor($setting->mode) !== null;

        return $setting;
    }

    /** A checkout must never offer a test alternative to a live charge. */
    public function mode(?array $settings = null): string
    {
        $enabled = array_filter($settings ?? $this->settings(), fn (GatewaySetting $setting) => $setting->enabled);
        if (! $enabled) {
            return config('services.payments.mode') === 'live' ? 'live' : 'test';
        }
        foreach ($enabled as $setting) {
            if ($setting->mode === 'live') {
                return 'live';
            }
        }

        return 'test';
    }

    public function liveAllowed(): bool
    {
        return app()->isProduction() && str_starts_with(config('app.url'), 'https://');
    }

    public function available(?array $settings = null): array
    {
        $settings ??= $this->settings();
        $mode = $this->mode($settings);
        if ($mode === 'live' && ! $this->liveAllowed()) {
            return [];
        }

        return array_filter(self::LABELS, fn (string $name) => $settings[$name]->enabled &&
            $settings[$name]->mode === $mode && $settings[$name]->secretFor($mode) !== null, ARRAY_FILTER_USE_KEY);
    }

    public function forInvoice(Invoice $invoice, bool $verifyOnly = false): PaymentGateway
    {
        $settings = $this->settings();
        $setting = $settings[$invoice->gateway] ?? null;
        $secret = $setting?->secretFor($invoice->mode);
        // A disabled gateway can still confirm charges already initiated in its original mode.
        if (! $secret || ($invoice->mode === 'live' && ! $this->liveAllowed()) ||
            ($verifyOnly ? ! $invoice->provider_id :
                ($invoice->mode !== $this->mode($settings) || ! isset($this->available($settings)[$invoice->gateway])))) {
            throw ValidationException::withMessages(['payment' => 'بوابة الدفع غير مهيأة لهذا الطلب.']);
        }

        return match ($invoice->gateway) {
            'tap' => new Tap($secret, $setting->merchant_id),
            'moyasar' => new Moyasar($secret),
        };
    }
}
