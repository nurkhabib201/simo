@extends('layouts.app')@section('title','Dashboard')
@section('content')
<div class="page-header d-print-none"><div class="row align-items-center"><div class="col">
<div class="page-pretitle">{{ tgl_id(now(), true) }}</div><h2 class="page-title">Dashboard SIMO</h2>
<div class="text-secondary mt-1">Ringkasan penjualan, stok, dan pesanan optik Anda hari ini.</div></div>
<div class="col-auto"><a href="{{ route('transactions.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Transaksi Baru</a></div></div></div>
@if($lowStock->isNotEmpty())
<div class="alert alert-warning"><div class="d-flex flex-wrap align-items-center gap-2">
<span class="fw-semibold"><i class="ti ti-alert-triangle me-2"></i>Alert Stok: {{ $lowStock->count() }} produk stoknya kurang dari 5, perlu diisi lagi.</span>
@foreach($lowStock->take(6) as $lp)
<span class="badge bg-orange-lt text-orange py-2 px-3">{{ $lp->name }} · {{ $lp->stock }} {{ $lp->unit }}
<a href="{{ route('stock-opnames.create', ['product_id'=>$lp->id]) }}" class="ms-1 fw-bold">Isi Stok</a></span>
@endforeach
@if($lowStock->count() > 6)<a href="{{ route('stock-opnames.index') }}" class="fw-semibold">Lihat semua…</a>@endif
</div></div>
@endif
@php $cards=[
 ['Penjualan Hari Ini',rupiah($stats['sales_today']),'ti-cash'],['Penjualan Bulan Ini',rupiah($stats['sales_month']),'ti-calendar-stats'],
 ['Total Transaksi',number_format($stats['transactions'],0,',','.'),'ti-receipt'],['Pelanggan',number_format($stats['customers'],0,',','.'),'ti-users'],
 ['Produk Aktif',number_format($stats['products'],0,',','.'),'ti-package'],['Stok Menipis (<5)',number_format($stats['low_stock'],0,',','.'),'ti-alert-triangle'],
 ['Belum Diambil',number_format($stats['not_picked'],0,',','.'),'ti-eyeglass'],['Sisa Tagihan',rupiah($stats['unpaid']),'ti-wallet']]; @endphp
<div class="row row-cards mb-3">@foreach($cards as [$label,$value,$icon])
<div class="col-6 col-lg-3"><div class="card stat-card"><div class="d-flex justify-content-between align-items-start">
<div><div class="stat-label">{{ $label }}</div><div class="stat-value">{{ $value }}</div></div><div class="stat-icon"><i class="ti {{ $icon }}"></i></div></div></div></div>@endforeach</div>
<div class="row row-cards">
<div class="col-lg-8"><div class="card"><div class="card-header"><h3 class="card-title">Penjualan 7 Hari Terakhir</h3></div>
<div class="card-body"><canvas id="salesChart" height="120"></canvas></div></div>
<div class="card mt-3"><div class="card-header"><h3 class="card-title">Transaksi Terbaru</h3><div class="card-actions"><a href="{{ route('transactions.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a></div></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Bayar</th></tr></thead><tbody>
@forelse($recent as $t)<tr><td><a href="{{ route('transactions.show',$t) }}" class="fw-semibold">{{ $t->code }}</a></td><td>{{ $t->customer?->name }}</td>
<td>{{ tgl_id($t->transaction_date) }}</td><td class="money">{{ rupiah($t->total) }}</td>
<td><span class="{{ status_badge($t->status) }}">{{ status_label($t->status) }}</span></td>
<td><span class="{{ status_badge($t->payment_status) }}">{{ status_label($t->payment_status) }}</span></td></tr>
@empty<tr><td colspan="6"><div class="empty"><div class="empty-icon"><i class="ti ti-receipt-off"></i></div>Belum ada transaksi.</div></td></tr>@endforelse
</tbody></table></div></div></div>
<div class="col-lg-4">
<div class="card"><div class="card-header"><h3 class="card-title">Pesanan Harus Diambil</h3></div><div class="list-group list-group-flush">
@forelse($pickups as $t)<a href="{{ route('transactions.show',$t) }}" class="list-group-item list-group-item-action">
<div class="d-flex justify-content-between"><span class="fw-semibold">{{ $t->customer?->name }}</span><span class="{{ status_badge($t->status) }}">{{ status_label($t->status) }}</span></div>
<div class="text-secondary small">{{ $t->code }} · Ambil {{ tgl_id($t->pickup_date) }} · Sisa {{ rupiah($t->remaining) }}</div></a>
@empty<div class="empty"><div class="empty-icon"><i class="ti ti-circle-check"></i></div>Tidak ada pesanan menunggu.</div>@endforelse</div></div>
<div class="card mt-3"><div class="card-header"><h3 class="card-title">Stok Menipis (&lt; 5)</h3><div class="card-actions"><a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-primary">Produk</a></div></div>
<div class="list-group list-group-flush">@forelse($lowStock as $p)<div class="list-group-item d-flex justify-content-between align-items-center">
<div><div class="fw-semibold">{{ $p->name }}</div><div class="text-secondary small">{{ $p->sku }} · {{ $p->category_name }}</div></div>
<div class="d-flex align-items-center gap-2"><span class="badge {{ $p->stock<=0?'bg-red-lt text-red':'bg-orange-lt text-orange' }}">{{ $p->stock }} {{ $p->unit }}</span>
<a href="{{ route('stock-opnames.create', ['product_id'=>$p->id]) }}" class="btn btn-sm btn-primary">Isi Stok</a></div></div>
@empty<div class="empty"><div class="empty-icon"><i class="ti ti-package"></i></div>Stok aman.</div>@endforelse</div></div>
</div></div>
@endsection
@push('scripts')<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>new Chart(document.getElementById('salesChart'),{type:'bar',data:{labels:@json($chartLabels),datasets:[{label:'Penjualan',data:@json($chartData),backgroundColor:'rgba(94,106,210,.78)',hoverBackgroundColor:'#5e6ad2',borderRadius:8,maxBarThickness:42}]},
options:{responsive:true,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>'Rp'+Number(c.parsed.y).toLocaleString('id-ID')}}},
scales:{y:{ticks:{callback:v=>'Rp'+Number(v).toLocaleString('id-ID')},grid:{color:'rgba(15,23,42,.06)'}},x:{grid:{display:false}}}}});</script>@endpush
