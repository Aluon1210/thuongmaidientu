<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chi_tieu_thang', function (Blueprint $table): void {
            $table->id();
            // Ngay dau thang (gio Viet Nam), vd 2026-12-01.
            $table->date('thang');
            $table->foreignId('don_vi_id')->constrained('org_units');
            // Trong: chi tieu cua ca cua hang. Co gia tri: phan chia rieng cho nhan vien do.
            $table->foreignId('nhan_vien_id')->nullable()->constrained('users');
            // MariaDB khong chan hai dong nhan_vien_id trong trung nhau trong khoa khong trung, nen
            // them cot ao quy ve 0 de ep duy nhat: moi don vi chi mot dong chi tieu cua hang moi thang.
            $table->unsignedBigInteger('nhan_vien_id_khoa')->virtualAs('coalesce(nhan_vien_id, 0)');
            $table->unsignedBigInteger('so_tien');
            $table->timestamps();

            $table->unique(['thang', 'don_vi_id', 'nhan_vien_id_khoa'], 'chi_tieu_thang_khong_trung');
            $table->index(['don_vi_id', 'thang']);
            $table->index(['nhan_vien_id', 'thang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chi_tieu_thang');
    }
};
