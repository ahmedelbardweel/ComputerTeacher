<!doctype html>
<html lang="ar" dir="rtl"><body style="font-family:Tahoma,Arial,sans-serif;color:#151B18;line-height:1.8">
<div style="max-width:580px;margin:auto;border:1px solid #D8DCE0;border-radius:5px;padding:24px">
<h2 style="color:#006C35">فاتورة {{ App\Models\Invoice::KINDS[$invoice->kind] }} · معلم الحاسب</h2>
<p>مرحبًا {{ $invoice->buyer }}، تأكد سداد فاتورتك رقم <bdi>{{ $invoice->number }}</bdi>.</p>
<p>{{ $invoice->plan_name }} · {{ $invoice->paid_at?->format('Y-m-d H:i') }}</p>
<p>التغطية من {{ $invoice->valid_from??$invoice->created_at->toDateString() }} حتى {{ $invoice->valid_until }}</p>
<ul>@foreach($invoice->offerings as $item)<li>{{ $item->pivot->label }}</li>@endforeach</ul>
@include('billing.breakdown')
<h3>الإجمالي المدفوع {{ $invoice->price() }} ر.س</h3>
<a style="color:#006C35" href="{{ $url }}">عرض الفاتورة وطباعتها</a>
</div></body></html>
