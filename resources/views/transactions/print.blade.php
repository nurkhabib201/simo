<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<title>Nota {{ $transaction->code }} — {{ $settings['business_name'] ?: 'SIMO' }}</title>
@php
  $is58 = ($settings['receipt_paper_width'] ?? '80') == '58';
  $paper = $is58 ? '58mm' : '80mm';
  $footer = $settings['receipt_footer'] ?: 'Barang yang sudah dibeli tidak bisa dikembalikan, kecuali ada perjanjian/garansi. Terima kasih.';
  $fmtRx = fn ($v) => $v === null || $v === '' ? '-' : (($v > 0 ? '+' : '') . number_format((float) $v, 2, '.', ''));
@endphp
<style>
*{box-sizing:border-box}
body{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;color:#111;background:#f3f4f6;
  margin:0;padding:18px 10px;font-size:{{ $is58 ? '11.5px' : '12.5px' }};line-height:1.5}
.receipt{background:#fff;max-width:{{ $is58 ? '232px' : '340px' }};margin:0 auto;padding:16px 14px 18px;
  border:1px solid #e5e7eb;border-radius:4px;box-shadow:0 10px 30px rgba(16,24,40,.12)}
.logo{display:block;margin:0 auto 6px;max-height:76px;max-width:62%;object-fit:contain}
.name{text-align:center;font-weight:800;font-size:18px;text-transform:uppercase;letter-spacing:.01em}
.sub{text-align:center;font-size:11px;color:#333;overflow-wrap:anywhere}
.sep{border-top:1.5px dashed rgba(15,23,42,.55);margin:8px 0}
.sep-eq{border-top:3px double rgba(15,23,42,.75);margin:8px 0}
.row{display:flex;justify-content:space-between;gap:12px}
.row span:last-child{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.item-name{overflow-wrap:anywhere}
.refunded{opacity:.65;text-decoration:line-through}
.total{font-size:15px;font-weight:800}
.bold{font-weight:800}
.stamp{text-align:center;font-weight:800;font-size:15px;letter-spacing:.06em;border:2px solid currentColor;
  border-radius:6px;padding:3px 8px;margin:4px 0}
.stamp.lunas{color:#067647}.stamp.dp{color:#b54708}.stamp.batal{color:#c92a2a}
table.rx{width:100%;border-collapse:collapse;font-size:11.5px;font-variant-numeric:tabular-nums}
table.rx th,table.rx td{text-align:right;padding:1px 2px}
table.rx th:first-child,table.rx td:first-child{text-align:left;font-weight:800}
table.rx thead th{border-bottom:1px dashed rgba(15,23,42,.4);color:#444}
.foot{text-align:center;font-size:11.5px;overflow-wrap:anywhere}
.actions{max-width:{{ $is58 ? '232px' : '340px' }};margin:14px auto 0;text-align:center}
button{background:#5e6ad2;color:#fff;border:0;border-radius:10px;padding:9px 16px;font-weight:700;cursor:pointer;font-size:13px}
@page{size:{{ $paper }} auto;margin:3mm}
@media print{body{background:#fff;padding:0}.receipt{box-shadow:none;border:0;max-width:none;width:100%;padding:2mm 1mm}.actions{display:none}}
</style></head><body>
<div class="receipt">
  @if(receipt_logo_url($settings))<img class="logo" src="{{ receipt_logo_url($settings) }}" alt="Logo {{ $settings['business_name'] ?: 'SIMO' }}">@endif
  <div class="name">{{ $settings['business_name'] ?: 'SIMO Optikal' }}</div>
  @if(($settings['receipt_show_address'] ?? '1')=='1' && $settings['business_address'])<div class="sub">{{ $settings['business_address'] }}</div>@endif
  @if(($settings['receipt_show_phone'] ?? '1')=='1' && ($settings['business_phone'] || $settings['business_whatsapp']))
  <div class="sub">Telp/WA: {{ trim(($settings['business_phone'] ?? '').(($settings['business_phone'] && $settings['business_whatsapp']) ? ' / ' : '').($settings['business_whatsapp'] ?? '')) }}</div>@endif
  @if($settings['receipt_header'])<div class="sub" style="margin-top:4px">{{ $settings['receipt_header'] }}</div>@endif
  <div class="sep-eq"></div>
  <div class="row"><span>No. Nota</span><span>{{ $transaction->code }}</span></div>
  <div class="row"><span>Tanggal</span><span>{{ tgl_id($transaction->transaction_date, true) }}</span></div>
  <div class="row"><span>Kasir</span><span>{{ $transaction->user?->name ?? '-' }}</span></div>
  <div class="row"><span>Pelanggan</span><span>{{ $transaction->customer?->name ?? '-' }}</span></div>
  @if($transaction->customer?->phone)<div class="row"><span>No. HP</span><span>{{ $transaction->customer->phone }}</span></div>@endif
  <div class="row"><span>Tanggal Ambil</span><span>{{ tgl_id($transaction->pickup_date, true) }}</span></div>
  <div class="row"><span>Status</span><span>{{ status_label($transaction->status) }}</span></div>
  <div class="sep"></div>
  @foreach($transaction->items as $item)
    <div class="item-name {{ $item->is_refunded ? 'refunded' : '' }}">{{ $item->product_name }}{{ $item->is_refunded ? ' [REFUND]' : '' }}</div>
    <div class="row {{ $item->is_refunded ? 'refunded' : '' }}"><span>&nbsp;&nbsp;{{ $item->qty }} x {{ rupiah($item->price) }}</span><span>{{ rupiah($item->subtotal) }}</span></div>
    @if($item->is_refunded)<div class="sub" style="text-align:left">Refund {{ rupiah($item->refund_amount) }} · {{ tgl_id($item->refunded_at) }}{{ $item->refund_reason ? ' · '.$item->refund_reason : '' }}</div>@endif
  @endforeach
  <div class="sep"></div>
  <div class="row"><span>Subtotal</span><span>{{ rupiah($transaction->subtotal) }}</span></div>
  @if($transaction->discount > 0)<div class="row"><span>Diskon</span><span>-{{ rupiah($transaction->discount) }}</span></div>@endif
  <div class="row total"><span>TOTAL</span><span>{{ rupiah($transaction->total) }}</span></div>
  @foreach($transaction->payments as $pay)
    <div class="row"><span>Bayar {{ $pay->summary_label }}</span><span>{{ rupiah($pay->amount) }}</span></div>
    @foreach($pay->detail_lines as $line)<div class="row"><span>&nbsp;&nbsp;{{ $line }}</span><span></span></div>@endforeach
  @endforeach
  <div class="row bold"><span>Total Dibayar</span><span>{{ rupiah($transaction->paid_amount) }}</span></div>
  @if($transaction->remaining > 0)<div class="row bold"><span>Sisa Tagihan</span><span>{{ rupiah($transaction->remaining) }}</span></div>@endif
  @if($transaction->overpaid > 0)<div class="row bold"><span>Kelebihan / Refund</span><span>{{ rupiah($transaction->overpaid) }}</span></div>@endif
  <div class="sep"></div>
  @if($transaction->status === 'batal' || $transaction->refunded_at)
    <div class="stamp batal">NOTA BATAL / REFUND</div>
    @if($transaction->refund_reason)<div class="sub">Alasan: {{ $transaction->refund_reason }}</div>@endif
  @elseif($transaction->remaining > 0)
    <div class="stamp dp">{{ $transaction->paid_amount > 0 ? 'DP — BELUM LUNAS' : 'BELUM BAYAR' }}</div>
  @else
    <div class="stamp lunas">★ LUNAS ★</div>
  @endif
  <div class="sep"></div>
  <div class="bold">RESEP MATA</div>
  <table class="rx"><thead><tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
    <tr><td>OD</td><td>{{ $fmtRx($transaction->od_sph) }}</td><td>{{ $fmtRx($transaction->od_cyl) }}</td><td>{{ $transaction->od_axis ?? '-' }}</td><td>{{ $fmtRx($transaction->od_add) }}</td></tr>
    <tr><td>OS</td><td>{{ $fmtRx($transaction->os_sph) }}</td><td>{{ $fmtRx($transaction->os_cyl) }}</td><td>{{ $transaction->os_axis ?? '-' }}</td><td>{{ $fmtRx($transaction->os_add) }}</td></tr>
  </tbody></table>
  @if($transaction->pd)<div>PD: <strong>{{ rtrim(rtrim(number_format((float) $transaction->pd, 2, '.', ''), '0'), '.') }} mm</strong></div>@endif
  @if($transaction->notes)<div>Catatan: {{ $transaction->notes }}</div>@endif
  <div class="sep-eq"></div>
  <div class="foot">{{ $footer }}</div>
</div>
<div class="actions"><button onclick="window.print()">🖨️ Cetak Nota</button></div>
</body></html>
