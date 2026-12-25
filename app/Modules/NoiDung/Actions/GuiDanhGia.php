<?php

namespace App\Modules\NoiDung\Actions;

use App\Models\User;
use App\Modules\NoiDung\Models\DanhGia;
use App\Modules\NoiDung\Support\ChanGuiRac;
use App\Support\DanhMucWeb;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Khach gui danh gia tu trang web (the ND-06): luon cho duyet. Moi tai khoan hoac email vang lai mot danh gia
 * dang cho hoac da duyet cho mot san pham.
 */
class GuiDanhGia
{
    /**
     * @param  array{so_sao?: mixed, noi_dung?: mixed, ho_ten?: mixed, email?: mixed}  $duLieu  ho_ten, email chi doc khi khach vang lai
     * @param  string  $bay  o bay an tren bieu mau; nguoi that de trong
     *
     * @throws ValidationException
     */
    public function handle(?User $khach, int $sanPham, array $duLieu, string $diaChiMang, string $bay = ''): void
    {
        // May dien vao o bay: tra loi nhu da nhan, khong luu.
        if ($bay !== '') {
            return;
        }

        if ($khach !== null) {
            $duLieu = ['ho_ten' => mb_substr($khach->name, 0, 100), 'email' => $khach->email] + $duLieu;
        }
        foreach (['ho_ten', 'email', 'noi_dung'] as $o) {
            if (is_string($duLieu[$o] ?? null)) {
                $duLieu[$o] = trim($duLieu[$o]);
            }
        }
        if (is_string($duLieu['email'] ?? null)) {
            $duLieu['email'] = Str::lower($duLieu['email']);
        }

        $hopLe = Validator::make($duLieu, [
            'so_sao' => ['required', 'integer', 'between:1,5'],
            'noi_dung' => ['nullable', 'string', 'max:1000'],
            'ho_ten' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [], ['so_sao' => 'số sao', 'noi_dung' => 'nội dung', 'ho_ten' => 'họ tên', 'email' => 'email'])->validate();

        // Nhieu nguoi chung mot dia chi mang (wifi cua hang, mang di dong) nen gioi han theo dia chi rong hon.
        ChanGuiRac::dem([
            'danh-gia:ip:'.$diaChiMang => 20,
            $khach !== null ? 'danh-gia:tk:'.$khach->id : 'danh-gia:email:'.sha1($hopLe['email']) => 5,
        ], 'danh_gia');

        DB::transaction(function () use ($khach, $sanPham, $hopLe): void {
            // Khoa dong san pham truoc khi kiem trung: bang khong co rang buoc khong trung.
            DB::table('san_pham')->where('id', $sanPham)->lockForUpdate()->first();
            if (! DanhMucWeb::sanPhamDangBan()->where('san_pham.id', $sanPham)->exists()) {
                throw ValidationException::withMessages(['danh_gia' => 'Sản phẩm này không còn trên trang web.']);
            }

            $daGui = DanhGia::query()->where('san_pham_id', $sanPham)->whereIn('trang_thai', ['cho_duyet', 'da_duyet'])
                ->when($khach !== null,
                    fn ($q) => $q->where('tai_khoan_id', $khach->id),
                    // Chi so voi danh gia vang lai: go email cua nguoi co tai khoan khong chan duoc ho.
                    fn ($q) => $q->whereNull('tai_khoan_id')->where('email', $hopLe['email']))
                ->exists();

            if ($daGui) {
                // Vang lai: tra loi nhu da nhan de khong lo email nao da gui.
                if ($khach === null) {
                    return;
                }
                throw ValidationException::withMessages(['danh_gia' => 'Bạn đã gửi đánh giá cho sản phẩm này rồi.']);
            }

            DanhGia::query()->forceCreate([
                'san_pham_id' => $sanPham,
                'tai_khoan_id' => $khach?->id,
                'ho_ten' => $hopLe['ho_ten'],
                'email' => $hopLe['email'],
                'so_sao' => (int) $hopLe['so_sao'],
                'noi_dung' => ($hopLe['noi_dung'] ?? '') ?: null,
                'trang_thai' => 'cho_duyet',
            ]);
        }, 3);
    }
}
