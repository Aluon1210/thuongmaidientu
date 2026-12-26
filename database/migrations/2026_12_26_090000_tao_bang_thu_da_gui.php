<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thu tri an da gui, de moi moc diem hay moi nam sinh nhat chi gui mot lan du lenh chay lai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thu_da_gui', function (Blueprint $table) {
            $table->id();
            $table->foreignId('khach_hang_id')->constrained('khach_hang')->cascadeOnDelete();
            // sinh_nhat hoac dat_moc
            $table->string('loai', 20);
            // Nam voi sinh_nhat, so diem cua moc voi dat_moc.
            $table->string('khoa', 20);
            $table->timestamps();
            $table->unique(['khach_hang_id', 'loai', 'khoa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thu_da_gui');
    }
};
