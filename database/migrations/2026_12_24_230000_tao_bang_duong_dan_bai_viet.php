<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duong_dan_bai_viet', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bai_viet_id')->constrained('bai_viet')->cascadeOnDelete();
            $table->string('duong_dan')->unique();
            $table->timestamps();
        });

        DB::table('bai_viet')->orderBy('id')->chunkById(500, function ($bai): void {
            DB::table('duong_dan_bai_viet')->insert($bai->map(fn ($dong): array => [
                'bai_viet_id' => $dong->id, 'duong_dan' => $dong->duong_dan,
                'created_at' => now(), 'updated_at' => now(),
            ])->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duong_dan_bai_viet');
    }
};
