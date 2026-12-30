<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Danh muc san pham dung chung toan doanh nghiep (thiet ke: thiet-ke-co-so-du-lieu, muc 2).
 * Ten bang va cot tieng Viet khong dau, nen moi khoa ngoai ghi ro bang duoc tro.
 * Khoa ngoai khong ghi hanh vi xoa thi mac dinh chan xoa ban ghi dang duoc tro toi.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Album chi de sap xep anh trong trang quan tri.
        Schema::create('album_anh', function (Blueprint $table) {
            $table->id();
            $table->string('ten');
            $table->timestamps();
        });

        // Mot anh trong kho; tep that nam o bang media (bo suu tap "tep").
        Schema::create('anh', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_anh_id')->nullable()->constrained('album_anh')->nullOnDelete();
            $table->string('van_ban_thay_the')->nullable();
            $table->timestamps();
        });

        Schema::create('nhom_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nhom_cha_id')->nullable()->constrained('nhom_hang');
            $table->string('ten');
            // Cho phep trong; nhieu nhom chua co duong dan van luu duoc.
            $table->string('duong_dan')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('san_pham', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nhom_hang_id')->nullable()->constrained('nhom_hang');
            $table->string('ten');
            $table->string('duong_dan')->unique();
            $table->text('mo_ta')->nullable();
            // Ten thuoc tinh (vd "Mau", "Kich co"); gia tri nam o bien_the.
            $table->string('ten_thuoc_tinh_1', 50)->nullable();
            $table->string('ten_thuoc_tinh_2', 50)->nullable();
            // 0 = khong bao hanh.
            $table->unsignedSmallInteger('so_thang_bao_hanh')->default(0);
            // Ma thue suat GTGT: 0, 5, 8, 10, KCT, KKKNT. Gia ban da gom thue.
            $table->string('thue_suat', 10)->default('10');
            $table->boolean('dang_hoat_dong')->default(true);
            // ban_nhap, cho_duyet, da_dang; dang hien = da_dang va dang_luc <= hien tai va dang_hoat_dong.
            $table->string('trang_thai', 20)->default('ban_nhap');
            $table->timestamp('dang_luc')->nullable();
            $table->foreignId('anh_dai_dien_id')->nullable()->constrained('anh');
            $table->timestamps();

            $table->index(['trang_thai', 'dang_luc']);
        });

        Schema::create('bien_the', function (Blueprint $table) {
            $table->id();
            $table->foreignId('san_pham_id')->constrained('san_pham')->cascadeOnDelete();
            $table->string('ma_hang', 50)->unique();
            // Cho phep trong; nhieu bien the chua co ma vach van luu duoc.
            $table->string('ma_vach', 50)->nullable()->unique();
            $table->string('thuoc_tinh_1', 50)->nullable();
            $table->string('thuoc_tinh_2', 50)->nullable();
            $table->foreignId('anh_id')->nullable()->constrained('anh');
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestamps();
        });

        // Gia ban theo nuoc (OpenSpec da-quoc-gia): khong co dong = chua ban o nuoc do. Tien theo nuoc, da gom thue.
        Schema::create('gia_ban_theo_nuoc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bien_the_id')->constrained('bien_the')->cascadeOnDelete();
            $table->foreignId('quoc_gia_id')->constrained('org_units')->cascadeOnDelete();
            $table->bigInteger('gia_ban');
            $table->timestamps();

            $table->unique(['bien_the_id', 'quoc_gia_id']);
            $table->index(['quoc_gia_id', 'bien_the_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gia_ban_theo_nuoc');
        Schema::dropIfExists('bien_the');
        Schema::dropIfExists('san_pham');
        Schema::dropIfExists('nhom_hang');
        Schema::dropIfExists('anh');
        Schema::dropIfExists('album_anh');
    }
};
