<?php

namespace App\Services;

use App\Models\User;
use App\Role;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PlatformBackup
{
    /** Parent tables precede dependent records. Volatile session data is never restored. */
    private const TABLES = [
        'users', 'account_events', 'login_events', 'site_options', 'visitor_messages', 'operating_expenses',
        'announcements', 'announcement_recipients', 'academic_years', 'terms', 'stages', 'grades', 'courses', 'course_offerings',
        'content_categories', 'course_units', 'lessons', 'course_files', 'teacher_course_access', 'teacher_favorites',
        'teacher_downloads', 'teacher_views', 'teacher_course_preferences', 'teacher_category_preferences', 'teacher_notice_reads', 'file_daily_stats',
        'gateway_settings', 'message_settings', 'billing_preferences', 'plans', 'plan_offerings', 'promotions', 'invoices',
        'invoice_offerings', 'subscriptions', 'refund_requests', 'invoice_mail', 'support_tickets', 'support_messages',
        'support_attachments', 'support_staff_reads', 'teacher_documents', 'document_evidence', 'teacher_questions',
        'license_lessons', 'license_progress', 'teacher_services', 'plan_services', 'subscription_services',
        'document_templates', 'document_template_plans',
    ];

    private function directory(string $id): string
    {
        return Storage::disk('local')->path('backups/'.$id);
    }

    public function available(): array
    {
        $list = [];
        foreach (Storage::disk('local')->directories('backups') as $folder) {
            $id = basename($folder);
            if (! Str::isUuid($id) || ! is_file($this->directory($id).'/manifest')) {
                continue;
            }
            try {
                $meta = $this->metadata($id);
                $list[] = ['id' => $id, 'date' => $meta['date'], 'files' => count($meta['files']), 'reason' => $meta['reason']];
            } catch (Throwable) {
                $list[] = ['id' => $id, 'date' => 'نسخة غير صالحة', 'files' => 0, 'reason' => 'تعذّرت القراءة'];
            }
        }

        return collect($list)->sortByDesc('date')->values()->all();
    }

    private function metadata(string $id): array
    {
        return json_decode(Crypt::decryptString(File::get($this->directory($id).'/manifest')), true, flags: JSON_THROW_ON_ERROR);
    }

    private function writeRecord($stream, string $data): void
    {
        $line = Crypt::encryptString($data)."\n";
        if (fwrite($stream, $line) !== strlen($line)) {
            throw new RuntimeException('Backup write failed');
        }
    }

    public function create(string $reason = 'يدوية'): string
    {
        $id = (string) Str::uuid();
        $dir = $this->directory($id);
        File::ensureDirectoryExists($dir, 0700);
        try {
            $meta = ['id' => $id, 'date' => now()->toDateTimeString(), 'reason' => $reason, 'files' => [], 'tables' => self::TABLES];
            $db = fopen($dir.'/rows', 'xb');
            $paths = [];
            try {
                DB::transaction(function () use ($db, &$paths): void {
                    foreach (self::TABLES as $table) {
                        $query = DB::table($table);
                        if ($table === 'invoices') {
                            $query->orderBy('id');
                        }
                        foreach ($query->cursor() as $row) {
                            $this->writeRecord($db, json_encode([$table, $row], JSON_THROW_ON_ERROR));
                            $path = match ($table) {
                                'course_files','support_attachments','document_evidence','license_lessons' => $row->path,
                                'site_options' => json_decode($row->settings, true)['logo'] ?? null,
                                default => null,
                            };
                            if ($path) {
                                $paths[$path] = true;
                            }
                        }
                    }
                });
            } finally {
                fclose($db);
            }
            $meta['rows'] = hash_file('sha256', $dir.'/rows');
            foreach (array_keys($paths) as $path) {
                if ($reason === 'قبل الاستعادة' && ! Storage::disk('local')->exists($path)) {
                    $meta['reason'] = 'قبل الاستعادة · مرفقات مفقودة';

                    continue;
                }
                $index = count($meta['files']);
                if (! preg_match('~^(?:library|support|evidence|license|branding)/[a-zA-Z0-9_./-]+$~D', $path) || str_contains($path, '..')) {
                    throw new RuntimeException('Invalid file path');
                }
                $input = Storage::disk('local')->readStream($path);
                if (! $input) {
                    throw new RuntimeException('Missing uploaded file');
                }
                $target = $dir.'/part-'.$index;
                $digest = hash_init('sha256');
                $output = fopen($target, 'xb');
                try {
                    while (! feof($input)) {
                        $chunk = fread($input, 262144);
                        if ($chunk === false) {
                            throw new RuntimeException('File read failed');
                        }
                        if ($chunk !== '') {
                            hash_update($digest, $chunk);
                            $this->writeRecord($output, $chunk);
                        }
                    }
                } finally {
                    fclose($input);
                    fclose($output);
                }
                $meta['files'][] = [$path, hash_file('sha256', $target), hash_final($digest)];
            }
            File::put($dir.'/manifest', Crypt::encryptString(json_encode($meta, JSON_THROW_ON_ERROR)));
            if ($this->metadata($id) !== $meta) {
                throw new RuntimeException('Backup check failed');
            }

            return $id;
        } catch (Throwable $error) {
            File::deleteDirectory($dir);
            throw $error;
        }
    }

    public function restore(string $id, User $owner): void
    {
        $dir = $this->directory($id);
        $meta = $this->metadata($id);
        if ($meta['id'] !== $id || $meta['tables'] !== self::TABLES || ! hash_equals($meta['rows'], hash_file('sha256', $dir.'/rows'))) {
            throw ValidationException::withMessages(['backup' => 'النسخة تالفة أو غير متوافقة مع إصدار المنصة.']);
        }
        foreach ($meta['files'] as $index => [$path,$hash]) {
            if (! hash_equals($hash, hash_file('sha256', $dir.'/part-'.$index))) {
                throw ValidationException::withMessages(['backup' => 'تعذّر التحقق من المرفقات.']);
            }
        }
        $this->create('قبل الاستعادة');
        $disk = Storage::disk('local');
        foreach ($meta['files'] as $index => $entry) {
            $destination = $disk->path($entry[0]);
            $expectedDigest = $entry[2] ?? null;
            if ($expectedDigest && is_file($destination) && hash_equals($expectedDigest, hash_file('sha256', $destination))) {
                continue;
            }
            File::ensureDirectoryExists(dirname($destination), 0700);
            $temporary = $destination.'.restore-'.Str::uuid();
            $stream = fopen($temporary, 'xb');
            try {
                foreach (File::lines($dir.'/part-'.$index)->filter() as $line) {
                    $chunk = Crypt::decryptString(trim($line));
                    if (fwrite($stream, $chunk) !== strlen($chunk)) {
                        throw new RuntimeException('File write failed');
                    }
                }
                fclose($stream);
                if ($expectedDigest && ! hash_equals($expectedDigest, hash_file('sha256', $temporary))) {
                    throw new RuntimeException('Restored file mismatch');
                }
                if (! rename($temporary, $destination)) {
                    throw new RuntimeException('Restore failed');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
                if (is_file($temporary)) {
                    File::delete($temporary);
                }
            }
        }
        DB::transaction(function () use ($dir, $owner): void {
            foreach (['subscription_devices', 'user_devices', 'password_reset_tokens', 'sessions'] as $table) {
                DB::table($table)->delete();
            }
            foreach (array_reverse(self::TABLES) as $table) {
                if ($table === 'invoices') {
                    DB::table('invoices')->update(['parent_invoice_id' => null]);
                }
                DB::table($table)->delete();
            }
            foreach (File::lines($dir.'/rows')->filter() as $line) {
                [$table,$row] = json_decode(Crypt::decryptString(trim($line)), true, flags: JSON_THROW_ON_ERROR);
                if (! in_array($table, self::TABLES, true)) {
                    throw new RuntimeException('Invalid backup');
                }
                if ($table === 'users') {
                    $row['remember_token'] = null;
                    $row['phone_code_hash'] = null;
                    if ($row['id'] === $owner->id && $row['role'] === Role::Owner->value) {
                        $row['password'] = $owner->getAuthPassword();
                        $row['email'] = $owner->email;
                        $row['is_active'] = true;
                    }
                }
                DB::table($table)->insert($row);
            }
            if (! User::whereKey($owner->id)->where('role', Role::Owner)->exists()) {
                throw new RuntimeException('Owner mismatch');
            }
            SiteOptions::update(['maintenance' => true]);
            DB::table('account_events')->insert(['actor_id' => $owner->id, 'user_id' => $owner->id, 'action' => 'استعادة نسخة احتياطية']);
        });
    }
}
