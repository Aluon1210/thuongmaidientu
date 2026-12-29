<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phieu_bao_hanh', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('don_vi_id')->constrained('org_units')->restrictOnDelete();
            $table->foreignId('chi_tiet_don_hang_id')->constrained('chi_tiet_don_hang')->restrictOnDelete();
            $table->foreignId('khach_hang_id')->constrained('khach_hang')->restrictOnDelete();
            $table->foreignId('nguoi_tiep_nhan_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('nguoi_phu_trach_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('nguoi_tra_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('trang_thai', 30)->default('tiep_nhan');
            $table->string('ten_hang');
            $table->string('so_seri')->nullable()->index('bh_seri');
            $table->date('bao_hanh_den');
            $table->string('ten_nguoi_giao');
            $table->string('so_dien_thoai_lien_he', 20);
            $table->text('mo_ta_loi');
            $table->text('tinh_trang_tiep_nhan');
            $table->text('phu_kien_kem_theo')->nullable();
            $table->date('ngay_hen_tra')->nullable();
            $table->text('ket_qua_xu_ly')->nullable();
            $table->text('ghi_chu_noi_bo')->nullable();
            $table->dateTime('tiep_nhan_luc');
            $table->dateTime('bat_dau_xu_ly_luc')->nullable();
            $table->dateTime('san_sang_tra_luc')->nullable();
            $table->dateTime('tra_luc')->nullable();
            $table->string('ten_nguoi_nhan_lai')->nullable();
            $table->timestamps();
            $table->index(['don_vi_id', 'trang_thai', 'created_at'], 'bh_don_vi_trang_thai');
            $table->index(['chi_tiet_don_hang_id', 'trang_thai'], 'bh_dong_trang_thai');
            $table->index(['nguoi_phu_trach_id', 'trang_thai'], 'bh_nguoi_trang_thai');
        });
    }

    public function down(): void
    {
        if (DB::table('phieu_bao_hanh')->exists()) {
            throw new RuntimeException('Phiếu bảo hành đã có dữ liệu; cần sao lưu và phương án phục hồi trước khi quay lui.');
        }
        Schema::dropIfExists('phieu_bao_hanh');
    }
};
