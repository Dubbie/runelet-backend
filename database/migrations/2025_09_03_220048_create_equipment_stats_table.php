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
        Schema::create('equipment_stats', function (Blueprint $table) {
            $table->id();

            // The foreign key to link to the items table.
            // This is a constrained, indexed, and unique key to enforce the 1-to-1 relationship.
            $table->foreignId('item_id')->constrained()->onDelete('cascade')->unique();

            // The equipment slot (e.g., 'weapon', 'head', 'body', 'shield', '2h')
            $table->string('slot')->index();

            // Attack Bonuses
            $table->smallInteger('attack_stab')->default(0);
            $table->smallInteger('attack_slash')->default(0);
            $table->smallInteger('attack_crush')->default(0);
            $table->smallInteger('attack_magic')->default(0);
            $table->smallInteger('attack_ranged')->default(0);

            // Defence Bonuses
            $table->smallInteger('defence_stab')->default(0);
            $table->smallInteger('defence_slash')->default(0);
            $table->smallInteger('defence_crush')->default(0);
            $table->smallInteger('defence_magic')->default(0);
            $table->smallInteger('defence_ranged')->default(0);

            // Other Bonuses
            $table->smallInteger('melee_strength')->default(0);
            $table->smallInteger('ranged_strength')->default(0);
            $table->smallInteger('magic_damage')->default(0);
            $table->smallInteger('prayer')->default(0);

            // Weapon-specific stats
            $table->unsignedTinyInteger('speed')->nullable()->comment('Weapon speed in ticks');
            $table->unsignedTinyInteger('attack_range')->nullable()->comment('Weapon attack range in tiles');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_stats');
    }
};
