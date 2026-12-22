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
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            // Toa do de tim cua hang gan nhat (tra cuu ton kho, gan don online).
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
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

        Schema::table('users', function (Blueprint $table) {
            // Nhan vien nghi viec thi tat, khong xoa, de giu lich su don hang/phieu.
            $table->boolean('is_active')->default(true)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::dropIfExists('org_units');
    }
};
