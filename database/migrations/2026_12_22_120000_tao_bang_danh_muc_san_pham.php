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
        Schema::create('nhom_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nhom_cha_id')->nullable()->constrained('nhom_hang');
            $table->string('ten');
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
            $table->timestamps();
        });

        Schema::create('bien_the', function (Blueprint $table) {
            $table->id();
            $table->foreignId('san_pham_id')->constrained('san_pham')->cascadeOnDelete();
            $table->string('ma_hang', 50)->unique();
            // Cho phep trong; nhieu bien the chua co ma vach van luu duoc.
            $table->string('ma_vach', 50)->nullable()->unique();
            $table->string('thuoc_tinh_1', 50)->nullable();
            $table->string('thuoc_tinh_2', 50)->nullable();
            // Tien tinh bang dong, mot gia chung cho moi cua hang.
            $table->bigInteger('gia_ban');
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bien_the');
        Schema::dropIfExists('san_pham');
        Schema::dropIfExists('nhom_hang');
    }
};
