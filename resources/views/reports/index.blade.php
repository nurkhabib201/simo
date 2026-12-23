@extends('layouts.app')@section('title','Laporan')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Ringkasan penjualan & keuangan</div><h2 class="page-title">Laporan</h2>
<div class="text-secondary">Periode {{ tgl_id($from) }} — {{ tgl_id($to) }} (transaksi batal & item refund tidak dihitung sebagai penjualan/HPP).</div></div>
<div class="col-auto d-flex gap-2 flex-wrap"><a class="btn btn-success" href="{{ route('reports.export-finance',['from'=>$from,'to'=>$to]) }}"><i class="ti ti-report-money"></i> CSV Keuangan</a>
<a class="btn btn-outline-success" href="{{ route('reports.export',['from'=>$from,'to'=>$to]) }}"><i class="ti ti-file-spreadsheet"></i> CSV Transaksi</a></div></div></div>
<div class="d-flex gap-2 flex-wrap mb-3">
@foreach(['harian'=>'Harian (Hari Ini)','mingguan'=>'Mingguan','bulanan'=>'Bulanan'] as $key=>$label)
<a href="{{ route('reports.finance',['preset'=>$key]) }}" class="btn {{ $preset===$key ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
@endforeach
<span class="btn {{ $preset==='custom' ? 'btn-primary' : 'btn-outline-secondary' }} disabled">Custom (pilih tanggal di bawah)</span>
</div>
<div class="card mb-4"><div class="card-body p-4"><form method="get" class="row g-3 align-items-end toolbar-form">
<div class="col-md-3"><label class="form-label">Dari Tanggal</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
<div class="col-md-3"><label class="form-label">Sampai Tanggal</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
<input type="hidden" name="preset" value="custom">
<div class="col-auto"><button class="btn btn-primary"><i class="ti ti-filter"></i> Tampilkan</button>
<a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Bulan Ini</a></div></form></div></div>
@php $cards=[['Total Transaksi',number_format($summary['count'],0,',','.')],['Omzet Penjualan',rupiah($summary['revenue'])],
['Sudah Dibayar',rupiah($summary['paid'])],['Sisa Tagihan',rupiah($summary['remaining'])],['Total Diskon',rupiah($summary['discount'])]]; @endphp
<div class="row row-cards mb-3">@foreach($cards as [$l,$v])<div class="col-6 col-lg"><div class="card stat-card"><div class="stat-label">{{ $l }}</div><div class="stat-value" style="font-size:1.25rem">{{ $v }}</div></div></div>@endforeach</div>
@php $financeCards=[
 ['Penjualan Bersih',rupiah($finance['net_sales'])],['HPP',rupiah($finance['hpp'])],
 ['Laba Kotor',rupiah($finance['gross_profit'])],
 ['Margin',number_format($finance['margin_percent'],2,',','.') . '%'],
 ['Refund',rupiah($finance['refund_total'])]]; @endphp
