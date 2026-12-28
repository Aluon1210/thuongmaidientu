<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tien da vao tai khoan cong ty (the QUAY-16). Moi ma giao dich ngan hang mot dong.
        Schema::create('tien_ve', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('so_tien');
            $table->string('noi_dung', 500);
            $table->string('ma_giao_dich', 100)->unique();
            $table->timestamp('nhan_luc');
            // bam_tay, ngan_hang.
            $table->string('nguon', 20);
            // Ma don hoac ma tam cua gio tim thay trong noi dung.
            $table->string('ma_tham_chieu', 25)->nullable()->index();
            $table->foreignId('don_hang_id')->nullable()->constrained('don_hang');
            $table->foreignId('nguoi_nhap_id')->nullable()->constrained('users');
            $table->timestamp('xu_ly_luc')->nullable();
            $table->foreignId('nguoi_xu_ly_id')->nullable()->constrained('users');
            $table->string('ghi_chu_xu_ly')->nullable();
            // Ke toan doi chieu khoan go tay voi sao ke: khop, khong_thay; trong la chua doi chieu.
            $table->string('doi_chieu', 20)->nullable();
            $table->timestamp('doi_chieu_luc')->nullable();
            $table->foreignId('nguoi_doi_chieu_id')->nullable()->constrained('users');
            $table->string('ghi_chu_doi_chieu')->nullable();
            $table->timestamps();

            $table->index(['nguon', 'doi_chieu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tien_ve');
    }
};
