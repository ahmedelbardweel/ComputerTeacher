<?php

namespace App\Http\Controllers;

use App\Http\Requests\GatewaySettingRequest;
use App\Models\GatewaySetting;
use App\Services\GatewayConnection;
use App\Services\PaymentGateways;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GatewaySettingController extends Controller
{
    public function index(PaymentGateways $gateways): View
    {
        $settings = $gateways->settings();
        $cards = [];
        foreach ($settings as $name => $setting) {
            $cards[$name] = [
                'enabled' => $setting->enabled,
                'mode' => $setting->mode,
                'merchant_id' => $setting->merchant_id,
                'test_saved' => $setting->secretFor('test') !== null,
                'live_saved' => $setting->secretFor('live') !== null,
            ];
        }

        return view('billing.gateways', [
            'cards' => $cards, 'available' => $gateways->available($settings),
            'liveAllowed' => $gateways->liveAllowed(), 'mode' => $gateways->mode($settings),
        ]);
    }

    public function checkConnection(GatewaySettingRequest $request, string $gateway, PaymentGateways $gateways, GatewayConnection $connection): JsonResponse
    {
        $mode = $request->validated('mode');
        $input = $request->validated($mode.'_secret');
        $secret = $input ?? $gateways->settings()[$gateway]->secretFor($mode);
        if (! $secret) {
            throw ValidationException::withMessages(['mode' => 'أدخل المفتاح السري للوضع المختار أولًا.']);
        }

        return response()->json([
            ...$connection->check($gateway, $secret),
            'mode' => PaymentGateways::MODES[$mode],
            'source' => $input === null ? 'المفتاح المحفوظ' : 'المفتاح المُدخل',
        ])->header('Cache-Control', 'no-store');
    }

    public function update(GatewaySettingRequest $request, string $gateway, PaymentGateways $gateways): RedirectResponse
    {
        $label = PaymentGateways::LABELS[$gateway];
        DB::transaction(function () use ($request, $gateway, $gateways, $label): void {
            $setting = GatewaySetting::where('gateway', $gateway)->lockForUpdate()->first() ?? $gateways->defaults($gateway);
            $setting->fill($request->safe()->only(['enabled', 'mode', 'merchant_id']));
            foreach (['test_secret', 'live_secret'] as $key) {
                if ($request->filled($key)) {
                    $setting->setAttribute($key, $request->validated($key));
                }
            }
            if ($setting->enabled && ! $setting->secretFor($setting->mode)) {
                throw ValidationException::withMessages(['mode' => 'أدخل المفتاح السري للوضع المختار قبل تفعيل '.$label.'.']);
            }
            $setting->save();
            $state = $setting->enabled ? 'تفعيل' : 'إيقاف';
            DB::table('account_events')->insert([
                'actor_id' => $request->user()->id, 'user_id' => $request->user()->id,
                'action' => 'حفظ إعدادات '.$label.' · '.$state.' · '.PaymentGateways::MODES[$setting->mode],
            ]);
        });

        return to_route('gateways.index')->with('success', 'حُفظت إعدادات '.$label.'.');
    }
}
