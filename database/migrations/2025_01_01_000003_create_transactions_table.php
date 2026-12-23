<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('transaction_date');
            $table->date('pickup_date')->nullable();
            $table->string('status', 30)->default('diterima')->index();
            $table->string('payment_status', 30)->default('belum_bayar')->index();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('remaining', 15, 2)->default(0);
            $table->string('payment_method', 30)->nullable();
            // Resep OD (kanan) & OS (kiri)
            $table->decimal('od_sph', 6, 2)->nullable(); $table->decimal('od_cyl', 6, 2)->nullable();
            $table->unsignedSmallInteger('od_axis')->nullable(); $table->decimal('od_add', 6, 2)->nullable();
            $table->decimal('os_sph', 6, 2)->nullable(); $table->decimal('os_cyl', 6, 2)->nullable();
            $table->unsignedSmallInteger('os_axis')->nullable(); $table->decimal('os_add', 6, 2)->nullable();
            $table->decimal('pd', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('stock_restored')->default(false);
            $table->timestamps();
        });
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('category', 30)->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 30)->nullable();
            $table->date('paid_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
    }
};
