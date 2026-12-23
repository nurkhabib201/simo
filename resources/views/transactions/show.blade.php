@extends('layouts.app')@section('title',$transaction->code)
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><div class="page-pretitle">Detail transaksi</div>
<h2 class="page-title">{{ $transaction->code }}</h2>
<div class="text-secondary">{{ $transaction->customer?->name }} · {{ $transaction->customer?->phone ?: '-' }} · {{ tgl_id($transaction->transaction_date,true) }}</div></div>
<div class="col-auto d-flex gap-2 flex-wrap"><a href="{{ route('transactions.print',$transaction) }}" target="_blank" class="btn btn-outline-primary"><i class="ti ti-printer"></i> Cetak Nota</a>
<button type="button" class="btn btn-primary" id="btnPrintBluetooth"><i class="ti ti-bluetooth"></i> Cetak Bluetooth</button>
<button type="button" class="btn btn-outline-primary" id="btnPrintRawbt">Cetak RawBT</button>
<a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">Kembali</a></div></div></div>
@if(session('auto_print_tx')==$transaction->id)
<div class="alert alert-success d-flex flex-wrap align-items-center gap-2" role="alert">
  <span class="fw-semibold me-2">✅ Pembayaran berhasil — struk siap dicetak.</span>
  <button type="button" class="btn btn-primary" id="btnPrintBluetooth2"><i class="ti ti-bluetooth"></i> Cetak Struk Bluetooth</button>
  <button type="button" class="btn btn-outline-primary" id="btnPrintRawbt2">Cetak RawBT</button>
  <a href="{{ route('transactions.print',$transaction) }}" target="_blank" class="btn btn-outline-primary"><i class="ti ti-printer"></i> Cetak Browser</a>
  <span class="text-secondary small">Bila printer Bluetooth terhubung, struk tercetak otomatis.</span>
