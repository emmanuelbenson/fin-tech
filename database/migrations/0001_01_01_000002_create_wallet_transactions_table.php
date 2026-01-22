<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('wallet_id')->constrained('wallets');

            $table->string('type'); // credit | debit

            $table->string('currency', 10);

            $table->decimal('amount', 36, 18)->default(0);

            $table->string('status'); // pending | success | failed

            $table->string('reference')->unique();

            $table->string('idempotency_key')->nullable()->unique();

            $table->jsonb('metadata')->nullable();

            $table->decimal('balance_before', 36, 18)->nullable();

            $table->decimal('balance_after', 36, 18)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
