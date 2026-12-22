<?php

namespace Database\Seeders;

use App\Models\MessageSetting;
use Illuminate\Database\Seeder;

class MessageSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(MessageSetting::LABELS) as $service) {
            $setting = MessageSetting::forService($service);
            if (! $setting->exists && $setting->enabled) {
                $setting->save();
            }
        }
    }
}
