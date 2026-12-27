<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Giam sat truy cap (VH-11). Thoi gian luu gio quoc te.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('luot_truy_cap', function (Blueprint $table) {
            $table->id();
            $table->dateTime('thoi_diem')->index();
            $table->string('dia_chi_ip', 45);
            $table->string('phuong_thuc', 10);
            // Mau duong dan da khop (vd /san-pham/{slug}), khong luu duong dan that.
            $table->string('mau_duong_dan', 191);
            $table->unsignedSmallInteger('ma_phan_hoi');
            $table->unsignedInteger('thoi_gian_ms');
            $table->boolean('bi_chan')->default(false);
            $table->index(['dia_chi_ip', 'thoi_diem']);
            $table->index(['ma_phan_hoi', 'thoi_diem']);
            $table->index(['mau_duong_dan', 'thoi_diem']);
        });

        Schema::create('lenh_chan_ip', function (Blueprint $table) {
            $table->id();
            $table->string('dia_chi_ip', 45);
            $table->string('ly_do');
            $table->foreignId('nguoi_chan_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('bat_dau');
            $table->dateTime('het_han')->index();
            $table->foreignId('nguoi_go_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('go_luc')->nullable();
            // Bang dia_chi_ip khi lenh chua dong, rong khi da dong: moi IP chi mot lenh dang mo.
            $table->string('ip_dang_chan', 45)->nullable()->unique();
            $table->index(['dia_chi_ip', 'het_han']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lenh_chan_ip');
        Schema::dropIfExists('luot_truy_cap');
    }
};
