<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Kalnoy\Nestedset\NestedSet;

return new class extends Migration
{
    /**
     * Cay to chuc: doanh nghiep (goc) -> chuoi -> vung -> cua hang / kho.
     * Mot bang cho moi cap; cot `type` cho biet don vi thuoc loai nao.
     */
    public function up(): void
    {
        Schema::create('org_units', function (Blueprint $table) {
            $table->id();
            // Them parent_id, _lft, _rgt de truy van "moi don vi con" bang mot cau lenh.
            NestedSet::columns($table);
            $table->string('type', 20)->index();
            // Tinh cua cua hang: nhom xuyen qua cac chuoi, de quan ly tinh thay duoc (khong phai quan he cha con).
            $table->foreignId('province_id')->nullable()->constrained('org_units');
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            // Toa do de tim cua hang gan nhat (tra cuu ton kho, gan don online).
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            // Cua hang moi chua nhan don web cho den khi cap tren bat; ngay trong la nhan tu luc bat.
            $table->boolean('nhan_don_truc_tuyen')->default(false);
            $table->date('nhan_don_tu_ngay')->nullable();
            $table->timestamps();
        });

        // He thong danh cho mot doanh nghiep, nen goc cay luon ton tai.
        // Chu doanh nghiep doi ten trong /admin.
        DB::table('org_units')->insert([
            'parent_id' => null,
            '_lft' => 1,
            '_rgt' => 2,
            'type' => 'company',
            'name' => 'Doanh nghiệp',
            'code' => 'DN',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('org_units');
    }
};
