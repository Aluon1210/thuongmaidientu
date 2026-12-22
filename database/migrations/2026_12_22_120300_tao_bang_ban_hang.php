<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ca lam, don hang, thanh toan, lich su diem va ma PIN duyet (thiet ke: thiet-ke-co-so-du-lieu, muc 2).
 * Don tra hang la mot don am tro ve don goc; hoan tien la thanh toan am.
 * Khoa ngoai khong ghi hanh vi xoa thi mac dinh chan xoa, de giu lich su chung tu.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Ca theo tung thu ngan (moi nguoi mot ket).
        Schema::create('ca_lam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('org_units');
            $table->foreignId('thu_ngan_id')->constrained('users');
            $table->bigInteger('tien_dau_ca');
            $table->timestamp('mo_luc');
            $table->timestamp('dong_luc')->nullable();
            // Chup lai luc dong ca; chenh lech = dem duoc - du kien, khong luu rieng.
            $table->bigInteger('tien_mat_du_kien')->nullable();
            $table->bigInteger('tien_mat_dem_duoc')->nullable();
            $table->string('ghi_chu')->nullable();
            $table->foreignId('nguoi_xac_nhan_id')->nullable()->constrained('users');
            $table->timestamp('xac_nhan_luc')->nullable();
            $table->timestamps();

            $table->index(['thu_ngan_id', 'dong_luc']);
        });

        // Trang thai: cho_xac_nhan, dang_giao, hoan_thanh, giao_that_bai, da_huy. Kenh: tai_quay, truc_tuyen.
        Schema::create('don_hang', function (Blueprint $table) {
            $table->id();
            $table->string('kenh', 20);
            $table->string('trang_thai', 20);
            $table->foreignId('don_vi_id')->constrained('org_units');
            // Bat buoc khi don co hang bao hanh; kiem tra o nghiep vu ban hang.
            $table->foreignId('khach_hang_id')->nullable()->constrained('khach_hang');
            $table->foreignId('don_goc_id')->nullable()->constrained('don_hang');
            // Cac cot nguoi dung cho phep trong: don truc tuyen do khach dat.
            $table->foreignId('nguoi_tao_id')->nullable()->constrained('users');
            $table->foreignId('nguoi_ban_id')->nullable()->constrained('users');
            $table->bigInteger('tien_hang');
            $table->bigInteger('tien_giam_gia')->default(0);
            $table->foreignId('nguoi_duyet_giam_gia_id')->nullable()->constrained('users');
            $table->bigInteger('tien_tru_diem')->default(0);
            $table->bigInteger('tong_tien');
            $table->string('ghi_chu')->nullable();
            $table->string('ten_nguoi_nhan')->nullable();
            $table->string('so_dien_thoai_nhan', 20)->nullable();
            $table->string('dia_chi_giao')->nullable();
            $table->decimal('vi_do_giao', 10, 7)->nullable();
            $table->decimal('kinh_do_giao', 10, 7)->nullable();
            $table->foreignId('nguoi_giao_id')->nullable()->constrained('users');
            $table->timestamp('bat_dau_giao_luc')->nullable();
            $table->timestamp('hoan_thanh_luc')->nullable();
            $table->timestamp('huy_luc')->nullable();
            $table->foreignId('nguoi_huy_id')->nullable()->constrained('users');
            $table->foreignId('nguoi_duyet_huy_id')->nullable()->constrained('users');
            $table->string('ly_do_huy')->nullable();
            $table->timestamps();

            $table->index(['don_vi_id', 'hoan_thanh_luc']);
            $table->index(['don_vi_id', 'trang_thai']);
            $table->index(['khach_hang_id', 'hoan_thanh_luc']);
        });

        Schema::create('chi_tiet_don_hang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id')->constrained('don_hang')->cascadeOnDelete();
            $table->foreignId('bien_the_id')->constrained('bien_the');
            // Dong tra hang tro ve dong da ban.
            $table->foreignId('dong_goc_id')->nullable()->constrained('chi_tiet_don_hang');
            // Chup lai luc ban: ten, gia ban, gia von, thue suat khong doi khi san pham doi sau nay.
            $table->string('ten_hang');
            $table->integer('so_luong');
            $table->bigInteger('don_gia');
            $table->bigInteger('gia_von');
            $table->string('thue_suat', 10);
            $table->date('bao_hanh_den')->nullable();
            // Mot may mot dong; cho phep trung vi may tra lai roi ban lai.
            $table->string('so_seri', 100)->nullable()->index();
        });

        // Hinh thuc: tien_mat, chuyen_khoan, the_ngan_hang, vi_dien_tu, thu_ho.
        // Trang thai: cho_thanh_toan, da_thanh_toan, that_bai.
        Schema::create('thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id')->constrained('don_hang');
            $table->foreignId('ca_lam_id')->nullable()->constrained('ca_lam');
            $table->string('hinh_thuc', 20);
            $table->string('trang_thai', 20)->default('da_thanh_toan');
            $table->bigInteger('so_tien');
            // Ma giao dich cua ngan hang/cong thanh toan; khong trung de bao nhan tien lap lai khong ghi tien hai lan.
            $table->string('ma_giao_dich', 100)->nullable()->unique();
            $table->foreignId('nguoi_thu_id')->nullable()->constrained('users');
            $table->timestamp('thanh_toan_luc')->nullable();
            $table->timestamps();
        });

        // So diem hien co = tong so_diem; khong luu so du o cho khac.
        Schema::create('lich_su_diem', function (Blueprint $table) {
            $table->id();
            $table->foreignId('khach_hang_id')->constrained('khach_hang');
            $table->foreignId('don_hang_id')->nullable()->constrained('don_hang');
            $table->integer('so_diem');
            // tich_diem, doi_diem, tra_hang, dieu_chinh.
            $table->string('ly_do', 20);
            $table->foreignId('nguoi_tao_id')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // Ma PIN duyet tren may ban hang, luu dang da bam.
            $table->string('ma_pin')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ma_pin');
        });

        Schema::dropIfExists('lich_su_diem');
        Schema::dropIfExists('thanh_toan');
        Schema::dropIfExists('chi_tiet_don_hang');
        Schema::dropIfExists('don_hang');
        Schema::dropIfExists('ca_lam');
    }
};
