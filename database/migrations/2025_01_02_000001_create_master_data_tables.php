<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master Data lengkap SIMO:
 * kategori, supplier, stok opname, pengaturan (key-value), log sistem,
 * relasi kategori/supplier di produk, dan kolom refund.
 *
 * Kolom lama products.category (string: frame/lensa/softlens/aksesori) DIPERTAHANKAN
 * untuk kompatibilitas (filter form transaksi & data lama), tetapi sumber kebenaran
 * kategori sekarang adalah tabel categories lewat products.category_id.
 * Nilai string disinkronkan dari slug kategori setiap produk disimpan.
 */
return new class extends Migration {
    public function up(): void {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 80)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('system_stock');
            $table->integer('physical_stock');
            $table->integer('difference');
            $table->string('reason', 50);
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('opname_date');
            $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 50)->index();
            $table->text('description');
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('category')->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
        });
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->timestamp('refunded_at')->nullable();
            $table->decimal('refund_amount', 15, 2)->nullable();
            $table->text('refund_reason')->nullable();
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->timestamp('refunded_at')->nullable();
            $table->text('refund_reason')->nullable();
        });

        // Kategori bawaan + backfill produk lama dari kolom string category.
        $now = now();
        $defaults = [
            ['Frame', 'frame', 'Frame / bingkai kacamata'],
            ['Lensa', 'lensa', 'Lensa kacamata (single vision, progresif, dll)'],
            ['Softlens', 'softlens', 'Lensa kontak / softlens'],
            ['Aksesori', 'aksesori', 'Aksesori: case, cairan, lap, tali, dll'],
        ];
        foreach ($defaults as [$name, $slug, $desc]) {
            DB::table('categories')->insertOrIgnore([
                'name' => $name, 'slug' => $slug, 'description' => $desc,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach (DB::table('categories')->pluck('id', 'slug') as $slug => $id) {
            DB::table('products')->where('category', $slug)->whereNull('category_id')
                ->update(['category_id' => $id]);
        }
    }

    public function down(): void {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['refunded_at', 'refund_reason']);
        });
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn(['refunded_at', 'refund_amount', 'refund_reason']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['supplier_id']);
            $table->dropColumn(['category_id', 'supplier_id']);
        });
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('categories');
    }
};