<div class="row row-cards mb-3">@foreach($financeCards as [$l,$v])<div class="col-6 col-lg"><div class="card stat-card" style="background:rgba(94,106,210,.05)"><div class="stat-label">{{ $l }}</div><div class="stat-value" style="font-size:1.25rem">{{ $v }}</div></div></div>@endforeach</div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-chart-line me-2"></i>Tren Penjualan Bersih & Laba Kotor</h3></div>
<div class="card-body"><canvas id="financeChart" height="110"></canvas></div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-building-bank me-2"></i>Penerimaan per Metode / Bank</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Metode</th><th>Bank / Provider</th><th>Frekuensi</th><th class="text-end">Jumlah Diterima</th></tr></thead><tbody>
@forelse($byMethodBank as $r)<tr><td class="fw-semibold">{{ $r->label }}</td><td>{{ $r->provider }}</td><td>{{ number_format($r->frekuensi,0,',','.') }}x</td><td class="money text-end">{{ rupiah($r->total_nilai) }}</td></tr>
@empty<tr><td colspan="4"><div class="empty">Belum ada penerimaan pada periode ini.</div></td></tr>@endforelse
</tbody><tfoot><tr><th colspan="2">Total Penerimaan</th><th>{{ number_format($byMethodBank->sum('frekuensi'),0,',','.') }}x</th><th class="money text-end">{{ rupiah($byMethodBank->sum('total_nilai')) }}</th></tr></tfoot></table></div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-cash me-2"></i>Penerimaan per Metode Pembayaran</h3></div>
<div class="card-body pb-0 text-secondary small hide-mobile">Berdasarkan tanggal pembayaran pada periode filter di atas. Nota batal tidak dihitung; pembayaran lama metode Kartu digabung ke EDC Bank. QRIS/EDC adalah pencatatan mesin bank.</div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Metode</th><th>Frekuensi</th><th class="text-end">Jumlah Diterima</th></tr></thead><tbody>
@foreach($byMethod as $r)<tr><td class="fw-semibold">{{ $r->label }}</td><td>{{ number_format($r->frekuensi,0,',','.') }}x</td><td class="money text-end">{{ rupiah($r->total_nilai) }}</td></tr>@endforeach
</tbody><tfoot><tr><th>Total Penerimaan</th><th>{{ number_format($byMethod->sum('frekuensi'),0,',','.') }}x</th><th class="money text-end">{{ rupiah($byMethodTotal) }}</th></tr></tfoot></table></div></div>
<div class="row row-cards">
<div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Per Status Bayar</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Status</th><th>Transaksi</th><th class="text-end">Nilai</th></tr></thead><tbody>
@forelse($byPayment as $r)<tr><td><span class="{{ status_badge($r->payment_status) }}">{{ status_label($r->payment_status) }}</span></td><td>{{ $r->total_trx }}</td><td class="money text-end">{{ rupiah($r->total_nilai) }}</td></tr>
@empty<tr><td colspan="3"><div class="empty">Tidak ada data pada periode ini.</div></td></tr>@endforelse</tbody></table></div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Per Status Pengerjaan</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Status</th><th>Transaksi</th><th class="text-end">Nilai</th></tr></thead><tbody>
@forelse($byStatus as $r)<tr><td><span class="{{ status_badge($r->status) }}">{{ status_label($r->status) }}</span></td><td>{{ $r->total_trx }}</td><td class="money text-end">{{ rupiah($r->total_nilai) }}</td></tr>
@empty<tr><td colspan="3"><div class="empty">Tidak ada data pada periode ini.</div></td></tr>@endforelse</tbody></table></div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Produk Terlaris</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Produk</th><th>Kategori</th><th>Qty</th><th class="text-end">Nilai</th></tr></thead><tbody>
@forelse($topProducts as $r)<tr><td class="fw-semibold">{{ $r->product_name }}</td><td>{{ status_label($r->category) }}</td><td>{{ $r->qty }}</td><td class="money text-end">{{ rupiah($r->nilai) }}</td></tr>
@empty<tr><td colspan="4"><div class="empty">Belum ada penjualan.</div></td></tr>@endforelse</tbody></table></div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Penjualan per Hari</h3></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Tanggal</th><th>Transaksi</th><th class="text-end">Nilai</th></tr></thead><tbody>
@forelse($daily as $r)<tr><td>{{ tgl_id($r->transaction_date) }}</td><td>{{ $r->total_trx }}</td><td class="money text-end">{{ rupiah($r->total_nilai) }}</td></tr>
@empty<tr><td colspan="3"><div class="empty">Belum ada penjualan.</div></td></tr>@endforelse</tbody></table></div></div></div>
</div>
@endsection
@push('scripts')<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>new Chart(document.getElementById('financeChart'),{type:'line',data:{labels:@json($trend['labels']),datasets:[
{label:'Penjualan Bersih',data:@json($trend['net']),borderColor:'#5e6ad2',backgroundColor:'rgba(94,106,210,.15)',fill:true,tension:.3,borderWidth:2,pointRadius:2},
{label:'Laba Kotor',data:@json($trend['profit']),borderColor:'#2fb344',backgroundColor:'rgba(47,179,68,.12)',fill:true,tension:.3,borderWidth:2,pointRadius:2}]},
options:{responsive:true,interaction:{mode:'index',intersect:false},
plugins:{tooltip:{callbacks:{label:c=>c.dataset.label+': Rp'+Number(c.parsed.y).toLocaleString('id-ID')}}},
scales:{y:{ticks:{callback:v=>'Rp'+Number(v).toLocaleString('id-ID')},grid:{color:'rgba(15,23,42,.06)'}},x:{grid:{display:false},ticks:{maxTicksLimit:12}}}}});</script>@endpush
