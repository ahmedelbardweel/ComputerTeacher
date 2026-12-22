<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['service', 'enabled', 'login', 'sender_email', 'sender_name'])]
#[Hidden(['secret'])]
class MessageSetting extends Model
{
    use HasFactory;

    public const LABELS = ['brevo' => 'البريد الإلكتروني', 'taqnyat' => 'رسائل الجوال'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'secret' => 'encrypted'];
    }

    public static function forService(string $service): self
    {
        $setting = self::where('service', $service)->first();
        if ($setting) {
            return $setting;
        }
        $setting = new self(['service' => $service, 'enabled' => false]);
        if ($service === 'taqnyat') {
            $setting->sender_name = config('services.taqnyat.sender');
            $setting->enabled = filled($setting->sender_name) && filled($setting->credential());
        } else {
            $setting->sender_name = 'معلم الحاسب';
            if (config('mail.mailers.smtp.host') === 'smtp-relay.brevo.com') {
                $setting->login = config('mail.mailers.smtp.username');
                $setting->sender_email = config('mail.from.address');
                $setting->sender_name = config('mail.from.name');
                $setting->enabled = config('mail.default') === 'smtp' && filled($setting->credential());
            }
        }

        return $setting;
    }

    public function credential(): ?string
    {
        return $this->secret ?? match ($this->service) {
            'taqnyat' => config('services.taqnyat.token'),
            'brevo' => config('mail.mailers.smtp.host') === 'smtp-relay.brevo.com' ? config('mail.mailers.smtp.password') : null,
        };
    }

    public static function mailStatus(): string
    {
        $setting = self::forService('brevo');
        if (! $setting->exists) {
            return config('mail.default');
        }

        return $setting->enabled ? 'brevo' : 'disabled';
    }
}
