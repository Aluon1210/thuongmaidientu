<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BC-07: moi dong gan voi dung mot nhom_hang_id HOAC san_pham_id. SQLite (kiem thu) khong
 * ALTER TABLE them duoc rang buoc CHECK sau khi tao bang nhu MariaDB, nen phai viet CREATE TABLE
 * rieng co san CHECK ngay tu dau cho nhanh do.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement(<<<'SQL'
                create table quy_tac_hoa_hong (
                    id integer primary key autoincrement,
                    nhom_hang_id integer null references nhom_hang(id),
                    san_pham_id integer null references san_pham(id),
                    nhom_hang_id_khoa integer as (coalesce(nhom_hang_id, 0)) virtual,
                    san_pham_id_khoa integer as (coalesce(san_pham_id, 0)) virtual,
                    kieu varchar(20) not null,
                    muc integer unsigned not null,
                    ap_dung_tu date not null,
                    nguoi_dat_id integer not null references users(id),
                    created_at datetime null,
                    updated_at datetime null,
                    check ((nhom_hang_id is null) != (san_pham_id is null))
                )
                SQL);
            DB::statement('create unique index quy_tac_hoa_hong_khong_trung on quy_tac_hoa_hong (nhom_hang_id_khoa, san_pham_id_khoa, ap_dung_tu)');
            DB::statement('create index quy_tac_hoa_hong_nhom_hang_id_ap_dung_tu_index on quy_tac_hoa_hong (nhom_hang_id, ap_dung_tu)');
            DB::statement('create index quy_tac_hoa_hong_san_pham_id_ap_dung_tu_index on quy_tac_hoa_hong (san_pham_id, ap_dung_tu)');

            return;
        }

        Schema::create('quy_tac_hoa_hong', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nhom_hang_id')->nullable()->constrained('nhom_hang');
            $table->foreignId('san_pham_id')->nullable()->constrained('san_pham');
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

        DB::statement('alter table quy_tac_hoa_hong add constraint quy_tac_hoa_hong_dung_mot_doi_tuong check ((nhom_hang_id is null) != (san_pham_id is null))');
    }

    public function down(): void
    {
        Schema::dropIfExists('quy_tac_hoa_hong');
    }
};
