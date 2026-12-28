<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hoa don dien tu (the HD-02). Moi don ban dung mot dong; thong tin nguoi mua nam o day, khong o don_hang.
        Schema::create('hoa_don_dien_tu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id')->unique()->constrained('don_hang');
            // cho_gui, da_gui, loi.
            $table->string('trang_thai', 20)->default('cho_gui')->index();
            $table->string('ten_nguoi_mua')->nullable();
            $table->string('ma_so_thue', 20)->nullable();
            $table->string('dia_chi_nguoi_mua')->nullable();
            $table->string('email_nguoi_mua')->nullable();
            $table->string('so_hoa_don', 50)->nullable();
            $table->string('ma_tra_cuu', 100)->nullable();
            $table->string('loi', 500)->nullable();
            $table->unsignedInteger('so_lan_gui')->default(0);
            $table->timestamp('gui_luc')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hoa_don_dien_tu');
    }
};
