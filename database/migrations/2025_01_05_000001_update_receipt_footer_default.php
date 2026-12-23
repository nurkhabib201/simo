<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('settings')) return;
        // Footer default lama -> footer garansi baru. Footer custom admin dipertahankan.
        DB::table('settings')->where('key', 'receipt_footer')
            ->whereIn('value', [
                'Terima kasih sudah mempercayakan kebutuhan kacamata Anda kepada kami. Mohon bawa nota ini saat pengambilan.',
                'Garansi servis frame 6 bulan. Barang yang sudah dibeli dapat ditukar maks. 7 hari dengan nota ini.',
                '',
            ])
            ->update(['value' => 'Barang yang sudah dibeli tidak bisa dikembalikan, kecuali ada perjanjian/garansi. Terima kasih.']);
    }
    public function down(): void {
        if (!Schema::hasTable('settings')) return;
        DB::table('settings')->where('key', 'receipt_footer')
            ->where('value', 'Barang yang sudah dibeli tidak bisa dikembalikan, kecuali ada perjanjian/garansi. Terima kasih.')
            ->update(['value' => 'Terima kasih sudah mempercayakan kebutuhan kacamata Anda kepada kami. Mohon bawa nota ini saat pengambilan.']);
    }
};
