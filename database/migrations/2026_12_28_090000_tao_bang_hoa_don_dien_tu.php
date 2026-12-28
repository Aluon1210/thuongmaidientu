<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hoa don dien tu (the HD-02). Moi don ban dung mot hoa don goc; thong tin nguoi mua nam o day, khong o don_hang.
        // Tra hang, huy don (HD-03): moi lan mot dong dieu chinh hoac thay the noi ve dong goc.
        Schema::create('hoa_don_dien_tu', function (Blueprint $table) {
            $table->id();
            // Don tra cho dong dieu chinh khi tra; don goc cho dong goc va dong dieu chinh khi huy.
            $table->foreignId('don_hang_id')->constrained('don_hang');
            // goc, dieu_chinh, thay_the.
            $table->string('loai', 20)->default('goc');
            $table->foreignId('hoa_don_goc_id')->nullable()->constrained('hoa_don_dien_tu');
            // cho_gui, da_gui, loi, bo (khong phai gui).
            $table->string('trang_thai', 20)->default('cho_gui')->index();
            $table->string('ten_nguoi_mua')->nullable();
            $table->string('ma_so_thue', 20)->nullable();
            $table->string('dia_chi_nguoi_mua')->nullable();
            $table->string('email_nguoi_mua')->nullable();
            $table->string('ky_hieu', 20)->nullable();
            $table->string('so_hoa_don', 50)->nullable();
            $table->string('ma_tra_cuu', 100)->nullable();
            $table->string('loi', 500)->nullable();
            $table->unsignedInteger('so_lan_gui')->default(0);
            $table->timestamp('gui_luc')->nullable();
            $table->timestamps();
            $table->unique(['don_hang_id', 'loai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hoa_don_dien_tu');
    }
};
