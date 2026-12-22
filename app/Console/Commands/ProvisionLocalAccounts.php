<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

#[Signature('platform:local-accounts')]
#[Description('إنشاء حسابات الأدوار الثلاثة لقاعدة محلية فارغة')]
class ProvisionLocalAccounts extends Command
{
    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            return self::FAILURE;
        }

        return Cache::lock('create-first-owner', 30)->block(5, function (): int {
            $disk = Storage::disk('local');
            $file = 'platform-logins.txt';
            if (User::exists() || $disk->exists($file)) {
                $this->error('توجد حسابات أو بيانات دخول سابقة. لم يتم تعديلها.');

                return self::FAILURE;
            }

            DB::transaction(function () use ($disk, $file): void {
                $lines = ['http://127.0.0.1:8000/login', 'حسابات محلية فقط. غيّر كلمات المرور ثم احذف هذا الملف.'];
                foreach (Role::cases() as $role) {
                    $email = $role->value.'@example.test';
                    $password = Str::random(20);
                    $user = new User(['name' => $role->label(), 'email' => $email, 'password' => $password]);
                    $user->role = $role;
                    $user->save();
                    $lines[] = '';
                    $lines[] = $role->label();
                    $lines[] = $email;
                    $lines[] = $password;
                }
                if (! $disk->put($file, implode(PHP_EOL, $lines), 'private')) {
                    throw new RuntimeException('تعذر حفظ بيانات الدخول محليًا.');
                }
            });

            $disk->delete('owner-code.txt');
            $this->info('storage/app/private/'.$file);

            return self::SUCCESS;
        });
    }
}
