<?php
if (!function_exists('rupiah')) {
    function rupiah($value): string {
        return 'Rp' . number_format((float) $value, 0, ',', '.');
    }
}
if (!function_exists('tgl_id')) {
    function tgl_id($date, bool $withDay = false): string {
        if (!$date) return '-';
        $d = $date instanceof \DateTimeInterface ? \Carbon\Carbon::instance(\DateTime::createFromInterface($date)) : \Carbon\Carbon::parse($date);
        return $d->locale('id')->translatedFormat($withDay ? 'l, d F Y' : 'd M Y');
    }
}
if (!function_exists('status_label')) {
    function status_label(?string $s): string {
        return [
            'diterima'=>'Diterima','diproses'=>'Diproses','selesai'=>'Selesai','diambil'=>'Diambil','batal'=>'Batal',
            'belum_bayar'=>'Belum Bayar','sebagian'=>'DP / Sebagian','lunas'=>'Lunas',
            'frame'=>'Frame','lensa'=>'Lensa','softlens'=>'Softlens','aksesori'=>'Aksesori',
            'tunai'=>'Tunai','transfer'=>'Transfer','qris'=>'QRIS','edc'=>'EDC Bank','kartu'=>'Kartu Debit/Kredit','lainnya'=>'Lainnya',
            'debit'=>'Debit','kredit'=>'Kredit',
        ][$s] ?? ucfirst(str_replace('_',' ', (string)$s));
    }
}
if (!function_exists('status_badge')) {
    function status_badge(?string $s): string {
        return [
            'diterima'=>'badge bg-blue-lt text-blue','diproses'=>'badge bg-yellow-lt text-yellow',
            'selesai'=>'badge bg-teal-lt text-teal','diambil'=>'badge bg-green-lt text-green','batal'=>'badge bg-red-lt text-red',
            'belum_bayar'=>'badge bg-red-lt text-red','sebagian'=>'badge bg-orange-lt text-orange','lunas'=>'badge bg-green-lt text-green',
        ][$s] ?? 'badge bg-secondary-lt';
    }
}

if (!function_exists('simo_setting')) {
    function simo_setting(string $key, $default = null): ?string {
        return \App\Models\Setting::getValue($key, $default);
    }
}
if (!function_exists('receipt_logo_url')) {
    function receipt_logo_url(array $settings): ?string {
        if (($settings['receipt_show_logo'] ?? '1') !== '1') return null;
        $logo = $settings['receipt_logo'] ?? '';
        // Logo usaha upload bila ada; bila belum, logo/icon SIMO.
        return $logo ? asset('storage/'.$logo) : asset('images/simo-logo.svg');
    }
}

if (!function_exists('rx_summary')) {
    /** Ringkas resep OD/OS dari transaksi / rekam medis: "OD -2.25 / -0.50 x180 · OS -2.00 · PD 62". */
    function rx_summary($r): string {
        $fmt = fn ($v) => $v === null || $v === '' ? null : number_format((float) $v, 2, '.', '');
        $eye = function ($sph, $cyl, $axis, $add) use ($fmt) {
            $parts = array_filter([$fmt($sph), $fmt($cyl)], fn ($x) => $x !== null);
            if (!$parts && $add === null) return null;
            $txt = $parts ? implode(' / ', $parts) : '-';
            if ($axis !== null && $axis !== '') $txt .= ' x'.$axis;
            if ($add !== null && $add !== '') $txt .= ' Add '.$fmt($add);
            return $txt;
        };
        $od = $eye($r->od_sph ?? null, $r->od_cyl ?? null, $r->od_axis ?? null, $r->od_add ?? null);
        $os = $eye($r->os_sph ?? null, $r->os_cyl ?? null, $r->os_axis ?? null, $r->os_add ?? null);
        $out = [];
        if ($od) $out[] = 'OD '.$od;
        if ($os) $out[] = 'OS '.$os;
        if (!empty($r->pd)) $out[] = 'PD '.rtrim(rtrim(number_format((float) $r->pd, 2, '.', ''), '0'), '.');
        return $out ? implode(' · ', $out) : 'Tanpa resep';
    }
}
