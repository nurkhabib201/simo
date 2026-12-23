@extends('layouts.app')@section('title', $examination->exists ? 'Ubah Rekam Medis' : 'Pemeriksaan Baru')
@section('content')
<div class="page-header"><div class="page-pretitle">Rekam Medis</div>
<h2 class="page-title">{{ $examination->exists ? 'Ubah Rekam Medis' : 'Pemeriksaan Baru' }}</h2></div>
<form method="post" action="{{ $examination->exists ? route('eye-examinations.update',$examination) : route('eye-examinations.store') }}">
@csrf @if($examination->exists)@method('PUT')@endif
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-user me-2"></i>Pelanggan & Pemeriksaan</h3></div><div class="card-body"><div class="row g-3">
<div class="col-md-6"><label class="form-label required">Pelanggan</label>
@include('partials.searchable-select', [
    'name' => 'customer_id', 'required' => true, 'selected' => old('customer_id', $examination->customer_id),
    'placeholder' => 'Ketik nama / no HP pelanggan…',
    'options' => $customers->map(fn ($c) => [
        'value' => $c->id, 'label' => $c->name,
        'sub' => $c->phone ?: 'Tanpa no HP', 'search' => $c->name.' '.$c->phone,
    ])->all(),
])</div>
<div class="col-md-3"><label class="form-label required">Tanggal Pemeriksaan</label>
<input type="date" name="examined_at" value="{{ old('examined_at', optional($examination->examined_at)->format('Y-m-d')) }}" class="form-control" required></div>
<div class="col-md-3"><label class="form-label">Pemeriksa</label>
<select name="user_id" class="form-select"><option value="">— Pilih pemeriksa —</option>
@foreach($examiners as $u)<option value="{{ $u->id }}" @selected(old('user_id',$examination->user_id)==$u->id)>{{ $u->name }}{{ $u->position ? ' · '.$u->position : '' }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Keluhan</label>
<textarea name="complaint" rows="2" class="form-control" placeholder="Mis. mata cepat lelah saat membaca, pandangan buram jauh…">{{ old('complaint',$examination->complaint) }}</textarea></div>
<div class="col-md-3"><label class="form-label">Visus OD (Kanan)</label>
<input name="visus_od" value="{{ old('visus_od',$examination->visus_od) }}" class="form-control" placeholder="Mis. 6/12"></div>
<div class="col-md-3"><label class="form-label">Visus OS (Kiri)</label>
<input name="visus_os" value="{{ old('visus_os',$examination->visus_os) }}" class="form-control" placeholder="Mis. 6/9"></div>
</div></div></div>
<div class="card mb-3"><div class="card-header"><h3 class="card-title"><i class="ti ti-eye me-2"></i>Hasil Refraksi / Resep</h3></div><div class="card-body">
<div class="table-responsive"><table class="table rx-table align-middle"><thead><tr><th></th><th>SPH</th><th>CYL</th><th>AXIS</th><th>ADD</th></tr></thead><tbody>
<tr><td class="fw-semibold text-start">OD (Kanan)</td>
@foreach(['od_sph','od_cyl','od_axis','od_add'] as $f)<td><input name="{{ $f }}" value="{{ old($f,$examination->$f) }}" type="number" step="{{ str_contains($f,'axis')?'1':'0.25' }}" class="form-control" placeholder="0.00"></td>@endforeach</tr>
<tr><td class="fw-semibold text-start">OS (Kiri)</td>
@foreach(['os_sph','os_cyl','os_axis','os_add'] as $f)<td><input name="{{ $f }}" value="{{ old($f,$examination->$f) }}" type="number" step="{{ str_contains($f,'axis')?'1':'0.25' }}" class="form-control" placeholder="0.00"></td>@endforeach</tr>
</tbody></table></div>
<div class="row g-3">
<div class="col-md-3"><label class="form-label">PD (mm)</label><input type="number" step="0.5" name="pd" value="{{ old('pd',$examination->pd) }}" class="form-control" placeholder="62"></div>
<div class="col-md-3"><label class="form-label">Kontrol Berikutnya</label><input type="date" name="next_control_date" value="{{ old('next_control_date', optional($examination->next_control_date)->format('Y-m-d')) }}" class="form-control"></div>
<div class="col-md-6"><label class="form-label">Rekomendasi</label><input name="recommendation" value="{{ old('recommendation',$examination->recommendation) }}" class="form-control" placeholder="Mis. lensa anti radiasi, kontrol 6 bulan lagi…"></div>
<div class="col-12"><label class="form-label">Catatan Pemeriksaan</label><textarea name="notes" rows="2" class="form-control">{{ old('notes',$examination->notes) }}</textarea></div>
</div></div>
<div class="card-footer d-flex gap-2 flex-wrap"><button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Simpan Rekam Medis</button>
<a href="{{ route('eye-examinations.index') }}" class="btn btn-outline-secondary">Batal</a></div></div>
</form>
@endsection
