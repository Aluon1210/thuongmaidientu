<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Noi dung trang web kieu WordPress: bo anh san pham, bai viet, chuyen muc,
 * binh luan, danh gia (thiet ke: noi-dung-trang-web).
 * Kho anh va cac cot dang web cua san pham nam o tep tao_bang_danh_muc_san_pham.
 * Khoa ngoai khong ghi hanh vi xoa thi mac dinh chan xoa ban ghi dang duoc tro toi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('san_pham_anh', function (Blueprint $table) {
            $table->foreignId('san_pham_id')->constrained('san_pham')->cascadeOnDelete();
            $table->foreignId('anh_id')->constrained('anh');
            $table->unsignedSmallInteger('thu_tu')->default(0);
            $table->primary(['san_pham_id', 'anh_id']);
            $table->index('anh_id');
        });

        Schema::create('chuyen_muc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chuyen_muc_cha_id')->nullable()->constrained('chuyen_muc');
            $table->string('ten');
            $table->string('duong_dan')->unique();
            $table->timestamps();
        });

        Schema::create('bai_viet', function (Blueprint $table) {
            $table->id();
            // bai_viet (tin tuc) hoac trang (trang tinh).
            $table->string('loai', 20)->default('bai_viet');
            $table->foreignId('nguoi_viet_id')->constrained('users');
            $table->string('tieu_de');
            // Khong trung ke ca bai trong thung rac, de khoi phuc khong bi chiem duong dan.
            $table->string('duong_dan')->unique();
            $table->longText('noi_dung')->nullable();
            $table->foreignId('anh_dai_dien_id')->nullable()->constrained('anh');
            // ban_nhap, cho_duyet, da_dang; hen gio = da_dang va dang_luc o tuong lai.
            $table->string('trang_thai', 20)->default('ban_nhap');
            $table->timestamp('dang_luc')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['loai', 'trang_thai', 'dang_luc']);
        });

        Schema::create('bai_viet_chuyen_muc', function (Blueprint $table) {
            $table->foreignId('bai_viet_id')->constrained('bai_viet')->cascadeOnDelete();
            $table->foreignId('chuyen_muc_id')->constrained('chuyen_muc');
            $table->primary(['bai_viet_id', 'chuyen_muc_id']);
            $table->index('chuyen_muc_id');
        });

        // Trang thai binh luan, danh gia: cho_duyet, da_duyet, thu_rac.
        Schema::create('binh_luan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bai_viet_id')->constrained('bai_viet')->cascadeOnDelete();
            // Trong voi khach vang lai, hoac khi tai khoan bi xoa; ho_ten giu lai de van hien.
            $table->foreignId('tai_khoan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ho_ten', 100);
            $table->string('email')->nullable();
            $table->text('noi_dung');
            $table->string('trang_thai', 20)->default('cho_duyet');
            $table->text('tra_loi')->nullable();
            $table->timestamp('tra_loi_luc')->nullable();
            $table->timestamps();
            $table->index(['bai_viet_id', 'trang_thai']);
        });

        Schema::create('danh_gia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('san_pham_id')->constrained('san_pham')->cascadeOnDelete();
            $table->foreignId('tai_khoan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ho_ten', 100);
            $table->string('email')->nullable();
            // 1-5, kiem tra o nghiep vu.
            $table->unsignedTinyInteger('so_sao');
            $table->text('noi_dung')->nullable();
            $table->string('trang_thai', 20)->default('cho_duyet');
            $table->text('tra_loi')->nullable();
            $table->timestamp('tra_loi_luc')->nullable();
            $table->timestamps();
            $table->index(['san_pham_id', 'trang_thai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('danh_gia');
        Schema::dropIfExists('binh_luan');
        Schema::dropIfExists('bai_viet_chuyen_muc');
        Schema::dropIfExists('bai_viet');
        Schema::dropIfExists('chuyen_muc');
        Schema::dropIfExists('san_pham_anh');
    }
};
