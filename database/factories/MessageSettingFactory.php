<?php

namespace Database\Factories;

use App\Models\MessageSetting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<MessageSetting> */
class MessageSettingFactory extends Factory
{
    public function definition(): array
    {
        return ['service' => 'brevo', 'enabled' => false, 'login' => 'sample@smtp-brevo.com', 'sender_email' => 'sender@example.org',
            'sender_name' => 'معلم الحاسب', 'secret' => Str::random(48)];
    }

    public function sms(): static
    {
        return $this->state(['service' => 'taqnyat', 'sender_name' => 'SCHOOL', 'login' => null, 'sender_email' => null]);
    }
}
