<?php

namespace App;

enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Teacher = 'teacher';

    public const ABILITIES = ['teacher', 'admin', 'view-users', 'manage-users', 'audit', 'manage-content', 'view-finance', 'manage-billing', 'manage-gateways', 'manage-messages'];

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'مالك النظام',
            self::Admin => 'الأدمن',
            self::Teacher => 'المعلم',
        };
    }

    public function allows(string $ability): bool
    {
        return match ($ability) {
            'teacher' => $this === self::Teacher,
            'admin','view-users','manage-content','view-finance' => in_array($this, [self::Owner, self::Admin], true),
            'manage-users','manage-billing','manage-gateways','manage-messages','audit' => $this === self::Owner,
            default => false,
        };
    }
}
