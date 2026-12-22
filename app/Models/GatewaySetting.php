<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['gateway', 'mode', 'enabled', 'merchant_id'])]
#[Hidden(['test_secret', 'live_secret'])]
class GatewaySetting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'test_secret' => 'encrypted', 'live_secret' => 'encrypted'];
    }

    public function secretFor(string $mode): ?string
    {
        if (! in_array($mode, ['test', 'live'], true)) {
            return null;
        }
        $secret = $this->getAttribute($mode.'_secret') ?? config("services.{$this->gateway}.secret");

        return is_string($secret) && str_starts_with($secret, "sk_{$mode}_") && strlen($secret) > strlen("sk_{$mode}_") ? $secret : null;
    }
}
