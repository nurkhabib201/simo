@extends('layouts.app')@section('title','Printer Bluetooth')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">Printer Bluetooth</h2>
<div class="text-secondary mt-1">Cetak nota ke printer thermal Bluetooth.</div></div>
<div class="row row-cards">
<div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title"><i class="ti ti-bluetooth me-2"></i>Koneksi Printer</h3></div>
<div class="card-body">
<div class="alert alert-info" id="btStatus" style="white-space:pre-line">Memeriksa dukungan Bluetooth…</div>
@if(!empty($settings['printer_name']))<div class="text-secondary small mb-2">Printer terakhir: <strong>{{ $settings['printer_name'] }}</strong></div>@endif
<div class="d-flex gap-2 flex-wrap">
<button type="button" class="btn btn-primary" id="btnConnectPrinter"><i class="ti ti-bluetooth-connected"></i> Hubungkan Printer</button>
<button type="button" class="btn btn-outline-primary" id="btnTestPrinter"><i class="ti ti-printer"></i> Tes Cetak</button>
<button type="button" class="btn btn-outline-primary" id="btnTestRawbt">Cetak RawBT</button>
<button type="button" class="btn btn-ghost" id="btnDisconnectPrinter">Putuskan</button>
</div>
<p class="text-secondary small mt-3 mb-0">Printer 58mm lama sering hanya Bluetooth Classic/SPP dan gagal di Web Bluetooth. Cadangannya: pasang <a href="https://play.google.com/store/apps/details?id=ru.a402d.rawbtprinter" target="_blank" rel="noopener">RawBT dari Play Store</a>, pair printer di aplikasi RawBT, lalu pakai tombol Cetak RawBT. Safari iOS: Cetak Browser. Kasir boleh mencetak; setting hanya diubah Admin.</p>
</div></div></div>
<div class="col-lg-6"><div class="card">
<form method="post" action="{{ route('settings.printer.update') }}">@csrf @method('PUT')
<input type="hidden" name="printer_name" id="printerName" value="{{ old('printer_name',$settings['printer_name']) }}">
<input type="hidden" name="printer_id" id="printerId" value="{{ old('printer_id',$settings['printer_id']) }}">
<div class="card-header"><h3 class="card-title"><i class="ti ti-settings me-2"></i>Setting Cetak</h3></div>
<div class="card-body"><div class="row g-3">
<div class="col-12 d-flex flex-column gap-2">
<label class="form-check form-switch"><input type="checkbox" name="printer_enabled" value="1" class="form-check-input" @checked(old('printer_enabled',$settings['printer_enabled'])=='1')><span class="form-check-label">Aktifkan printer Bluetooth</span></label>
<label class="form-check form-switch"><input type="checkbox" name="printer_auto_print" value="1" class="form-check-input" @checked(old('printer_auto_print',$settings['printer_auto_print'])=='1')><span class="form-check-label">Cetak otomatis setelah pembayaran</span></label>
<label class="form-check form-switch"><input type="checkbox" name="printer_auto_cut" value="1" class="form-check-input" @checked(old('printer_auto_cut',$settings['printer_auto_cut'])=='1')><span class="form-check-label">Auto cut (potong kertas)</span></label>
<label class="form-check form-switch"><input type="checkbox" name="printer_cash_drawer" value="1" class="form-check-input" @checked(old('printer_cash_drawer',$settings['printer_cash_drawer'])=='1')><span class="form-check-label">Buka cash drawer saat cetak</span></label>
</div>
<div class="col-6"><label class="form-label required">Lebar Kertas</label>
<select name="printer_paper_width" class="form-select">
<option value="58" @selected(old('printer_paper_width',$settings['printer_paper_width'])=='58')>58 mm (default)</option>
<option value="80" @selected(old('printer_paper_width',$settings['printer_paper_width'])=='80')>80 mm</option>
</select></div>
<div class="col-6"><label class="form-label required">Jumlah Salinan</label>
<input type="number" name="printer_copies" min="1" max="5" value="{{ old('printer_copies',$settings['printer_copies']) }}" class="form-control"></div>
</div></div>
<div class="card-footer"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan Setting Printer</button></div>
</form></div></div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/simo-printer.js') }}"></script>
<script>
(function(){
  var serverDefaults={enabled:@json(($settings['printer_enabled']??'0')=='1'),
    paperWidth:@json($settings['printer_paper_width']??'58'),
    autoPrint:@json(($settings['printer_auto_print']??'0')=='1'),
    copies:@json((int)($settings['printer_copies']??1)),
    autoCut:@json(($settings['printer_auto_cut']??'1')=='1'),
    cashDrawer:@json(($settings['printer_cash_drawer']??'0')=='1'),
    printerName:@json($settings['printer_name']??''),printerId:@json($settings['printer_id']??'')};
  var statusEl=document.getElementById('btStatus');
  function show(msg,ok){statusEl.textContent=msg;statusEl.className='alert '+(ok?'alert-success':'alert-info');}
  if(!window.SimoPrinter){show('Modul printer belum termuat.',false);return;}
  SimoPrinter.onStatus(function(st){show(st.label,st.state==='connected');});
  document.getElementById('btnConnectPrinter').addEventListener('click',async function(){
    try{var r=await SimoPrinter.connect();
      document.getElementById('printerName').value=r.name;
      document.getElementById('printerId').value=r.id;
      var en=document.querySelector('input[name=printer_enabled]'); if(en) en.checked=true;
      show('Terhubung: '+r.name+'. Klik Simpan Setting Printer untuk menyimpan.',true);
    }catch(e){show(e.message||'Gagal menghubungkan printer.',false);}
  });
  document.getElementById('btnTestRawbt').addEventListener('click',async function(){
    try{await SimoPrinter.testPrintRawbt(serverDefaults,@json($settings['business_name'] ?: 'SIMO Optikal'),@json(receipt_logo_url($settings) ?? ''));
      show('Tes cetak dikirim ke RawBT. Bila RawBT belum terpasang, Anda diarahkan ke Play Store.',true);
    }catch(e){show('RawBT gagal. Pasang RawBT dari Play Store, lalu pair printer di aplikasi RawBT.',false);}
  });
  document.getElementById('btnDisconnectPrinter').addEventListener('click',function(){
    SimoPrinter.disconnect();show('Printer diputuskan.',false);
  });
  document.getElementById('btnTestPrinter').addEventListener('click',async function(){
    try{
      await SimoPrinter.testPrint(serverDefaults,@json($settings['business_name'] ?: 'SIMO Optikal'),@json(receipt_logo_url($settings) ?? ''));
      document.getElementById('printerName').value=SimoPrinter.getSettings().printerName||'';
      document.getElementById('printerId').value=SimoPrinter.getSettings().printerId||'';
      var en2=document.querySelector('input[name=printer_enabled]'); if(en2) en2.checked=true;
      show('Tes cetak terkirim ke printer. Koneksi tetap tersambung untuk Cetak Ulang.',true);
      fetch(@json(route('settings.printer.test-log')),{method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token())},
        body:JSON.stringify({printer_name:SimoPrinter.getSettings().printerName||''})}).catch(function(){});
    }catch(e){show(e.message||'Tes cetak gagal.',false);}
  });
})();
</script>
@endpush
