@extends('layouts.app')@section('title','Transaksi')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Pesanan kacamata</div><h2 class="page-title">Transaksi</h2></div>
<div class="col-auto"><a href="{{ route('transactions.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Transaksi Baru</a></div></div></div>
<div class="card"><div class="card-header"><form method="get" class="row g-3 w-100 toolbar-form">
<div class="col-md-4"><div class="input-icon"><span class="input-icon-addon"><i class="ti ti-search"></i></span><input class="form-control" name="q" value="{{ $q }}" placeholder="Kode, pelanggan, no HP…"></div></div>
<div class="col-md-3"><select name="status" class="form-select"><option value="">Semua Status Pengerjaan</option>
@foreach(\App\Models\Transaction::STATUSES as $k=>$v)<option value="{{ $k }}" @selected($status===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-3"><select name="payment_status" class="form-select"><option value="">Semua Status Bayar</option>
@foreach(['belum_bayar'=>'Belum Bayar','sebagian'=>'DP / Sebagian','lunas'=>'Lunas'] as $k=>$v)<option value="{{ $k }}" @selected($payment===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-auto"><button class="btn btn-outline-primary"><i class="ti ti-filter"></i> Filter</button>
@if($q||$status||$payment)<a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Reset</a>@endif</div></form></div>
<div class="table-responsive"><table class="table table-hover card-table"><thead><tr><th>Kode / Tanggal</th><th>Pelanggan</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Pengerjaan</th><th>Bayar</th><th class="aksi-col">Aksi</th></tr></thead><tbody>
@forelse($transactions as $t)<tr><td><a href="{{ route('transactions.show',$t) }}" class="fw-semibold">{{ $t->code }}</a><div class="text-secondary small">{{ tgl_id($t->transaction_date) }}{{ $t->pickup_date ? ' · Ambil '.tgl_id($t->pickup_date) : '' }}</div></td>
<td>{{ $t->customer?->name }}<div class="text-secondary small">{{ $t->customer?->phone }}</div></td>
<td class="money fw-semibold">{{ rupiah($t->total) }}</td><td class="money">{{ rupiah($t->paid_amount) }}</td><td class="money {{ $t->remaining>0?'text-red fw-semibold':'' }}">{{ rupiah($t->remaining) }}</td>
<td><span class="{{ status_badge($t->status) }}">{{ status_label($t->status) }}</span></td>
<td><span class="{{ status_badge($t->payment_status) }}">{{ status_label($t->payment_status) }}</span></td>
<td class="text-nowrap aksi-col">@if(auth()->user()->isAdmin())
<button type="button" class="btn btn-sm btn-outline-secondary tx-menu-btn" aria-haspopup="menu" aria-expanded="false"
  aria-label="Aksi transaksi {{ $t->code }}" title="Aksi"
  data-code="{{ $t->code }}"
  data-show="{{ route('transactions.show',$t) }}"
  data-edit="{{ route('transactions.edit',$t) }}"
  data-print="{{ route('transactions.print',$t) }}"
  data-refund="{{ route('transactions.show',$t) }}#refund"
  data-delete="{{ route('transactions.destroy',$t) }}"><i class="ti ti-dots-vertical"></i></button>
@else
<a class="btn btn-sm btn-primary" href="{{ route('transactions.print',$t) }}" target="_blank" title="Cetak ulang struk/nota"><i class="ti ti-printer"></i> Cetak Ulang</a>
@endif</td></tr>
@empty<tr><td colspan="8"><div class="empty"><div class="empty-icon"><i class="ti ti-receipt"></i></div><div class="fw-semibold">Tidak ada transaksi</div><div>Ubah filter atau buat transaksi baru.</div></div></td></tr>@endforelse
</tbody></table></div>@if($transactions->hasPages())<div class="card-footer d-flex justify-content-center">{{ $transactions->links() }}</div>@endif</div>

@if(auth()->user()->isAdmin())
{{-- Menu aksi titik tiga (Admin): satu menu fixed dipakai semua baris agar
     tidak terpotong tabel & tidak keluar layar HP. --}}
<div id="txActionMenu" class="tx-action-menu d-none" role="menu" aria-label="Aksi transaksi">
  <a class="tx-action-item" role="menuitem" data-act="show"><i class="ti ti-eye"></i> Lihat Detail</a>
  <a class="tx-action-item" role="menuitem" data-act="edit"><i class="ti ti-pencil"></i> Edit Transaksi</a>
  <a class="tx-action-item" role="menuitem" data-act="print" target="_blank"><i class="ti ti-printer"></i> Cetak Ulang Struk</a>
  <a class="tx-action-item" role="menuitem" data-act="refund"><i class="ti ti-receipt-refund"></i> Refund</a>
  <div class="tx-action-sep"></div>
  <button type="button" class="tx-action-item text-danger" role="menuitem" data-act="delete"><i class="ti ti-trash"></i> Hapus</button>
</div>
<form id="txDeleteForm" method="post" class="d-none">@csrf @method('DELETE')</form>
@endif
@endsection
@if(auth()->user()->isAdmin())
@push('scripts')<script>
(function(){
  var menu=document.getElementById('txActionMenu');
  if(!menu) return;
  var openBtn=null, current=null;
  function close(){
    menu.classList.add('d-none');
    if(openBtn) openBtn.setAttribute('aria-expanded','false');
    openBtn=null; current=null;
  }
  function open(btn){
    if(openBtn===btn){ close(); return; }
    close();
    openBtn=btn; current=btn.dataset;
    btn.setAttribute('aria-expanded','true');
    menu.querySelector('[data-act="show"]').href=current.show;
    menu.querySelector('[data-act="edit"]').href=current.edit;
    menu.querySelector('[data-act="print"]').href=current.print;
    menu.querySelector('[data-act="refund"]').href=current.refund;
    menu.classList.remove('d-none');
    var r=btn.getBoundingClientRect(), mw=menu.offsetWidth, mh=menu.offsetHeight;
    var left=Math.min(r.right-mw, window.innerWidth-mw-8);
    left=Math.max(8,left);
    var top=r.bottom+6;
    if(top+mh>window.innerHeight-8) top=Math.max(8,r.top-mh-6); // baris terakhir: menu ke atas
    menu.style.left=left+'px'; menu.style.top=top+'px';
  }
  document.querySelectorAll('.tx-menu-btn').forEach(function(btn){
    btn.addEventListener('click',function(e){ e.stopPropagation(); open(btn); });
  });
  menu.addEventListener('click',function(e){
    var item=e.target.closest('[data-act]'); if(!item) return;
    if(item.dataset.act==='delete'){
      var code=current?current.code:'', url=current?current.delete:'';
      close();
      if(url && confirm('Hapus transaksi '+code+'? Stok item aktif akan dikembalikan. Tindakan ini tidak bisa dibatalkan.')){
        var form=document.getElementById('txDeleteForm');
        form.action=url; form.submit();
      }
      return;
    }
    close();
  });
  document.addEventListener('click',function(e){ if(!menu.contains(e.target)) close(); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') close(); });
  window.addEventListener('resize',close);
  window.addEventListener('scroll',close,true);
})();
</script>@endpush
@endif
