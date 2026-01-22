<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('crypto_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('external_reference');
            $table->string('currency');
            $table->decimal('amount', 24, 8);
            $table->json('payload');
            $table->string('signature');
            $table->boolean('processed')->default(false);
            $table->timestamps();

            $table->unique(['provider', 'external_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_webhooks');
    }
};
