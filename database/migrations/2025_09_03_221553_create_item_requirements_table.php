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
        Schema::create('item_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->onDelete('cascade');

            // e.g., 'skill', 'quest', 'minigame', 'diary'
            $table->string('type');

            // e.g., 'Attack', 'Dragon Slayer I', 'Barbarian Training'
            $table->string('name');

            // The required level or quantity. Nullable for quests.
            $table->unsignedTinyInteger('level')->nullable();

            $table->timestamps();
            $table->index(['item_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_requirements');
    }
};
