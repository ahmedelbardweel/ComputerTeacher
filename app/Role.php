<?php

namespace App;

enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Teacher = 'teacher';

    public const CUSTOM = ['view-users' => 'عرض حسابات المعلمين', 'manage-users' => 'إضافة وتعديل وحذف المعلمين وتفعيل مقرراتهم وأجهزتهم', 'manage-content' => 'إدارة المحتوى والدروس والقوالب', 'manage-services' => 'إدارة خدمات المعلم', 'manage-settings' => 'إدارة إعدادات المنصة والصفحة الرئيسية', 'view-finance' => 'المبيعات والباقات والفواتير والتقارير', 'support' => 'إدارة التذاكر ورسائل الزوار', 'announce' => 'إرسال إشعارات للمعلمين'];

    public const ABILITIES = ['owner', 'support', 'announce', 'manage-services', 'manage-settings', 'teacher', 'admin', 'view-users', 'manage-users', 'audit', 'manage-content', 'view-finance', 'manage-billing', 'manage-gateways', 'manage-messages'];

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
            'admin','view-users','manage-users','manage-content','view-finance','support','announce','manage-services','manage-settings' => in_array($this, [self::Owner, self::Admin], true),
            'owner','manage-billing','manage-gateways','manage-messages','audit' => $this === self::Owner,
            default => false,
        };
    }
}
