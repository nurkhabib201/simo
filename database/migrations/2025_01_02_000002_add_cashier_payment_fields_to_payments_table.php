<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran kasir: pencatatan Tunai / QRIS / EDC Bank / Transfer.
 * QRIS & EDC diproses mesin bank (mis. bantuan QRIS/EDC Bank Jateng);
 * aplikasi hanya mencatat provider/bank, catatan, dan nomor transaksi
 * bila ada — bukan payment gateway.
 */
return new class extends Migration {
    public function up(): void {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'provider')) {
                $table->string('provider', 100)->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('payments', 'reference_number')) {
                $table->string('reference_number', 100)->nullable()->after('provider');
            }
            if (!Schema::hasColumn('payments', 'cash_received')) {
                $table->decimal('cash_received', 15, 2)->nullable()->after('reference_number');
            }
            if (!Schema::hasColumn('payments', 'change_amount')) {
                $table->decimal('change_amount', 15, 2)->nullable()->after('cash_received');
            }
            if (!Schema::hasColumn('payments', 'card_type')) {
                $table->string('card_type', 20)->nullable()->after('change_amount');
            }
            if (!Schema::hasColumn('payments', 'card_last4')) {
                $table->string('card_last4', 4)->nullable()->after('card_type');
            }
            if (!Schema::hasColumn('payments', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('card_last4')
                    ->constrained()->nullOnDelete();
            }
        });
        // Indeks bantu laporan penerimaan per metode & periode.
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['payment_method', 'paid_at'], 'payments_method_paid_at_idx');
        });
    }
    public function down(): void {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_method_paid_at_idx');
            if (Schema::hasColumn('payments', 'user_id')) {
                $table->dropForeign(['user_id']);
            }
            $table->dropColumn(array_values(array_filter(
                ['provider','reference_number','cash_received','change_amount','card_type','card_last4','user_id'],
                fn ($c) => Schema::hasColumn('payments', $c)
            )));
        });
    }
};
