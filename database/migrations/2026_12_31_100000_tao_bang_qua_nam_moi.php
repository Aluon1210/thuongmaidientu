<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ba hop qua cua trang "Recap 2026" (OpenSpec tong-ket-nam-2026). Quay lui la bo bang.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qua_nam_moi', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('nam');
            $table->foreignId('tai_khoan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('so_hop');
            $table->foreignId('bien_the_id')->constrained('bien_the')->cascadeOnDelete();
            // Don da dung mon qua; don huy, giao khong thanh hay het han tra tien thi dung lai duoc.
            $table->foreignId('don_hang_id')->nullable()->constrained('don_hang')->nullOnDelete();
            $table->bigInteger('tien_giam')->default(0);
            $table->timestamps();

            $table->unique(['nam', 'tai_khoan_id', 'so_hop']);
            $table->unique(['nam', 'tai_khoan_id', 'bien_the_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qua_nam_moi');
    }
};
