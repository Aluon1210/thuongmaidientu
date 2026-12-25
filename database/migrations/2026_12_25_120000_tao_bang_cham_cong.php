<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cham_cong', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nhan_vien_id')->constrained('users');
            $table->foreignId('don_vi_id')->constrained('org_units');
            // dateTime: timestamp dau tien cua bang co the bi MariaDB tu gan ON UPDATE.
            $table->dateTime('vao_luc');
            $table->dateTime('ra_luc')->nullable()->comment('Trong = chua tan lam');
            $table->string('ip_vao', 45)->nullable();
            $table->string('ip_ra', 45)->nullable();
            $table->timestamps();

            $table->index(['nhan_vien_id', 'ra_luc']);
            $table->index(['nhan_vien_id', 'vao_luc']);
            $table->index(['don_vi_id', 'vao_luc']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cham_cong');
    }
};
