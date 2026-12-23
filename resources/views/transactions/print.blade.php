<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Nota {{ $transaction->code }} — SIMO</title>
<style>body{font-family:Inter,Arial,sans-serif;color:#17181c;margin:40px auto;max-width:760px;padding:0 20px}
.head{display:flex;justify-content:space-between;border-bottom:3px solid #5e6ad2;padding-bottom:16px;margin-bottom:20px}
.logo{font-size:30px;font-weight:800;letter-spacing:-.03em}.sub{color:#6b7280}.right{text-align:right}
table{width:100%;border-collapse:collapse;margin:16px 0}th,td{padding:9px 10px;border-bottom:1px solid #e5e7eb;text-align:left}
th{background:#f6f7f9;font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#6b7280}.num{text-align:right;font-variant-numeric:tabular-nums}
.total{font-size:20px;font-weight:800}.badge{display:inline-block;padding:3px 10px;border-radius:999px;background:#eef0ff;color:#4f5ac0;font-weight:700;font-size:12px}
.foot{margin-top:28px;color:#6b7280;font-size:13px;border-top:1px dashed #d1d5db;padding-top:14px}
button{background:#5e6ad2;color:#fff;border:0;border-radius:10px;padding:10px 18px;font-weight:700;cursor:pointer}
@media print{button{display:none}body{margin:0}}</style></head><body>
<div class="head"><div><div class="logo">👓 SIMO</div><div class="sub">Sistem Informasi Manajemen Optikal</div></div>
<div class="right"><div><strong>NOTA / INVOICE</strong></div><div>{{ $transaction->code }}</div><div class="sub">{{ tgl_id($transaction->transaction_date,true) }}</div></div></div>
<p><strong>Pelanggan:</strong> {{ $transaction->customer?->name }}<br>
<span class="sub">{{ $transaction->customer?->phone }} {{ $transaction->customer?->address ? '· '.$transaction->customer->address : '' }}</span><br>
<strong>Tanggal ambil:</strong> {{ tgl_id($transaction->pickup_date,true) }} &nbsp; <span class="badge">{{ status_label($transaction->status) }}</span>
<span class="badge">{{ status_label($transaction->payment_status) }}</span></p>
<table><thead><tr><th>Item</th><th>Kategori</th><th class="num">Harga</th><th class="num">Qty</th><th class="num">Subtotal</th></tr></thead><tbody>
@foreach($transaction->items as $item)<tr><td>{{ $item->product_name }}</td><td>{{ status_label($item->category) }}</td>
<td class="num">{{ rupiah($item->price) }}</td><td class="num">{{ $item->qty }}</td><td class="num">{{ rupiah($item->subtotal) }}</td></tr>@endforeach</tbody></table>
<table><tbody>
<tr><td>Subtotal</td><td class="num">{{ rupiah($transaction->subtotal) }}</td></tr>
<tr><td>Diskon</td><td class="num">- {{ rupiah($transaction->discount) }}</td></tr>
<tr><td class="total">Total</td><td class="num total">{{ rupiah($transaction->total) }}</td></tr>
<tr><td>Dibayar</td><td class="num">{{ rupiah($transaction->paid_amount) }}</td></tr>
<tr><td><strong>Sisa tagihan</strong></td><td class="num"><strong>{{ rupiah($transaction->remaining) }}</strong></td></tr>
</tbody></table>
<h3>Resep</h3><table><thead><tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td><strong>OD (Kanan)</strong></td><td>{{ $transaction->od_sph ?? '-' }}</td><td>{{ $transaction->od_cyl ?? '-' }}</td><td>{{ $transaction->od_axis ?? '-' }}</td><td>{{ $transaction->od_add ?? '-' }}</td></tr>
<tr><td><strong>OS (Kiri)</strong></td><td>{{ $transaction->os_sph ?? '-' }}</td><td>{{ $transaction->os_cyl ?? '-' }}</td><td>{{ $transaction->os_axis ?? '-' }}</td><td>{{ $transaction->os_add ?? '-' }}</td></tr>
</tbody></table><p>PD: <strong>{{ $transaction->pd ? $transaction->pd.' mm' : '-' }}</strong>@if($transaction->notes) · Catatan: {{ $transaction->notes }}@endif</p>
<button onclick="window.print()">🖨️ Cetak Nota</button>
<div class="foot">Terima kasih sudah mempercayakan kebutuhan kacamata Anda kepada kami. Mohon bawa nota ini saat pengambilan.</div>
</body></html>
