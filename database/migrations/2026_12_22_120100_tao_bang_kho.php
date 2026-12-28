<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ton kho, bien dong kho, nha cung cap va cac phieu kho (thiet ke: thiet-ke-co-so-du-lieu, muc 2).
 * Khoa ngoai khong ghi hanh vi xoa thi mac dinh chan xoa, de giu lich su chung tu.
 * Trang thai phieu: ban_nhap, cho_duyet, hoan_thanh, da_huy (chuyen kho: dang_chuyen, da_nhan thay cho hoan_thanh).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Mot dong cho moi cap don vi - bien the; co dong nghia la don vi do ban/chua bien the nay.
        Schema::create('ton_kho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('org_units');
            $table->foreignId('bien_the_id')->constrained('bien_the');
            $table->integer('so_luong')->default(0);
            $table->bigInteger('gia_von_binh_quan')->default(0);
            // 0 = khong canh bao sap het.
            $table->integer('ton_toi_thieu')->default(0);
            $table->timestamps();

            $table->unique(['don_vi_id', 'bien_the_id']);
            $table->index(['bien_the_id', 'so_luong']);
        });

        // Moi lan ton thay doi ghi mot dong. Doi soat: ton_kho.so_luong = tong bien_dong_kho.so_luong.
        Schema::create('bien_dong_kho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('org_units');
            $table->foreignId('bien_the_id')->constrained('bien_the');
            $table->integer('so_luong');
            $table->bigInteger('gia_von');
            $table->integer('ton_sau');
            // Ten ngan cua chung tu nguon (phieu_nhap_hang, phieu_chuyen_kho, phieu_kiem_ke, don_hang), khong luu ten lop PHP.
            $table->string('loai_chung_tu', 30);
            $table->unsignedBigInteger('chung_tu_id');
            $table->foreignId('nguoi_thuc_hien_id')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['don_vi_id', 'bien_the_id', 'created_at']);
            $table->index(['loai_chung_tu', 'chung_tu_id']);
        });

        Schema::create('nha_cung_cap', function (Blueprint $table) {
            $table->id();
            $table->string('ten');
            $table->string('so_dien_thoai', 30)->nullable();
            $table->string('dia_chi')->nullable();
            $table->string('ma_so_thue', 20)->nullable();
            $table->text('ghi_chu')->nullable();
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestamps();
        });

        Schema::create('phieu_nhap_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('org_units');
            $table->foreignId('nha_cung_cap_id')->constrained('nha_cung_cap');
            $table->string('trang_thai', 20)->default('ban_nhap');
            // Luu lai de so nguong duyet va cong cong no. Gom ca thue (so phai tra nha cung cap).
            $table->bigInteger('tong_tien')->default(0);
            $table->bigInteger('tien_thue')->default(0);
            $table->string('ghi_chu')->nullable();
            $table->foreignId('nguoi_tao_id')->constrained('users');
            // Nguoi sua cuoi: cung nhu nguoi lap, khong tu duyet.
            $table->foreignId('nguoi_sua_id')->nullable()->constrained('users');
            $table->foreignId('nguoi_duyet_id')->nullable()->constrained('users');
            $table->timestamp('duyet_luc')->nullable();
            $table->string('ly_do_tu_choi')->nullable();
            $table->timestamp('hoan_thanh_luc')->nullable();
            $table->timestamps();

            $table->index(['don_vi_id', 'trang_thai']);
        });

        Schema::create('chi_tiet_phieu_nhap_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phieu_nhap_hang_id')->constrained('phieu_nhap_hang')->cascadeOnDelete();
            $table->foreignId('bien_the_id')->constrained('bien_the');
            $table->integer('so_luong');
            // Gia chua thue GTGT (QD-03), cung la gia von khi ghi kho.
            $table->bigInteger('gia_nhap');
            // Ma thue suat nhu san pham: 0, 5, 8, 10, KCT, KKKNT.
            $table->string('thue_suat', 10)->default('10');
        });

        Schema::create('phieu_chi_nha_cung_cap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nha_cung_cap_id')->constrained('nha_cung_cap');
            $table->foreignId('don_vi_id')->constrained('org_units');
            $table->bigInteger('so_tien');
            // tien_mat hoac chuyen_khoan.
            $table->string('hinh_thuc', 20);
            $table->timestamp('chi_luc');
            $table->string('ghi_chu')->nullable();
            $table->foreignId('nguoi_tao_id')->constrained('users');
            $table->timestamps();
        });

        Schema::create('phieu_chuyen_kho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tu_don_vi_id')->constrained('org_units');
            $table->foreignId('den_don_vi_id')->constrained('org_units');
            $table->string('trang_thai', 20)->default('ban_nhap');
            $table->string('ghi_chu')->nullable();
            $table->foreignId('nguoi_tao_id')->constrained('users');
            $table->foreignId('nguoi_duyet_id')->nullable()->constrained('users');
            $table->timestamp('duyet_luc')->nullable();
            $table->timestamp('xuat_luc')->nullable();
            $table->timestamp('nhan_luc')->nullable();
            $table->foreignId('nguoi_nhan_id')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('chi_tiet_phieu_chuyen_kho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phieu_chuyen_kho_id')->constrained('phieu_chuyen_kho')->cascadeOnDelete();
            $table->foreignId('bien_the_id')->constrained('bien_the');
            $table->integer('so_luong');
            // Dien luc xuat kho, lay gia von binh quan cua noi gui.
            $table->bigInteger('gia_von')->default(0);
        });

        Schema::create('phieu_kiem_ke', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('org_units');
            // kiem_ke hoac ton_dau_ky. Mac dinh ton_dau_ky: phieu kiem ke luon ghi ro loai.
            $table->string('loai', 20)->default('ton_dau_ky');
            $table->string('trang_thai', 20)->default('ban_nhap');
            $table->string('ghi_chu')->nullable();
            $table->foreignId('nguoi_tao_id')->constrained('users');
            // Nguoi ghi so dem cuoi: cung nhu nguoi lap, khong tu duyet.
            $table->foreignId('nguoi_sua_id')->nullable()->constrained('users');
            // Id moi nguoi tung ghi so dem (chi them): khong ai trong so nay tu duyet.
            $table->json('nguoi_dem')->nullable();
            $table->foreignId('nguoi_duyet_id')->nullable()->constrained('users');
            $table->timestamp('duyet_luc')->nullable();
            $table->string('ly_do_tu_choi')->nullable();
            $table->timestamp('hoan_thanh_luc')->nullable();
            $table->timestamps();
        });

        Schema::create('chi_tiet_phieu_kiem_ke', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phieu_kiem_ke_id')->constrained('phieu_kiem_ke')->cascadeOnDelete();
            $table->foreignId('bien_the_id')->constrained('bien_the');
            $table->integer('so_luong_he_thong');
            // Trong la chua dem, khac dem duoc 0.
            $table->integer('so_luong_dem')->nullable();
            // Ton he thong dung luc dem dong nay: chenh lech = so_luong_dem - cot nay.
            $table->integer('so_luong_he_thong_luc_dem')->nullable();
            // Id dong so kho cuoi cung cua mat hang luc dem: nhap vao so sau moc nay thi phai dem lai.
            $table->unsignedBigInteger('bien_dong_cuoi_id')->nullable();

            $table->unique(['phieu_kiem_ke_id', 'bien_the_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chi_tiet_phieu_kiem_ke');
        Schema::dropIfExists('phieu_kiem_ke');
        Schema::dropIfExists('chi_tiet_phieu_chuyen_kho');
        Schema::dropIfExists('phieu_chuyen_kho');
        Schema::dropIfExists('phieu_chi_nha_cung_cap');
        Schema::dropIfExists('chi_tiet_phieu_nhap_hang');
        Schema::dropIfExists('phieu_nhap_hang');
        Schema::dropIfExists('nha_cung_cap');
        Schema::dropIfExists('bien_dong_kho');
        Schema::dropIfExists('ton_kho');
    }
};
