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
        Schema::create('items', function (Blueprint $table) {
            // Core Identifiers
            $table->id(); // Auto-incrementing primary key
            $table->uuid('uuid')->unique();
            $table->integer('item_id')->unique()->comment('The main in-game item ID.');
            $table->string('name')->index();
            $table->text('examine')->nullable();
            $table->string('image')->nullable()->comment('File name of the item image.');

            // General Flags
            $table->boolean('members')->default(false);
            $table->boolean('tradeable')->default(false);
            $table->boolean('equipable')->default(false);
            $table->boolean('stackable')->default(false);
            $table->boolean('noteable')->default(true); // Defaults to 'Yes'
            $table->boolean('bankable')->default(true); // Defaults to 'Yes'
            $table->boolean('alchable')->default(true); // Defaults to 'Yes'
            $table->boolean('is_quest_item')->default(false);

            // Value & Economy
            $table->unsignedInteger('value')->default(0)->comment('Jagex store value.');
            $table->boolean('grand_exchange')->default(false)->comment('Can be traded on the GE.');
            $table->string('ge_market')->nullable()->comment('For special GE markets like DMM.');

            // Physical Attributes
            $table->decimal('weight', 8, 4)->nullable()->comment('Weight in kg, allows for negative values.');
            $table->boolean('edible')->default(false);

            // Metadata
            $table->date('release_date')->nullable();
            $table->string('release_update')->nullable()->comment('Name of the update page.');
            $table->date('removal_date')->nullable();
            $table->string('removal_update')->nullable()->comment('Name of the update page when removed.');
            $table->integer('respawn_ticks')->nullable();

            // Raw & Other Data
            $table->json('aka')->nullable()->comment('Other common names.');
            $table->json('options')->nullable()->comment('Inventory right-click options.');
            $table->json('worn_options')->nullable()->comment('Equipped right-click options.');
            $table->text('destroy_message')->nullable();
            $table->json('all_ids')->nullable()->comment('All associated IDs including beta, hist, etc.');
            $table->string('wiki_url')->nullable();

            $table->timestamps(); // `created_at` and `updated_at`
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
