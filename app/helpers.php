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
        $logo = $settings['receipt_logo'] ?? '';
        if (!$logo || ($settings['receipt_show_logo'] ?? '1') !== '1') return null;
        return asset('storage/'.$logo);
    }
}
