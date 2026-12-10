<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('message_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('post_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('comment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('mime', 100);
            $table->unsignedInteger('bytes');
            $table->timestamp('purge_after')->nullable();
        });
        foreach (['posts', 'comments'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->boolean('attachment_removed')->default(false);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('message_attachments');
        foreach (['posts', 'comments'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn('attachment_removed'));
        }
    }
};
