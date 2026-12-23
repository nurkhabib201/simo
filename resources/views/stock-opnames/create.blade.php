@extends('layouts.app')@section('title','Stok Opname Baru')
@section('content')
<div class="page-header"><div class="page-pretitle">Master Data · Stok Opname</div><h2 class="page-title">Stok Opname Baru</h2>
<div class="text-secondary mt-1">Hitung stok fisik di rak, lalu masukkan jumlahnya. Selisih dengan stok sistem akan tercatat.</div></div>
<div class="card"><form method="post" action="{{ route('stock-opnames.store') }}">@csrf
<div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Produk</label>
@include('partials.searchable-select', [
    'name' => 'product_id', 'required' => true,
    'selected' => old('product_id', $selected?->id),
    'placeholder' => 'Ketik nama / merek / SKU produk…',
    'options' => $products->map(fn ($p) => [
        'value' => $p->id,
        'label' => trim(($p->brand ? $p->brand.' ' : '').$p->name),
        'sub' => $p->sku.' · stok sistem '.$p->stock.' '.$p->unit,
        'search' => $p->name.' '.$p->brand.' '.$p->sku,
        'stock' => $p->stock, 'unit' => $p->unit,
    ])->all(),
])
<div class="form-hint">Ketik untuk mencari produk, termasuk yang stoknya habis untuk diisi kembali.</div></div>
<div class="col-md-3"><label class="form-label">Stok Sistem Saat Ini</label>
<input type="text" id="system_stock" class="form-control" value="{{ $selected ? $selected->stock.' '.$selected->unit : '-' }}" readonly></div>
<div class="col-md-3"><label class="form-label required">Stok Fisik (Hasil Hitung)</label>
<input type="number" min="0" name="physical_stock" id="physical_stock" value="{{ old('physical_stock') }}" class="form-control @error('physical_stock') is-invalid @enderror" required placeholder="0">
@error('physical_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div class="form-hint" id="diff_hint">Selisih: -</div></div>
<div class="col-md-4"><label class="form-label required">Alasan</label>
<select name="reason" class="form-select" required><option value="">— Pilih alasan —</option>
@foreach(\App\Models\StockOpname::REASONS as $k=>$v)<option value="{{ $k }}" @selected(old('reason')===$k)>{{ $v }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Tanggal Opname</label>
<input type="date" name="opname_date" value="{{ old('opname_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control"></div>
<div class="col-md-4"><label class="form-label">Catatan</label>
<input name="notes" value="{{ old('notes') }}" class="form-control" placeholder="mis. kiriman dari supplier, PO-123"></div>
</div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan Opname & Perbarui Stok</button>
<a href="{{ route('stock-opnames.index') }}" class="btn btn-outline-secondary">Batal</a></div>
</form></div>
@endsection
@push('scripts')<script>
(function(){
  var sel=document.querySelector('input[name="product_id"]'),sys=document.getElementById('system_stock'),
      phys=document.getElementById('physical_stock'),hint=document.getElementById('diff_hint');
  function sync(){
    var stock=sel&&sel.value!==''&&sel.dataset.stock!==''?parseInt(sel.dataset.stock,10):null;
    sys.value=stock===null?'-':stock+' '+(sel.dataset.unit||'');
    if(stock!==null&&phys.value!==''){
      var d=parseInt(phys.value,10)-stock;
      hint.textContent='Selisih: '+(d>0?'+':'')+d+(d===0?' (sesuai)':(d>0?' (stok bertambah)':' (stok berkurang)'));
    } else hint.textContent='Selisih: -';
  }
  sel.addEventListener('change',sync); sel.addEventListener('input',sync); phys.addEventListener('input',sync); sync();
})();
</script>@endpush
