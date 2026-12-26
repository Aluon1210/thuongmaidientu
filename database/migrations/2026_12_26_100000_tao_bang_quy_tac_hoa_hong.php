<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BC-07: moi dong gan voi dung mot nhom_hang_id HOAC san_pham_id. SQLite khong ALTER TABLE them
 * duoc rang buoc CHECK sau khi tao bang nhu MariaDB, nen tren SQLite QuyTacHoaHong::dat() tu
 * chan dieu nay o tang ung dung; CHECK chi them khi chay tren MariaDB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quy_tac_hoa_hong', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nhom_hang_id')->nullable()->constrained('nhom_hang')->cascadeOnDelete();
            $table->foreignId('san_pham_id')->nullable()->constrained('san_pham')->cascadeOnDelete();
            // Cot ao de ep khong trung: MariaDB coi hai NULL la khac nhau trong chi muc khong trung.
            $table->unsignedBigInteger('nhom_hang_id_khoa')->virtualAs('coalesce(nhom_hang_id, 0)');
            $table->unsignedBigInteger('san_pham_id_khoa')->virtualAs('coalesce(san_pham_id, 0)');
            // phan_tram: muc la phan van (muc/100 = %); so_tien: muc la so dong tren moi san pham ban ra.
            $table->string('kieu', 20);
            $table->unsignedInteger('muc');
            // Ngay gio Viet Nam.
            $table->date('ap_dung_tu');
            $table->foreignId('nguoi_dat_id')->constrained('users');
            $table->timestamps();

            $table->unique(['nhom_hang_id_khoa', 'san_pham_id_khoa', 'ap_dung_tu'], 'quy_tac_hoa_hong_khong_trung');
            $table->index(['nhom_hang_id', 'ap_dung_tu']);
            $table->index(['san_pham_id', 'ap_dung_tu']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('alter table quy_tac_hoa_hong add constraint quy_tac_hoa_hong_dung_mot_doi_tuong check ((nhom_hang_id is null) != (san_pham_id is null))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quy_tac_hoa_hong');
    }
};