</div>
@endif
<div class="row row-cards"><div class="col-lg-8">
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Item Pesanan</h3>
<div class="card-actions"><span class="{{ status_badge($transaction->status) }}">{{ status_label($transaction->status) }}</span>
<span class="{{ status_badge($transaction->payment_status) }}">{{ status_label($transaction->payment_status) }}</span></div></div>
<div class="table-responsive"><table class="table card-table"><thead><tr><th>Item</th><th>Kategori</th><th>Harga</th><th>Qty</th><th class="text-end">Subtotal</th>@if(auth()->user()->isAdmin())<th class="text-end">Refund</th>@endif</tr></thead><tbody>
@foreach($transaction->items as $item)<tr class="{{ $item->is_refunded ? 'item-refunded' : '' }}">
<td><span class="fw-semibold item-name">{{ $item->product_name }}</span>
@if($item->is_refunded)<span class="badge bg-red-lt text-red ms-1">REFUND {{ rupiah($item->refund_amount) }}</span>
<div class="text-secondary small">Di-refund {{ tgl_id($item->refunded_at) }} · Alasan: {{ $item->refund_reason }}</div>@endif</td>
<td>{{ status_label($item->category) }}</td>
<td class="money">{{ rupiah($item->price) }}</td><td>{{ $item->qty }}</td><td class="money text-end">{{ rupiah($item->subtotal) }}</td>
@if(auth()->user()->isAdmin())<td class="text-end text-nowrap">
@if($item->is_refunded)<span class="text-secondary small">Sudah refund</span>
@elseif($transaction->status !== 'batal')
<button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#refund-item-{{ $item->id }}"><i class="ti ti-arrow-back-up"></i> Refund</button>
@else<span class="text-secondary small">Nota batal</span>@endif
</td>@endif</tr>@endforeach
</tbody></table></div>
@if($transaction->refunded_at)
<div class="alert alert-danger m-3 mb-0"><i class="ti ti-receipt-refund me-2"></i>Nota ini sudah di-refund/batal semua pada {{ tgl_id($transaction->refunded_at, true) }}. Alasan: {{ $transaction->refund_reason }}</div>
@endif<div class="card-body border-top">
<div class="row"><div class="col-md-6 text-secondary">
<div>Tanggal ambil: <strong class="text-body">{{ tgl_id($transaction->pickup_date,true) }}</strong></div>
<div>Metode bayar: <strong class="text-body">{{ $transaction->payment_method ? status_label($transaction->payment_method) : '-' }}</strong></div>
@if($transaction->notes)<div>Catatan: {{ $transaction->notes }}</div>@endif</div>
<div class="col-md-6"><div class="d-flex justify-content-between"><span class="text-secondary">Subtotal</span><span class="money">{{ rupiah($transaction->subtotal) }}</span></div>
<div class="d-flex justify-content-between"><span class="text-secondary">Diskon</span><span class="money">- {{ rupiah($transaction->discount) }}</span></div>
<div class="d-flex justify-content-between fw-bold fs-3 border-top mt-2 pt-2"><span>Total</span><span class="money">{{ rupiah($transaction->total) }}</span></div>
<div class="d-flex justify-content-between"><span class="text-secondary">Dibayar</span><span class="money text-green">{{ rupiah($transaction->paid_amount) }}</span></div>
<div class="d-flex justify-content-between fw-semibold"><span>Sisa</span><span class="money {{ $transaction->remaining>0?'text-red':'text-green' }}">{{ rupiah($transaction->remaining) }}</span></div>
@if($transaction->overpaid > 0)
<div class="alert alert-warning mt-3 mb-0"><i class="ti ti-cash me-2"></i><strong>Kelebihan bayar {{ rupiah($transaction->overpaid) }}</strong> — uang ini perlu dikembalikan ke pelanggan (akibat refund).</div>
@endif</div></div>
</div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eye me-2"></i>Resep Kacamata</h3></div><div class="table-responsive">
<table class="table card-table text-center"><thead><tr><th class="text-start"></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td class="fw-semibold text-start">OD (Kanan)</td><td>{{ $transaction->od_sph ?? '-' }}</td><td>{{ $transaction->od_cyl ?? '-' }}</td><td>{{ $transaction->od_axis ?? '-' }}</td><td>{{ $transaction->od_add ?? '-' }}</td></tr>
<tr><td class="fw-semibold text-start">OS (Kiri)</td><td>{{ $transaction->os_sph ?? '-' }}</td><td>{{ $transaction->os_cyl ?? '-' }}</td><td>{{ $transaction->os_axis ?? '-' }}</td><td>{{ $transaction->os_add ?? '-' }}</td></tr>
</tbody></table></div><div class="card-body border-top">PD: <strong>{{ $transaction->pd ? $transaction->pd.' mm' : '-' }}</strong></div></div>
<div class="card"><div class="card-header"><h3 class="card-title"><i class="ti ti-receipt me-2"></i>Riwayat Pembayaran</h3></div><div class="table-responsive">
<table class="table card-table"><thead><tr><th>Tanggal</th><th>Metode</th><th>Detail</th><th class="text-end">Nominal Tercatat</th></tr></thead><tbody>
@forelse($transaction->payments as $pay)<tr><td class="text-nowrap">{{ tgl_id($pay->paid_at) }}
@if($pay->user)<div class="text-secondary small">oleh {{ $pay->user->name }}</div>@endif</td>
<td><span class="fw-semibold">{{ $pay->summary_label }}</span></td>
<td>@forelse($pay->detail_lines as $line)<div>{{ $line }}</div>@empty<span class="text-secondary">-</span>@endforelse</td>
<td class="money text-end fw-semibold">{{ rupiah($pay->amount) }}</td></tr>
@empty<tr><td colspan="4"><div class="empty">Belum ada pembayaran.</div></td></tr>@endforelse</tbody></table></div></div>
</div>
<div class="col-lg-4">
<div class="card mb-3"><div class="card-header"><h3 class="card-title">Status Pengerjaan</h3></div><div class="card-body">
<form method="post" action="{{ route('transactions.status',$transaction) }}">@csrf @method('PATCH')
@php $statusOptions = auth()->user()->isAdmin()
    ? \App\Models\Transaction::STATUSES
    : array_diff_key(\App\Models\Transaction::STATUSES, ['batal' => true]); @endphp
