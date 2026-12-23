@extends('layouts.app')@section('title','Laporan Hari Ini')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Laporan penjualan hari ini</div><h2 class="page-title">Laporan Hari Ini</h2>
<div class="text-secondary">{{ tgl_id($date, true) }} — hanya penjualan hari ini, nota batal tidak dihitung.</div></div>
@if(auth()->user()?->isAdmin())
<div class="col-auto"><a class="btn btn-outline-primary" href="{{ route('reports.finance',['preset'=>'harian']) }}"><i class="ti ti-report-money"></i> Laporan Keuangan</a></div>
@endif
</div></div>

<div class="row row-cards mb-3">
  <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Total Penjualan Hari Ini</div><div class="stat-value" style="font-size:1.25rem">{{ rupiah($summary['total_sales']) }}</div><div class="text-secondary small mt-1">Dari transaksi hari ini</div></div></div>
  <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Jumlah Transaksi</div><div class="stat-value" style="font-size:1.25rem">{{ number_format($summary['count'],0,',','.') }}</div><div class="text-secondary small mt-1">Transaksi non-batal hari ini</div></div></div>
  <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">DP / Sudah Dibayar</div><div class="stat-value" style="font-size:1.25rem">{{ rupiah($summary['paid']) }}</div><div class="text-secondary small mt-1">{{ number_format($summary['dp_count'],0,',','.') }} transaksi DP / sebagian ({{ rupiah($summary['dp_amount']) }})</div></div></div>
  <div class="col-6 col-lg-3"><div class="card stat-card"><div class="stat-label">Sisa Tagihan</div><div class="stat-value" style="font-size:1.25rem">{{ rupiah($summary['remaining']) }}</div><div class="text-secondary small mt-1">Dari transaksi hari ini</div></div></div>
</div>

<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-cash me-2"></i>Penerimaan Hari Ini per Metode</h3></div>
<div class="card-body pb-0 text-secondary small hide-mobile">Berdasarkan tanggal pembayaran hari ini, termasuk pelunasan transaksi sebelumnya yang dibayar hari ini. QRIS/EDC adalah pencatatan mesin bank.</div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Metode</th><th>Frekuensi</th><th class="text-end">Jumlah Diterima</th></tr></thead><tbody>
@foreach($byMethod as $r)<tr><td class="fw-semibold">{{ $r->label }}</td><td>{{ number_format($r->frekuensi,0,',','.') }}x</td><td class="money text-end">{{ rupiah($r->total_nilai) }}</td></tr>@endforeach
</tbody><tfoot><tr><th>Total Penerimaan Hari Ini</th><th>{{ number_format($byMethod->sum('frekuensi'),0,',','.') }}x</th><th class="money text-end">{{ rupiah($receiptsTotal) }}</th></tr></tfoot></table></div></div>

<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-building-bank me-2"></i>Penerimaan per Metode / Bank</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Metode</th><th>Bank / Provider</th><th>Frekuensi</th><th class="text-end">Jumlah Diterima</th></tr></thead><tbody>
@forelse($byMethodBank as $r)<tr><td class="fw-semibold">{{ $r->label }}</td><td>{{ $r->provider }}</td><td>{{ number_format($r->frekuensi,0,',','.') }}x</td><td class="money text-end">{{ rupiah($r->total_nilai) }}</td></tr>
@empty<tr><td colspan="4"><div class="empty">Belum ada penerimaan hari ini.</div></td></tr>@endforelse
</tbody><tfoot><tr><th colspan="2">Total Penerimaan</th><th>{{ number_format($byMethodBank->sum('frekuensi'),0,',','.') }}x</th><th class="money text-end">{{ rupiah($byMethodBank->sum('total_nilai')) }}</th></tr></tfoot></table></div></div>

<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-receipt me-2"></i>Daftar Transaksi Hari Ini</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr>
<th>Kode</th><th>Pelanggan</th><th class="d-none d-md-table-cell">Status Pengerjaan</th><th>Status Bayar</th>
<th class="text-end">Total</th><th class="text-end">DP / Dibayar</th><th class="text-end">Sisa</th>
</tr></thead><tbody>
@forelse($transactions as $t)<tr>
<td class="fw-semibold"><a href="{{ route('transactions.show', $t->id) }}">{{ $t->code }}</a></td>
<td>{{ $t->customer_name }}</td>
<td class="d-none d-md-table-cell"><span class="{{ status_badge($t->status) }}">{{ status_label($t->status) }}</span></td>
<td><span class="{{ status_badge($t->payment_status) }}">{{ status_label($t->payment_status) }}</span></td>
<td class="money text-end">{{ rupiah($t->total) }}</td>
<td class="money text-end">{{ rupiah($t->paid_amount) }}</td>
<td class="money text-end">{{ rupiah($t->remaining) }}</td>
</tr>
@empty<tr><td colspan="7"><div class="empty">Belum ada transaksi hari ini.</div></td></tr>@endforelse
</tbody>@if($transactions->isNotEmpty())<tfoot><tr><th colspan="4">Total ({{ number_format($summary['count'],0,',','.') }} transaksi)</th>
<th class="money text-end">{{ rupiah($summary['total_sales']) }}</th>
<th class="money text-end">{{ rupiah($summary['paid']) }}</th>
<th class="money text-end">{{ rupiah($summary['remaining']) }}</th></tr></tfoot>@endif</table></div></div>
@endsection
