<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const EXPRESSIONS = [
        'santai', 'curiga', 'ceria', 'manis', 'kaget', 'bosan', 'pede', 'monster',
    ];

    private const COLORS = [
        'jingga' => '#FF4C19', 'merah' => '#F4072B', 'ungu' => '#D961F4',
        'kuning' => '#FFD328', 'hijau' => '#36CC2B', 'emas' => '#FFB914', 'putih' => '#FFFFFF',
    ];

    public function up(): void
    {
        Schema::create('avatar_expressions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('sprite_cell', 16)->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
        Schema::create('avatar_colors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('hex', 7);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('avatar_expression_id')->nullable()->constrained();
            $table->foreignId('avatar_color_id')->nullable()->constrained();
        });

        DB::transaction(function () {
            $time = now();
            foreach (self::EXPRESSIONS as $key) {
                $id = DB::table('avatar_expressions')->insertGetId([
                    'name' => ucfirst($key), 'sprite_cell' => $key, 'is_default' => $key === 'santai',
                    'created_at' => $time, 'updated_at' => $time,
                ]);
                DB::table('users')->where('avatar_expression', $key)->update(['avatar_expression_id' => $id]);
            }
            foreach (self::COLORS as $key => $hex) {
                $id = DB::table('avatar_colors')->insertGetId([
                    'name' => ucfirst($key), 'hex' => $hex, 'is_default' => $key === 'kuning',
                    'created_at' => $time, 'updated_at' => $time,
                ]);
                DB::table('users')->where('avatar_color', $key)->update(['avatar_color_id' => $id]);
            }
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar_expression', 'avatar_color']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_expression', 16)->nullable();
            $table->string('avatar_color', 16)->nullable();
        });
        foreach (self::EXPRESSIONS as $index => $key) {
            DB::table('users')->where('avatar_expression_id', $index + 1)->update(['avatar_expression' => $key]);
        }
        foreach (array_keys(self::COLORS) as $index => $key) {
            DB::table('users')->where('avatar_color_id', $index + 1)->update(['avatar_color' => $key]);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('avatar_expression_id');
            $table->dropConstrainedForeignId('avatar_color_id');
        });
        Schema::dropIfExists('avatar_colors');
        Schema::dropIfExists('avatar_expressions');
    }
};
