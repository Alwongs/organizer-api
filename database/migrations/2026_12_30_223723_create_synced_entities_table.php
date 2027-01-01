<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('synced_entities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('entity_id');
            $table->string('entity_type')->index();
            $table->longText('data');
            $table->bigInteger('updated_at');
            $table->boolean('is_deleted')->default(false);

            $table->unique(['user_id', 'entity_id']);
            $table->index(['user_id', 'entity_type', 'updated_at']);
            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('synced_entities');
    }
};