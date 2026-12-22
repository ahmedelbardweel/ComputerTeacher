@props(['optional'=>false])
<x-ui.input label="كلمة المرور الجديدة" name="password" type="password" autocomplete="new-password" dir="ltr" minlength="12" maxlength="72" :required="!$optional" :hint="$optional?'اتركها فارغة للاحتفاظ بكلمة المرور الحالية.':'استخدم 12 حرفًا على الأقل.'"/>
<x-ui.input label="تأكيد كلمة المرور" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" :required="!$optional"/>
