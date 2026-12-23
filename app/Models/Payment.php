<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu catatan pembayaran kasir.
 * - tunai   : amount = tercatat (maks. total/sisa), cash_received = uang
 *             diterima dari pelanggan, change_amount = kembalian.
 * - qris/edc: diproses mesin bank, aplikasi hanya mencatat provider/bank,
 *             notes (mis. "QRIS Bank Jateng"), reference_number bila ada.
 * - transfer: bank tujuan + nomor referensi bila ada.
 * Metode lama 'kartu'/'lainnya' tetap bisa ditampilkan (label legacy).
 */
class Payment extends Model {
    public const METHODS = ['tunai'=>'Tunai','qris'=>'QRIS','edc'=>'EDC Bank','transfer'=>'Transfer'];
    public const LEGACY_METHODS = ['kartu'=>'Kartu Debit/Kredit','lainnya'=>'Lainnya'];
    public const QRIS_PROVIDERS = ['Bank Jateng','BRI','BCA','Mandiri','BNI','BTN','DANA','OVO','GoPay','ShopeePay','Lainnya'];
    public const BANK_PROVIDERS = ['Bank Jateng','BRI','BCA','Mandiri','BNI','BTN','Lainnya'];
    public const CARD_TYPES = ['debit'=>'Debit','kredit'=>'Kredit'];

    protected $fillable = ['transaction_id','amount','payment_method','provider','reference_number',
        'cash_received','change_amount','card_type','card_last4','paid_at','notes','user_id'];
    protected $casts = ['amount'=>'decimal:2','cash_received'=>'decimal:2','change_amount'=>'decimal:2',
        'paid_at'=>'date'];

    public function transaction(): BelongsTo { return $this->belongsTo(Transaction::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public static function providersFor(?string $method): array {
        return match ($method) {
            'qris' => self::QRIS_PROVIDERS,
            'edc', 'transfer' => self::BANK_PROVIDERS,
            default => [],
        };
    }
    /** Label metode, termasuk data lama kartu/lainnya. */
    public function getMethodLabelAttribute(): string {
        if (!$this->payment_method) return '-';
        return self::METHODS[$this->payment_method]
            ?? self::LEGACY_METHODS[$this->payment_method]
            ?? ucfirst(str_replace('_', ' ', $this->payment_method));
    }
    /** Ringkas: "QRIS · Bank Jateng", "EDC Bank · Bank Jateng", "Tunai". */
    public function getSummaryLabelAttribute(): string {
        return $this->provider ? $this->method_label.' · '.$this->provider : $this->method_label;
    }
    public function getReferenceLabelAttribute(): string {
        return match ($this->payment_method) {
            'edc' => 'No. transaksi / approval / trace',
            'qris' => 'No. transaksi / referensi QRIS',
            'transfer' => 'No. referensi transfer',
            default => 'No. transaksi / referensi',
        };
    }
    /** Baris detail untuk riwayat pembayaran & nota cetak. */
    public function getDetailLinesAttribute(): array {
        $lines = [];
        if ($this->notes) $lines[] = $this->notes;
        if ($this->reference_number) $lines[] = $this->reference_label.': '.$this->reference_number;
        if ($this->card_type || $this->card_last4) {
            $card = self::CARD_TYPES[strtolower((string) $this->card_type)] ?? ucfirst((string) $this->card_type);
            $lines[] = trim('Kartu '.$card.($this->card_last4 ? ' ****'.$this->card_last4 : ''));
        }
        if ($this->cash_received !== null) {
            $lines[] = 'Uang diterima '.rupiah($this->cash_received)
                .' · Kembalian '.rupiah($this->change_amount ?? 0);
        }
        return $lines;
    }
}
