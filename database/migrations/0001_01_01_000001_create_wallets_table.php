<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id()->primary();
            $table->uuid('user_id')->nullable();
            $table->string('name')->nullable()->after('id');
            $table->enum('type', ['user', 'system'])->default('user');
            $table->string('currency', 10);
            $table->decimal('balance', 36, 18)->default(0);            $table->timestamps();
            $table->unique(['name', 'currency', 'type'], 'wallet_identity_unique');
            $table->unique(['user_id', 'currency'], 'user_currency_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
