<!doctype html><html lang="id"><head><meta charset="utf-8"><link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml"><title>Nota {{ $transaction->code }} — {{ $settings['business_name'] ?: 'SIMO' }}</title>
@php $paper = ($settings['receipt_paper_width'] ?? '80') == '58' ? '58mm' : '80mm'; @endphp
<style>body{font-family:Inter,Arial,sans-serif;color:#17181c;margin:24px auto;max-width:{{ $paper == '58mm' ? '300px' : '760px' }};padding:0 16px}
.head{display:flex;justify-content:space-between;gap:16px;border-bottom:3px solid #5e6ad2;padding-bottom:16px;margin-bottom:20px;flex-wrap:wrap}
.logo{font-size:28px;font-weight:800;letter-spacing:-.03em}.logo-img{max-height:72px;max-width:200px;object-fit:contain}
.sub{color:#6b7280}.right{text-align:right}
table{width:100%;border-collapse:collapse;margin:16px 0}th,td{padding:9px 10px;border-bottom:1px solid #e5e7eb;text-align:left}
th{background:#f6f7f9;font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#6b7280}.num{text-align:right;font-variant-numeric:tabular-nums}
.total{font-size:20px;font-weight:800}.badge{display:inline-block;padding:3px 10px;border-radius:999px;background:#eef0ff;color:#4f5ac0;font-weight:700;font-size:12px}
.badge-refund{background:#fdecec;color:#c92a2a}.refunded{opacity:.65}.refunded .item-name{text-decoration:line-through}
.foot{margin-top:28px;color:#6b7280;font-size:13px;border-top:1px dashed #d1d5db;padding-top:14px;text-align:center}
button{background:#5e6ad2;color:#fff;border:0;border-radius:10px;padding:10px 18px;font-weight:700;cursor:pointer}
@page{size:{{ $paper }} auto;margin:4mm}
@media print{button{display:none}body{margin:0;max-width:none}}</style></head><body>
<div class="head"><div>
@if(receipt_logo_url($settings))<img class="logo-img" src="{{ receipt_logo_url($settings) }}" alt="Logo {{ $settings['business_name'] }}"><br>@endif
<div class="logo">{{ $settings['business_name'] ?: 'SIMO Optikal' }}</div>
@if(($settings['receipt_show_address'] ?? '1')=='1' && $settings['business_address'])<div class="sub">{{ $settings['business_address'] }}</div>@endif
@if(($settings['receipt_show_phone'] ?? '1')=='1' && ($settings['business_phone'] || $settings['business_whatsapp']))
<div class="sub">{{ $settings['business_phone'] }}{{ $settings['business_whatsapp'] ? ' · WA '.$settings['business_whatsapp'] : '' }}</div>@endif
@if($settings['business_hours'])<div class="sub">{{ $settings['business_hours'] }}</div>@endif
@if($settings['receipt_header'])<div class="sub">{{ $settings['receipt_header'] }}</div>@endif
</div>
<div class="right"><div><strong>NOTA / INVOICE</strong></div><div>{{ $transaction->code }}</div><div class="sub">{{ tgl_id($transaction->transaction_date,true) }}</div></div></div>
<p><strong>Pelanggan:</strong> {{ $transaction->customer?->name }}<br>
<span class="sub">{{ $transaction->customer?->phone }} {{ $transaction->customer?->address ? '· '.$transaction->customer->address : '' }}</span><br>
<strong>Tanggal ambil:</strong> {{ tgl_id($transaction->pickup_date,true) }} &nbsp; <span class="badge">{{ status_label($transaction->status) }}</span>
<span class="badge">{{ status_label($transaction->payment_status) }}</span>
@if($transaction->refunded_at)<span class="badge badge-refund">REFUND / BATAL SEMUA NOTA</span>@endif</p>
@if($transaction->refunded_at)<p class="sub">Nota di-refund/batal pada {{ tgl_id($transaction->refunded_at,true) }}. Alasan: {{ $transaction->refund_reason }}</p>@endif
<table><thead><tr><th>Item</th><th>Kategori</th><th class="num">Harga</th><th class="num">Qty</th><th class="num">Subtotal</th></tr></thead><tbody>
@foreach($transaction->items as $item)<tr class="{{ $item->is_refunded ? 'refunded' : '' }}">
<td><span class="item-name">{{ $item->product_name }}</span>
@if($item->is_refunded)<br><span class="badge badge-refund">REFUND {{ rupiah($item->refund_amount) }}</span>
<span class="sub">{{ tgl_id($item->refunded_at) }} · {{ $item->refund_reason }}</span>@endif</td>
<td>{{ status_label($item->category) }}</td>
<td class="num">{{ rupiah($item->price) }}</td><td class="num">{{ $item->qty }}</td><td class="num">{{ rupiah($item->subtotal) }}</td></tr>@endforeach</tbody></table>
<table><tbody>
<tr><td>Subtotal (item aktif)</td><td class="num">{{ rupiah($transaction->subtotal) }}</td></tr>
<tr><td>Diskon</td><td class="num">- {{ rupiah($transaction->discount) }}</td></tr>
<tr><td class="total">Total</td><td class="num total">{{ rupiah($transaction->total) }}</td></tr>
<tr><td>Dibayar</td><td class="num">{{ rupiah($transaction->paid_amount) }}</td></tr>
<tr><td><strong>Sisa tagihan</strong></td><td class="num"><strong>{{ rupiah($transaction->remaining) }}</strong></td></tr>
@if($transaction->overpaid > 0)<tr><td><strong>Kelebihan bayar (dikembalikan)</strong></td><td class="num"><strong>{{ rupiah($transaction->overpaid) }}</strong></td></tr>@endif
</tbody></table>
@if($transaction->payments->isNotEmpty())
<h3>Pembayaran</h3><table><thead><tr><th>Tanggal</th><th>Metode</th><th>Detail</th><th class="num">Nominal</th></tr></thead><tbody>
@foreach($transaction->payments as $pay)<tr><td>{{ tgl_id($pay->paid_at) }}</td>
<td><strong>{{ $pay->summary_label }}</strong></td>
<td>@forelse($pay->detail_lines as $line)<div>{{ $line }}</div>@empty<span class="sub">-</span>@endforelse</td>
<td class="num">{{ rupiah($pay->amount) }}</td></tr>@endforeach</tbody></table>
@endif
<h3>Resep</h3><table><thead><tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td><strong>OD (Kanan)</strong></td><td>{{ $transaction->od_sph ?? '-' }}</td><td>{{ $transaction->od_cyl ?? '-' }}</td><td>{{ $transaction->od_axis ?? '-' }}</td><td>{{ $transaction->od_add ?? '-' }}</td></tr>
<tr><td><strong>OS (Kiri)</strong></td><td>{{ $transaction->os_sph ?? '-' }}</td><td>{{ $transaction->os_cyl ?? '-' }}</td><td>{{ $transaction->os_axis ?? '-' }}</td><td>{{ $transaction->os_add ?? '-' }}</td></tr>
</tbody></table><p>PD: <strong>{{ $transaction->pd ? $transaction->pd.' mm' : '-' }}</strong>@if($transaction->notes) · Catatan: {{ $transaction->notes }}@endif</p>
<button onclick="window.print()">🖨️ Cetak Nota</button>
<div class="foot">{{ $settings['receipt_footer'] ?: 'Terima kasih sudah mempercayakan kebutuhan kacamata Anda kepada kami. Mohon bawa nota ini saat pengambilan.' }}</div>
</body></html>
