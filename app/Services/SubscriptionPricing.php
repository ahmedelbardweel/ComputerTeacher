<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionPricing
{
    public static function minor(string $amount): int
    {
        [$whole,$fraction] = array_pad(explode('.', $amount), 2, '');

        return 100 * (int) $whole + (int) str_pad($fraction, 2, '0');
    }

    public function tax(): array
    {
        return json_decode(DB::table('billing_preferences')->where('id', 1)->value('tax') ?? '{}', true);
    }

    public function quote(int $amount, int $plan, string $mode, ?string $coupon = null, bool $reserve = false, bool $promotions = true): array
    {
        $discount = 0;
        $best = null;
        $coupon = strtoupper(trim((string) $coupon));
        if ($promotions && $amount > 0) {
            $query = DB::table('promotions')->where('enabled', true)
                ->where('starts_on', '<=', today()->toDateString())->where('ends_on', '>=', today()->toDateString())
                ->where(fn ($q) => $q->whereNull('plan_id')->orWhere('plan_id', $plan))
                ->where(fn ($q) => $q->whereNull('code')->orWhere('code', $coupon))->orderBy('id');
            if ($reserve) {
                $query->lockForUpdate();
            }
            $validCode = false;
            foreach ($query->get() as $offer) {
                if ($offer->usage_limit && Invoice::where('promotion_id', $offer->id)->where('mode', $mode)
                    ->where(fn ($q) => $q->where('status', 'paid')->orWhere(fn ($q) => $q->where('status', 'pending')
                        ->where(fn ($q) => $q->whereNotNull('provider_id')->orWhere('pay_before', '>', now()))))
                    ->count() >= $offer->usage_limit) {
                    continue;
                }
                $saving = $offer->type === 'percent' ? intdiv($amount * $offer->value + 5000, 10000) : $offer->value;
                if ($saving <= 0 || $amount - $saving < 100) {
                    continue;
                }
                if ($offer->code !== null) {
                    $validCode = true;
                }
                if ($saving > $discount) {
                    $best = $offer;
                    $discount = $saving;
                }
            }
            if ($coupon !== '' && ! $validCode) {
                throw ValidationException::withMessages(['coupon' => 'الكوبون غير متاح لهذه الباقة أو انتهى أو لا يترك ريالًا واحدًا على الأقل.']);
            }
        }
        $net = $amount - $discount;
        $profile = $this->tax();
        $rate = ($profile['enabled'] ?? false) && $net > 0 ? (int) $profile['rate'] : 0;
        $included = ($profile['method'] ?? 'inclusive') === 'inclusive';
        $divisor = 10000 + ($included ? $rate : 0);
        $tax = intdiv($net * $rate + intdiv($divisor, 2), $divisor);
        $total = $net + ($included ? 0 : $tax);

        return [
            'subtotal' => $amount, 'discount' => $discount, 'offer' => $best?->name, 'code' => $best?->code,
            'promotion_id' => $best?->id, 'tax' => $tax, 'total' => $total, 'base' => $total - $tax,
            'seller' => $profile, 'rate' => $rate,
        ];
    }
}
