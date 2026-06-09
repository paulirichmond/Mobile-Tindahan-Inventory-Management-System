<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('credit_payments')) {
            Schema::create('credit_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('transaction_id')->nullable()->constrained()->cascadeOnUpdate()->nullOnDelete();
                $table->decimal('amount_paid', 10, 2);
                $table->date('payment_date');
                $table->decimal('remaining_balance', 10, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('credit_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('credit_payments', 'customer_id')) {
                $table->foreignId('customer_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            }

            if (! Schema::hasColumn('credit_payments', 'transaction_id')) {
                $table->foreignId('transaction_id')->nullable()->constrained()->cascadeOnUpdate()->nullOnDelete();
            }

            if (! Schema::hasColumn('credit_payments', 'amount_paid')) {
                $table->decimal('amount_paid', 10, 2);
            }

            if (! Schema::hasColumn('credit_payments', 'payment_date')) {
                $table->date('payment_date');
            }

            if (! Schema::hasColumn('credit_payments', 'remaining_balance')) {
                $table->decimal('remaining_balance', 10, 2)->default(0);
            }

            if (! Schema::hasColumn('credit_payments', 'notes')) {
                $table->text('notes')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_payments');
    }
};