<select name="status" class="form-select mb-3">@foreach($statusOptions as $k=>$v)
<option value="{{ $k }}" @selected($transaction->status===$k)>{{ $v }}</option>@endforeach</select>
<button class="btn btn-primary w-100" @disabled($transaction->status==='batal')>Perbarui Status</button>
@if(auth()->user()->isAdmin())
<div class="form-hint mt-2">Memilih <strong>Batal</strong> akan mengembalikan stok item ke produk.</div>
@else
<div class="form-hint mt-2">Pembatalan &amp; refund hanya bisa dilakukan Admin (petugas RO).</div>
@endif</form></div></div>
@if($transaction->remaining > 0 && $transaction->status !== 'batal')
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-cash me-2"></i>Pembayaran / Pelunasan Kasir</h3></div><div class="card-body">
<div class="d-flex justify-content-between mb-2"><span class="text-secondary">Total</span><strong class="money">{{ rupiah($transaction->total) }}</strong></div>
<div class="d-flex justify-content-between mb-3"><span class="text-secondary">Sudah Dibayar</span><strong class="money text-green">{{ rupiah($transaction->paid_amount) }}</strong></div>
<form method="post" action="{{ route('transactions.payments.store',$transaction) }}">@csrf
@include('transactions.partials.cashier-payment', ['mode' => 'pay', 'due' => (float) $transaction->remaining])
<div class="d-grid gap-3 mt-4">
<button class="btn btn-success btn-lg py-2"><i class="ti ti-cash"></i> Bayar / Lunasi</button>
<a href="{{ route('transactions.show',$transaction) }}" class="btn btn-outline-secondary py-2">Batal</a>
</div>
</form></div></div>@endif
@if($transaction->status !== 'batal' && $transaction->has_active_items && auth()->user()->isAdmin())
<div class="card mb-3 border-danger" id="refund"><div class="card-header"><h3 class="card-title"><i class="ti ti-receipt-refund me-2"></i>Refund / Batal Semua 1 Nota</h3></div><div class="card-body">
<p class="text-secondary small">Semua item aktif di-refund, stok kembali, dan nota menjadi <strong>Batal</strong>. Tindakan ini tidak bisa dibatalkan.</p>
<form method="post" action="{{ route('transactions.refund-all',$transaction) }}"
  onsubmit="return confirm('Refund/batal semua nota {{ $transaction->code }}? Semua stok item aktif akan dikembalikan.')">
@csrf
<div class="mb-3"><label class="form-label required">Alasan Refund / Batal Nota</label>
<textarea name="reason" rows="2" class="form-control" required placeholder="mis. pelanggan membatalkan pesanan"></textarea></div>
<button class="btn btn-danger w-100"><i class="ti ti-receipt-refund"></i> Refund / Batal Semua Nota</button></form></div></div>
@endif
@if(auth()->user()->isAdmin())<div class="card"><div class="card-body">
<form method="post" action="{{ route('transactions.destroy',$transaction) }}" onsubmit="return confirm('Hapus transaksi ini? Stok akan dikembalikan bila belum.')">
@csrf @method('DELETE')<button class="btn btn-outline-danger w-100"><i class="ti ti-trash"></i> Hapus Transaksi</button></form>
</div></div>@endif
</div></div>
@foreach($transaction->items as $item)
@if(!$item->is_refunded && $transaction->status !== 'batal' && auth()->user()->isAdmin())
<div class="modal modal-blur fade" id="refund-item-{{ $item->id }}" tabindex="-1" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered"><div class="modal-content">
<form method="post" action="{{ route('transactions.items.refund', [$transaction, $item]) }}">
@csrf
<div class="modal-header"><h5 class="modal-title">Refund Item</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<p>Refund <strong>{{ $item->product_name }}</strong> senilai <strong>{{ rupiah($item->subtotal) }}</strong>?
Stok produk akan kembali +{{ $item->qty }} dan total nota dihitung ulang.</p>
<div class="mb-3"><label class="form-label required">Alasan Refund</label>
<textarea name="reason" rows="2" class="form-control" required placeholder="mis. frame tidak cocok, tukar model"></textarea></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
<button class="btn btn-danger"><i class="ti ti-arrow-back-up"></i> Ya, Refund Item</button></div>
</form></div></div></div>
@endif
@endforeach
@endsection

