<?php

use Database\Seeders\AppreciationTagSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appreciation_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 24)->unique();
            $table->string('description', 300);
            $table->timestamps();
        });

        (new AppreciationTagSeeder)->run();

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('appreciation_tag_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('appreciation_tag_id');
        });
        Schema::dropIfExists('appreciation_tags');
    }
};
