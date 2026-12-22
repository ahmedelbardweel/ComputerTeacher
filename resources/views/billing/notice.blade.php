@if(isset($currentMode) && $mode!==$currentMode)
    <p class="bg-surface rounded-control text-sm p-4 mb-5">تعرض الآن سجل الفواتير {{ $mode==='test'?'التجريبية':'الفعلية' }} فقط.</p>
@elseif($mode==='test' || !$available)
    <div class="bg-warning-soft rounded-control text-sm p-4 mb-5 leading-6">
        @if($mode==='test')
            <strong>وضع الاختبار.</strong> لا تُحصّل مبالغ حقيقية.
            @if(app()->isProduction()) لا يفتح الدفع التجريبي المحتوى المدفوع. @endif
        @endif
        @if(!$available)
            الدفع الإلكتروني غير متاح حاليًا. يمكنك مراجعة الطلب دون دفع.
        @endif
    </div>
@endif
