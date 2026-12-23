<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
class Setting extends Model {
    protected $fillable = ['key','value'];

    public const DEFAULTS = [
        // Profil usaha
        'business_name' => 'SIMO Optikal',
        'business_owner' => '',
        'business_address' => '',
        'business_phone' => '',
        'business_whatsapp' => '',
        'business_email' => '',
        'business_hours' => 'Senin–Sabtu 09.00–20.00',
        'business_npwp' => '',
        // Struk / nota
        'receipt_logo' => '',
        'receipt_header' => 'Terima kasih sudah berkunjung',
        'receipt_footer' => 'Terima kasih sudah mempercayakan kebutuhan kacamata Anda kepada kami. Mohon bawa nota ini saat pengambilan.',
        'receipt_show_logo' => '1',
        'receipt_show_address' => '1',
        'receipt_show_phone' => '1',
        'receipt_paper_width' => '80',
        // Printer Bluetooth thermal (ESC/POS via Web Bluetooth)
        'printer_enabled' => '0',
        'printer_paper_width' => '80',
        'printer_auto_print' => '0',
        'printer_copies' => '1',
        'printer_auto_cut' => '1',
        'printer_cash_drawer' => '0',
        'printer_name' => '',
        'printer_id' => '',
        // Backup
        'last_backup_at' => '',
        'last_backup_by' => '',
    ];

    /** Ambil satu nilai pengaturan (dengan default). Aman bila tabel belum ada. */
    public static function getValue(string $key, $default = null): ?string {
        $fallback = $default ?? (self::DEFAULTS[$key] ?? null);
        try {
            if (!Schema::hasTable('settings')) return $fallback;
            $all = Cache::remember('simo_settings', 60, fn () => static::pluck('value','key')->all());
        } catch (\Throwable) {
            return $fallback;
        }
        return $all[$key] ?? $fallback;
    }

    /** Semua pengaturan efektif (default ditimpa nilai tersimpan). */
    public static function allValues(): array {
        $values = self::DEFAULTS;
        try {
            if (Schema::hasTable('settings')) {
                foreach (static::pluck('value','key') as $k => $v) $values[$k] = $v;
            }
        } catch (\Throwable) { /* pakai default */ }
        return $values;
    }

    public static function setValues(array $pairs): void {
        foreach ($pairs as $key => $value) {
            static::updateOrCreate(['key'=>$key], ['value'=>$value === null ? null : (string) $value]);
        }
        Cache::forget('simo_settings');
    }
}
