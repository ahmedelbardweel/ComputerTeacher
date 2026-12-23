<style>
@page {size:A4 {{ $kind==='certificate'?'landscape':'portrait' }};margin:{{ $kind==='certificate'?'0':'15mm' }}; }
*{box-sizing:border-box}
:root{--ink:{{ $accent }};--line:#d5deda;--gold:{{ $design['decoration'] }};--font:"{{ $design['font'] }}"}
body{background:#edf1ef;color:#172820;font:14px/1.85 var(--font),Arial,sans-serif;margin:0;overflow-wrap:anywhere}
h1,h2,p,ol{margin:0} h1{font-size:26px;line-height:1.55} h2{color:var(--ink);font-size:17px;margin-bottom:5px;break-after:avoid}
.sheet{padding:15mm;margin:16px auto;background:white;max-width:210mm;min-height:297mm;border:1px solid var(--line)}
header{border-bottom:2px solid var(--ink);margin-bottom:20px;padding:0 0 14px;color:var(--ink)}
.modern header{background:var(--ink);color:white;padding:20px 24px;border:0}
.classic header{border-top:5px double var(--gold);border-bottom:1px solid var(--gold);text-align:center;padding:14px}
.classic h2{border-right:3px solid var(--gold);padding-right:10px}
.simple header{border-bottom:1px solid var(--line)}
.details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 20px;margin-bottom:14px}
.details div{border-bottom:1px solid var(--line);padding:8px 0;break-inside:avoid}
.details span{color:#51645c;font-size:12px;margin-left:8px}
.block{padding:10px 0;white-space:pre-line;orphans:3;widows:3}
table{border-collapse:collapse;width:100%;table-layout:fixed;font-size:12px;margin-top:15px}
td,th{border:1px solid #cbd4d0;padding:8px 5px;text-align:right}
th{background:var(--ink);color:white}tr{break-inside:avoid}tr:nth-child(even){background:#f4f7f6}
.exam{border-bottom:1px dashed #adbcb4;padding:14px 0;break-inside:avoid}
.exam strong{color:var(--ink)}.points{float:left;font-size:12px;margin-right:12px}
.answers{display:grid;grid-template-columns:1fr 1fr;gap:5px;padding:8px 5px}
.answer{color:#006c35;font-weight:bold;white-space:pre-line}.line{height:29px;border-bottom:1px dotted #a4b5ac}
.cert{background:white;margin:12px auto;max-width:297mm;padding:10mm;break-after:page;break-inside:avoid;text-align:center}
.cert:last-child{break-after:auto}
.frame{min-height:187mm;border:7px double var(--ink);padding:9mm 14mm;display:flex;align-items:center;justify-content:space-between;flex-direction:column;gap:8px;position:relative}
.modern .frame{border:2px solid var(--ink);border-top:14px solid var(--ink);border-bottom:14px solid var(--ink)}
.classic .frame{outline:2px solid var(--gold);outline-offset:5px}
.simple .frame{border:1px solid #7b8982}
.cert h1{font-size:32px;color:var(--ink)}.recipient{font-size:29px;color:var(--ink);font-weight:700;border-bottom:1px solid var(--gold);padding:0 14px 4px}
.cert p{font-size:17px}.signature{width:100%;display:flex;justify-content:space-between;align-items:center;gap:24px;font-size:15px}.signature>*{max-width:55%}
footer{border-top:1px solid var(--gold);padding-top:6px;font-size:13px;color:var(--ink);width:100%;text-align:center;break-inside:avoid}
.sheet footer{margin-top:20px}footer:empty,[data-heading]:empty{display:none}
.framed header{border:2px solid var(--ink);border-inline-start:9px solid var(--gold);padding:14px 20px}
.framed h2{border-bottom:1px solid var(--gold);padding-bottom:4px}
.framed .frame{border:4px solid var(--ink);outline:2px solid var(--gold);outline-offset:-13px}
@media screen and (max-width:640px){.sheet,.cert{padding:12px;margin:0;min-height:0}.frame{padding:18px;min-height:480px}.cert h1,.recipient{font-size:21px}.cert p{font-size:14px}.details,.answers{grid-template-columns:1fr}td,th{padding:4px 2px;font-size:10px}}
@media print{*{print-color-adjust:exact;-webkit-print-color-adjust:exact}body{background:white}.sheet{width:100%;margin:0;min-height:0;padding:0;border:0}.cert{margin:0;max-width:none}.frame{height:188mm;min-height:0}.cert p{font-size:16px;line-height:1.7}}
</style>