@push('scripts')
<script src="{{ asset('js/simo-printer.js') }}"></script>
<script>
(function(){
  var settings={enabled:@json(($settings['printer_enabled']??'0')=='1'),
    paperWidth:@json($settings['printer_paper_width']??'58'),
    autoPrint:@json(($settings['printer_auto_print']??'0')=='1'),
    copies:@json((int)($settings['printer_copies']??1)),
    autoCut:@json(($settings['printer_auto_cut']??'1')=='1'),
    cashDrawer:@json(($settings['printer_cash_drawer']??'0')=='1'),
    printerName:@json($settings['printer_name']??''),printerId:@json($settings['printer_id']??'')};
  @php
    $printerData=[
      'business'=>$settings['business_name'] ?: 'SIMO Optikal',
      'address'=>($settings['receipt_show_address']??'1')=='1' ? $settings['business_address'] : '',
      'phone'=>($settings['receipt_show_phone']??'1')=='1' ? trim(($settings['business_phone']??'').' '.($settings['business_whatsapp']??'')) : '',
      'header'=>$settings['receipt_header']??'','code'=>$transaction->code,
      'logoUrl'=>receipt_logo_url($settings) ?? '',
      'date'=>tgl_id($transaction->transaction_date),
      'cashier'=>$transaction->user?->name ?? '-',
      'customer'=>$transaction->customer?->name,'customerPhone'=>$transaction->customer?->phone ?? '',
      'pickup'=>tgl_id($transaction->pickup_date),
      'statusText'=>status_label($transaction->status),
      'items'=>$transaction->items->map(fn($i)=>['name'=>$i->product_name,'qty'=>$i->qty,
        'unitPriceText'=>rupiah($i->price),'subtotalText'=>rupiah($i->subtotal),'refunded'=>(bool)$i->is_refunded])->all(),
      'subtotalText'=>rupiah($transaction->subtotal),
      'discountText'=>$transaction->discount>0?rupiah($transaction->discount):'',
      'totalText'=>rupiah($transaction->total),
      'payments'=>$transaction->payments->map(fn($pay)=>[
        'label'=>$pay->summary_label,'amountText'=>rupiah($pay->amount),
        'refLabel'=>$pay->payment_method==='edc'?'Approval/Trace':'No. Ref',
        'ref'=>$pay->reference_number??'',
        'cardText'=>trim(($pay->card_type??'').($pay->card_last4?' ****'.$pay->card_last4:'')),
        'cashText'=>$pay->cash_received!==null?rupiah($pay->cash_received):'',
        'changeText'=>rupiah($pay->change_amount??0)])->all(),
      'paidText'=>rupiah($transaction->paid_amount),
      'remainingText'=>$transaction->remaining>0?rupiah($transaction->remaining):'',
      'excessText'=>$transaction->overpaid>0?rupiah($transaction->overpaid):'',
      'cancelled'=>$transaction->status==='batal',
      'rx'=>['od'=>['sph'=>$transaction->od_sph,'cyl'=>$transaction->od_cyl,'axis'=>$transaction->od_axis,'add'=>$transaction->od_add],
             'os'=>['sph'=>$transaction->os_sph,'cyl'=>$transaction->os_cyl,'axis'=>$transaction->os_axis,'add'=>$transaction->os_add],
             'pd'=>$transaction->pd],
      'footer'=>$settings['receipt_footer'] ?: 'Barang yang sudah dibeli tidak bisa dikembalikan, kecuali ada perjanjian/garansi. Terima kasih.'];
  @endphp
  var data=@json($printerData);
  async function printBluetooth(){
    if(!window.SimoPrinter||!SimoPrinter.supported()){
      alert('Browser ini tidak mendukung Web Bluetooth. Gunakan Chrome Android/desktop, atau Cetak Nota biasa.');return;
    }
    try{
      await SimoPrinter.printReceipt(data,settings);
      SimoPrinter.saveLocal(Object.assign(SimoPrinter.getSettings(settings),{enabled:true}));
      alert('Nota terkirim ke printer Bluetooth.');
    }catch(e){alert(e.message||'Cetak Bluetooth gagal.');}
  }
  ['btnPrintBluetooth','btnPrintBluetooth2'].forEach(function(id){
    var b=document.getElementById(id); if(b) b.addEventListener('click',printBluetooth);
  });
  async function printRawbt(){
    try{await SimoPrinter.printRawbt(data,settings);}
    catch(e){alert('Cetak RawBT gagal. Pasang RawBT dari Play Store, lalu pair printer di aplikasi RawBT.');}
  }
  ['btnPrintRawbt','btnPrintRawbt2'].forEach(function(id){
    var b=document.getElementById(id); if(b) b.addEventListener('click',printRawbt);
  });
  @if(session('auto_print_tx')==$transaction->id)
  // Cetak otomatis setelah pembayaran (bila aktif & printer sudah terhubung)
  (async function(){
    if(!window.SimoPrinter) return;
    var s=SimoPrinter.getSettings(settings);
    if(s.enabled&&s.autoPrint){
      try{await SimoPrinter.printReceipt(data,settings,{allowPicker:false});}
      catch(e){console.warn('Auto-print gagal (sambung ulang otomatis tidak berhasil):',e);}
    }
  })();
  @endif
})();
</script>
@endpush
