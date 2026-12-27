<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BC-08: hoa hong theo dong don. Muc va nguoi ban chep lai luc tinh. So co dau: tra hang va huy la am.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hoa_hong', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('don_hang_id')->constrained('don_hang')->cascadeOnDelete();
            // Don tra hang: dong cua don tra, khong phai dong goc.
            $table->foreignId('chi_tiet_don_hang_id')->constrained('chi_tiet_don_hang')->cascadeOnDelete();
            $table->string('loai', 20); // ban, tra_hang, huy_don
            $table->foreignId('nguoi_ban_id')->constrained('users');
            $table->foreignId('don_vi_id')->constrained('org_units');
            $table->string('kieu', 20);
            $table->unsignedInteger('muc');
            $table->integer('so_luong');
            // Tien thuc thu cua dong va hoa hong, dong.
            $table->bigInteger('co_so');
            $table->bigInteger('so_tien');
            // Quyet dinh dong thuoc thang nao.
            $table->timestamp('ghi_nhan_luc');
            $table->timestamps();

            $table->unique(['chi_tiet_don_hang_id', 'loai'], 'hoa_hong_khong_trung');
            $table->index(['nguoi_ban_id', 'ghi_nhan_luc']);
            $table->index(['don_vi_id', 'ghi_nhan_luc']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hoa_hong');
    }
};
