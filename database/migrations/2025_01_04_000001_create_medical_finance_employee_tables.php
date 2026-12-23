<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        // Jabatan karyawan (mis. Petugas RO, Kasir Magang, Supervisor).
        if (!Schema::hasColumn('users', 'position')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('position', 100)->nullable()->after('role');
            });
        }
        // Snapshot harga beli per item agar HPP/laba historis akurat walau
        // harga beli produk berubah atau produk dihapus.
        if (!Schema::hasColumn('transaction_items', 'cost_price')) {
            Schema::table('transaction_items', function (Blueprint $table) {
                $table->decimal('cost_price', 15, 2)->default(0)->after('price');
            });
            // Backfill item lama dari harga beli produk saat ini.
            $purchase = DB::table('products')->pluck('purchase_price', 'id');
            DB::table('transaction_items')->whereNotNull('product_id')
                ->orderBy('id')->chunkById(200, function ($items) use ($purchase) {
                    foreach ($items as $item) {
                        if (isset($purchase[$item->product_id])) {
                            DB::table('transaction_items')->where('id', $item->id)
                                ->update(['cost_price' => $purchase[$item->product_id]]);
                        }
                    }
                });
        }
        // Rekam medis / riwayat pemeriksaan mata per pelanggan.
        Schema::create('eye_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // pemeriksa
            $table->date('examined_at');
            $table->text('complaint')->nullable();       // keluhan
            $table->string('visus_od', 30)->nullable();  // tajam penglihatan kanan
            $table->string('visus_os', 30)->nullable();  // tajam penglihatan kiri
            $table->decimal('od_sph', 6, 2)->nullable(); $table->decimal('od_cyl', 6, 2)->nullable();
            $table->unsignedSmallInteger('od_axis')->nullable(); $table->decimal('od_add', 6, 2)->nullable();
            $table->decimal('os_sph', 6, 2)->nullable(); $table->decimal('os_cyl', 6, 2)->nullable();
            $table->unsignedSmallInteger('os_axis')->nullable(); $table->decimal('os_add', 6, 2)->nullable();
            $table->decimal('pd', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->text('recommendation')->nullable();
            $table->date('next_control_date')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'examined_at']);
        });
        // Jadwal kerja karyawan: 1 baris per hari (1=Senin .. 7=Minggu).
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_off')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'day_of_week']);
        });
        // Evaluasi kinerja karyawan per periode.
        Schema::create('employee_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('target_amount', 15, 2)->default(0);
            $table->decimal('score', 5, 2)->nullable(); // 0-100
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'period_start']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('employee_evaluations');
        Schema::dropIfExists('work_schedules');
        Schema::dropIfExists('eye_examinations');
        if (Schema::hasColumn('transaction_items', 'cost_price')) {
            Schema::table('transaction_items', fn (Blueprint $table) => $table->dropColumn('cost_price'));
        }
        if (Schema::hasColumn('users', 'position')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('position'));
        }
    }
};
