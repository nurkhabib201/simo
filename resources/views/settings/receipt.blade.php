@extends('layouts.app')@section('title','Pengaturan Struk')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">Pengaturan Struk / Nota</h2>
<div class="text-secondary mt-1">Logo & teks nota.</div></div>
<div class="row row-cards"><div class="col-lg-7">
<div class="card"><form method="post" action="{{ route('settings.receipt.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
<div class="card-body"><div class="row g-3">
<div class="col-12"><label class="form-label">Logo Usaha</label>
@if(!empty($settings['receipt_logo']))
<div class="mb-2"><img src="{{ asset('storage/'.$settings['receipt_logo']) }}" alt="Logo usaha" style="max-height:72px;max-width:200px;object-fit:contain" class="border rounded p-2 bg-white"></div>
<label class="form-check mb-2"><input type="checkbox" name="remove_logo" value="1" class="form-check-input"><span class="form-check-label">Hapus logo saat ini</span></label>
@endif
<input type="file" name="logo" accept="image/*" class="form-control @error('logo') is-invalid @enderror">
@error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div class="form-hint">JPG/PNG/WebP/GIF, maksimal 2 MB. Kosong = logo SIMO. Pastikan <code>php artisan storage:link</code> sudah dijalankan agar logo upload tampil.</div></div>
<div class="col-12"><label class="form-label">Teks Header Struk</label><input name="receipt_header" value="{{ old('receipt_header',$settings['receipt_header']) }}" class="form-control" placeholder="Terima kasih sudah berkunjung"></div>
<div class="col-12"><label class="form-label">Teks Footer Struk</label><textarea name="receipt_footer" rows="3" class="form-control">{{ old('receipt_footer',$settings['receipt_footer']) }}</textarea></div>
<div class="col-md-4"><label class="form-label required">Lebar Kertas</label>
<select name="receipt_paper_width" class="form-select">
<option value="58" @selected(old('receipt_paper_width',$settings['receipt_paper_width'])=='58')>58 mm (thermal kecil)</option>
<option value="80" @selected(old('receipt_paper_width',$settings['receipt_paper_width'])=='80')>80 mm (thermal / nota)</option>
</select></div>
<div class="col-md-8 d-flex flex-column justify-content-end gap-2">
<label class="form-check form-switch"><input type="checkbox" name="receipt_show_logo" value="1" class="form-check-input" @checked(old('receipt_show_logo',$settings['receipt_show_logo'])=='1')><span class="form-check-label">Tampilkan logo di struk</span></label>
<label class="form-check form-switch"><input type="checkbox" name="receipt_show_address" value="1" class="form-check-input" @checked(old('receipt_show_address',$settings['receipt_show_address'])=='1')><span class="form-check-label">Tampilkan alamat usaha</span></label>
<label class="form-check form-switch"><input type="checkbox" name="receipt_show_phone" value="1" class="form-check-input" @checked(old('receipt_show_phone',$settings['receipt_show_phone'])=='1')><span class="form-check-label">Tampilkan telepon / WhatsApp</span></label>
</div>
</div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan Pengaturan Struk</button></div>
</form></div></div>
<div class="col-lg-5"><div class="card"><div class="card-header"><h3 class="card-title">Preview Struk</h3></div><div class="card-body" style="background:#f6f7f9">
@php $w = ($settings['receipt_paper_width'] ?? '80') == '58' ? '232px' : '320px'; @endphp
<div class="receipt-preview" style="width:{{ $w }}">
@if(receipt_logo_url($settings))<img class="rp-logo" src="{{ receipt_logo_url($settings) }}" alt="Logo">@endif
<div class="rp-name">{{ $settings['business_name'] ?: 'SIMO Optikal' }}</div>
@if(($settings['receipt_show_address'] ?? '1')=='1' && $settings['business_address'])<div class="rp-sub">{{ $settings['business_address'] }}</div>@endif
@if(($settings['receipt_show_phone'] ?? '1')=='1' && ($settings['business_phone'] || $settings['business_whatsapp']))<div class="rp-sub">Telp/WA: {{ trim(($settings['business_phone'] ?? '').(($settings['business_phone'] && $settings['business_whatsapp']) ? ' / ' : '').($settings['business_whatsapp'] ?? '')) }}</div>@endif
@if($settings['receipt_header'])<div class="rp-sub" style="margin-top:4px">{{ $settings['receipt_header'] }}</div>@endif
<div class="rp-sep-eq"></div>
<div class="rp-row"><span>No. Nota</span><span>TRX-20261223-001</span></div>
<div class="rp-row"><span>Tanggal</span><span>Rabu, 23 Desember 2026</span></div>
<div class="rp-row"><span>Kasir</span><span>Kasir Magang</span></div>
<div class="rp-row"><span>Pelanggan</span><span>Budi Santoso</span></div>
<div class="rp-row"><span>Tanggal Ambil</span><span>Jumat, 25 Desember 2026</span></div>
<div class="rp-row"><span>Status</span><span>Diproses</span></div>
<div class="rp-sep"></div>
<div>Frame Aviator Hitam</div>
<div class="rp-row"><span>&nbsp;&nbsp;1 x Rp450.000</span><span>Rp450.000</span></div>
<div>Lensa Anti Radiasi Bluecut</div>
<div class="rp-row"><span>&nbsp;&nbsp;1 x Rp425.000</span><span>Rp425.000</span></div>
<div class="rp-sep"></div>
<div class="rp-row"><span>Subtotal</span><span>Rp875.000</span></div>
<div class="rp-row rp-total"><span>TOTAL</span><span>Rp875.000</span></div>
<div class="rp-row"><span>Bayar QRIS Bank Jateng</span><span>Rp875.000</span></div>
<div class="rp-row"><span>&nbsp;&nbsp;No. Ref</span><span>QRIS-JTG-001</span></div>
<div class="rp-row"><strong>Total Dibayar</strong><strong>Rp875.000</strong></div>
<div class="rp-sep"></div>
<div class="rp-stamp">★ LUNAS ★</div>
<div class="rp-sep"></div>
<div><strong>RESEP MATA</strong></div>
<table class="rp-rx"><thead><tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td>OD</td><td>-2.25</td><td>-0.50</td><td>180</td><td>0.00</td></tr>
<tr><td>OS</td><td>-2.00</td><td>-0.25</td><td>175</td><td>0.00</td></tr>
</tbody></table>
<div>PD: <strong>62 mm</strong></div>
<div class="rp-sep-eq"></div>
<div class="rp-footer">{{ $settings['receipt_footer'] ?: 'Barang yang sudah dibeli tidak bisa dikembalikan, kecuali ada perjanjian/garansi. Terima kasih.' }}</div>
</div>
<div class="text-secondary small text-center mt-3">Preview {{ $settings['receipt_paper_width'] }}mm memakai pengaturan tersimpan. Simpan dulu untuk melihat perubahan.</div>
</div></div></div></div>
@endsection
