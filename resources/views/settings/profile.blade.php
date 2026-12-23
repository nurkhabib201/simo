@extends('layouts.app')@section('title','Profil Usaha')
@section('content')
<div class="page-header"><div class="page-pretitle">Pengaturan</div><h2 class="page-title">Profil Usaha</h2>
<div class="text-secondary mt-1">Data usaha ini tampil di nota/struk pelanggan.</div></div>
<div class="card"><form method="post" action="{{ route('settings.profile.update') }}">@csrf @method('PUT')
<div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Nama Usaha</label><input name="business_name" value="{{ old('business_name',$settings['business_name']) }}" class="form-control @error('business_name') is-invalid @enderror" required placeholder="SIMO Optikal">@error('business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label">Nama Pemilik</label><input name="business_owner" value="{{ old('business_owner',$settings['business_owner']) }}" class="form-control"></div>
<div class="col-12"><label class="form-label">Alamat</label><textarea name="business_address" rows="2" class="form-control" placeholder="Jl. …">{{ old('business_address',$settings['business_address']) }}</textarea></div>
<div class="col-md-4"><label class="form-label">Telepon</label><input name="business_phone" value="{{ old('business_phone',$settings['business_phone']) }}" class="form-control" placeholder="021-xxxxxxx"></div>
<div class="col-md-4"><label class="form-label">WhatsApp</label><input name="business_whatsapp" value="{{ old('business_whatsapp',$settings['business_whatsapp']) }}" class="form-control" placeholder="08xxxxxxxxxx"></div>
<div class="col-md-4"><label class="form-label">Email</label><input type="email" name="business_email" value="{{ old('business_email',$settings['business_email']) }}" class="form-control @error('business_email') is-invalid @enderror">@error('business_email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label">Jam Operasional</label><input name="business_hours" value="{{ old('business_hours',$settings['business_hours']) }}" class="form-control" placeholder="Senin–Sabtu 09.00–20.00"></div>
<div class="col-md-6"><label class="form-label">NPWP (opsional)</label><input name="business_npwp" value="{{ old('business_npwp',$settings['business_npwp']) }}" class="form-control"></div>
</div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan Profil Usaha</button></div>
</form></div>@endsection
