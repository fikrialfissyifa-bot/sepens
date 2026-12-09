<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('real_name', 100);
            $t->string('username', 24)->unique();
            $t->string('email')->nullable()->unique();
            $t->string('nrp', 30)->nullable()->unique();
            $t->string('password');
            $t->string('ktm')->nullable();
            $t->string('status', 16)->default('pending')->index();
            $t->string('reason', 500)->nullable();
            $t->boolean('is_admin')->default(false);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('recipient', 80);
            $t->string('category', 24);
            $t->text('content');
            $t->string('status', 16)->index();
            $t->boolean('anonymous')->default(false);
            $t->boolean('sensitive')->default(false);
            $t->boolean('pinned')->default(false);
            $t->timestamps();
            $t->index(['user_id', 'created_at']);
        });
        foreach (['likes', 'comments', 'reports'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('post_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                if ($table === 'comments') {
                    $t->string('content', 500);
                    $t->boolean('hidden')->default(false);
                    $t->timestamp('created_at');
                } else {
                    $t->unique(['post_id', 'user_id']);
                }
                if ($table === 'reports') {
                    $t->string('reason', 32);
                    $t->boolean('resolved')->default(false);
                    $t->timestamp('created_at');
                }
            });
        }
        Schema::create('bad_words', function (Blueprint $t) {
            $t->id();
            $t->string('word', 80)->unique();
        });
        DB::table('bad_words')->insert(array_map(fn ($word) => compact('word'), [
            'bangsat', 'judi online', 'slot gacor', 'pinjol ilegal',
        ]));
        Schema::create('settings', function (Blueprint $t) {
            $t->string('name')->primary();
            $t->unsignedInteger('value');
        });
    }

    public function down(): void
    {
        foreach (['settings', 'bad_words', 'reports', 'comments', 'likes', 'posts', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};