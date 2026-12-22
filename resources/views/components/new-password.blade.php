@props(['optional'=>false])
<x-ui.input
    label="كلمة المرور الجديدة"
    name="password"
    type="password"
    autocomplete="new-password"
    dir="ltr"
    minlength="12"
    maxlength="72"
    placeholder="••••••••••••"
    :required="!$optional"
    :hint="$optional ? 'اتركها فارغة للاحتفاظ بكلمة المرور الحالية (12 حرفًا على الأقل عند التغيير).' : 'استخدم 12 حرفًا على الأقل، ويفضّل المزج بين الأحرف والأرقام والرموز.'"
/>
<x-ui.input
    label="تأكيد كلمة المرور"
    name="password_confirmation"
    type="password"
    dir="ltr"
    autocomplete="new-password"
    placeholder="••••••••••••"
    :required="!$optional"
    :hint="$optional ? 'أعد كتابة كلمة المرور الجديدة فقط في حال تغييرها.' : 'أعد كتابة نفس كلمة المرور الجديدة للتأكيد.'"
/>
