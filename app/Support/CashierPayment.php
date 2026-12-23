<?php
namespace App\Support;
use App\Models\Payment;
use Illuminate\Validation\ValidationException;

/**
 * Normalisasi + validasi isian panel pembayaran kasir (server-side).
 *
 * Dipakai bersama oleh pembayaran awal (buat transaksi) dan pelunasan
 * (detail transaksi) agar aturannya konsisten:
 * - Tunai: kasir memasukkan uang diterima; nominal tercatat =
 *   min(uang diterima, total/sisa), kembalian dihitung server.
 *   Uang kurang dari total/sisa = DP / bayar sebagian.
 * - QRIS / EDC Bank / Transfer: diproses mesin bank / bank, aplikasi
 *   hanya mencatat. Nominal tercatat tidak boleh melebihi total/sisa
 *   (kelebihan ditolak dengan pesan jelas, bukan diam-diam dipotong).
 * - Nominal kosong/0 saat buat transaksi = belum bayar (tidak ada
 *   catatan pembayaran). Saat pelunasan nominal wajib > 0.
 * - Field lama paid_amount / amount + payment_method tetap diterima
 *   (kompatibilitas form/test lama); metode lama 'kartu' dipetakan 'edc'.
 */
class CashierPayment {
    /**
     * @param  array       $data    Isian form (sudah lolos validasi tipe dasar)
     * @param  float       $due     Total (buat transaksi) / sisa (pelunasan)
     * @param  bool        $required True untuk pelunasan (nominal wajib > 0)
     * @param  string|null $legacyAmountField 'paid_amount' | 'amount'
     * @return array|null Atribut Payment (tanpa transaction_id/paid_at/user_id),
     *                    atau null bila belum bayar.
     */
    public static function resolve(array $data, float $due, bool $required, ?string $legacyAmountField = null): ?array {
        $due = round(max($due, 0), 2);
        $method = strtolower(trim((string) ($data['payment_method'] ?? '')));
        if ($method === 'kartu') $method = 'edc'; // data/form lama
        $legacy = $legacyAmountField ? self::num($data[$legacyAmountField] ?? null) : null;

        if ($method === '') {
            if ($legacy === null || $legacy <= 0) {
                if ($required) {
                    throw ValidationException::withMessages([
                        ($legacyAmountField ?: 'amount') => 'Nominal pembayaran wajib diisi dan harus lebih dari 0.',
                    ]);
                }
                return null; // simpan transaksi belum bayar
            }
            if ($legacy > $due) {
                throw ValidationException::withMessages([
                    $legacyAmountField => 'Uang dibayar tidak boleh melebihi total/sisa tagihan ('.rupiah($due).').',
                ]);
            }
            return self::attrs($legacy, null, null, null, null, null, null, null,
                self::text($data['notes'] ?? null) ?: ($required ? 'Pembayaran / pelunasan' : 'Pembayaran awal / DP'));
        }

        if (!array_key_exists($method, Payment::METHODS)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Metode pembayaran tidak valid. Pilih Tunai, QRIS, EDC Bank, atau Transfer.',
            ]);
        }

        if ($method === 'tunai') {
            $cash = self::num($data['cash_received'] ?? null) ?? $legacy;
            if ($cash === null || $cash <= 0) {
                if ($required) {
                    throw ValidationException::withMessages([
                        'cash_received' => 'Uang diterima wajib diisi dan harus lebih dari 0 untuk pembayaran tunai.',
                    ]);
                }
                return null; // belum bayar
            }
            if ($due <= 0) return null; // total 0: tidak ada yang perlu dibayar
            $recorded = round(min($cash, $due), 2);
            $change = round(max($cash - $due, 0), 2);
            $notes = self::text($data['cash_notes'] ?? null) ?: self::text($data['notes'] ?? null)
                ?: ($required ? 'Pembayaran tunai' : 'Pembayaran awal / DP tunai');
            return self::attrs($recorded, 'tunai', null, null, round($cash, 2), $change, null, null, $notes);
        }

        // QRIS / EDC Bank / Transfer — pencatatan mesin/bank.
        $amountField = $method.'_amount';
        $amount = self::num($data[$amountField] ?? null) ?? $legacy;
        if ($amount === null || $amount <= 0) {
            if ($required) {
                throw ValidationException::withMessages([
                    $amountField => 'Nominal dibayar wajib diisi dan harus lebih dari 0.',
                ]);
            }
            return null; // belum bayar
        }
        if ($amount > $due) {
            throw ValidationException::withMessages([
                $amountField => 'Nominal '.Payment::METHODS[$method].' melebihi total/sisa tagihan ('
                    .rupiah($due).'). Kurangi nominalnya; kelebihan bayar non-tunai tidak dicatat.',
            ]);
        }

        $providerField = $method.'_provider';
        $provider = self::text($data[$providerField] ?? null);
        if ($provider !== null && !in_array($provider, Payment::providersFor($method), true)) {
            throw ValidationException::withMessages([
                $providerField => 'Penyedia/bank '.Payment::METHODS[$method].' tidak valid. Pilih dari daftar yang tersedia.',
            ]);
        }
        $reference = self::text($data[$method.'_reference'] ?? null);
        if ($reference !== null && mb_strlen($reference) > 100) {
            throw ValidationException::withMessages([
                $method.'_reference' => 'Nomor transaksi/referensi maksimal 100 karakter.',
            ]);
        }
        $prefix = ['qris'=>'QRIS','edc'=>'EDC','transfer'=>'Transfer'][$method];
        $notes = self::text($data[$method.'_notes'] ?? null) ?: self::text($data['notes'] ?? null)
            ?: ($provider ? $prefix.' '.$provider : 'Pembayaran '.$prefix);
        if (mb_strlen($notes) > 500) {
            throw ValidationException::withMessages([
                $method.'_notes' => 'Catatan pembayaran maksimal 500 karakter.',
            ]);
        }

        $cardType = null; $cardLast4 = null;
        if ($method === 'edc') {
            $cardType = strtolower((string) (self::text($data['edc_card_type'] ?? null) ?? ''));
            if ($cardType === '') $cardType = null;
            elseif (!array_key_exists($cardType, Payment::CARD_TYPES)) {
                throw ValidationException::withMessages([
                    'edc_card_type' => 'Jenis kartu harus Debit atau Kredit.',
                ]);
            }
            $cardLast4 = self::text($data['edc_card_last4'] ?? null);
            if ($cardLast4 !== null && !preg_match('/^\d{4}$/', $cardLast4)) {
                throw ValidationException::withMessages([
                    'edc_card_last4' => '4 digit terakhir kartu harus tepat 4 angka.',
                ]);
            }
        }

        return self::attrs(round($amount, 2), $method, $provider, $reference,
            null, null, $cardType, $cardLast4, $notes);
    }

    /** Aturan validasi tipe dasar field panel kasir (dipakai form request & controller). */
    public static function rules(): array {
        $amount = 'nullable|numeric|min:0';
        $provider = 'nullable|string|max:100';
        $notes = 'nullable|string|max:500';
        $reference = 'nullable|string|max:100';
        return [
            'cash_received' => $amount, 'cash_notes' => $notes,
            'qris_amount' => $amount, 'qris_provider' => $provider,
            'qris_notes' => $notes, 'qris_reference' => $reference,
            'edc_amount' => $amount, 'edc_provider' => $provider,
            'edc_notes' => $notes, 'edc_reference' => $reference,
            'edc_card_type' => 'nullable|string|max:20',
            'edc_card_last4' => 'nullable|string|max:10',
            'transfer_amount' => $amount, 'transfer_provider' => $provider,
            'transfer_notes' => $notes, 'transfer_reference' => $reference,
        ];
    }

    private static function attrs(float $amount, ?string $method, ?string $provider, ?string $reference,
        ?float $cashReceived, ?float $change, ?string $cardType, ?string $cardLast4, ?string $notes): array {
        return [
            'amount' => $amount, 'payment_method' => $method, 'provider' => $provider,
            'reference_number' => $reference, 'cash_received' => $cashReceived,
            'change_amount' => $change, 'card_type' => $cardType,
            'card_last4' => $cardLast4, 'notes' => $notes,
        ];
    }
    private static function num($value): ?float {
        if ($value === null || $value === '') return null;
        return is_numeric($value) ? (float) $value : null;
    }
    private static function text($value): ?string {
        if ($value === null) return null;
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
