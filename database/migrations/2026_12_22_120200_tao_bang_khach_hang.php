<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Khach hang dung chung toan doanh nghiep, nhan dien bang so dien thoai (thiet ke: thiet-ke-co-so-du-lieu, muc 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khach_hang', function (Blueprint $table) {
            $table->id();
            // Tai khoan trang web; xoa tai khoan thi chi mat lien ket, khach va lich su mua con nguyen.
            $table->foreignId('tai_khoan_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('so_dien_thoai', 20)->unique();
            $table->string('ten');
            $table->string('email')->nullable();
            $table->string('dia_chi')->nullable();
            $table->text('ghi_chu')->nullable();
            // Thu tri an (sinh nhat, dat moc diem, cam on mua hang). Khach bam lien ket cuoi thu thi ghi thoi diem ngung.
            $table->date('ngay_sinh')->nullable();
            $table->timestamp('ngung_nhan_thu_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('khach_hang');
    }
};
