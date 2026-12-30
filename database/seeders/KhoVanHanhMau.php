<?php

namespace Database\Seeders;

use App\Actions\ChuyenKho;
use App\Actions\NhapHang;
use App\Models\GiaBanTheoNuoc;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class KhoVanHanhMau
{
    public function __construct(private BuocVanHanhMau $buoc, private ToChucVanHanhMau $toChuc) {}

    /** @param list<int> $hang
     * @return array<string, list<int>>
     */
    public static function phanBo(array $hang): array
    {
        $kq = [];
        foreach (ToChucVanHanhMau::CUA_HANG as $s => $ma) {
            $chon = [];
            foreach (array_chunk($hang, 10) as $nhom => $ids) {
                usort($ids, fn (int $a, int $b): int => strcmp(hash('sha256', 'mau-20261229-'.$a), hash('sha256', 'mau-20261229-'.$b)));
                for ($k = 0; $k < 4; $k++) {
                    $chon[] = $ids[($s * 2 + $k) % 10];
                }
            }
            $kq[$ma] = $chon;
        }

        return $kq;
    }

    /** @param list<int> $hang
     * @param  list<int>  $ncc
     */
    public function nhap(CarbonImmutable $moc, array $hang, array $ncc): void
    {
        $chu = $this->toChuc->chu();
        $goc = OrgUnit::query()->whereNull('parent_id')->firstOrFail();
        $gia = DB::table('gia_ban_theo_nuoc')->where('quoc_gia_id', GiaBanTheoNuoc::idNuoc())->whereIn('bien_the_id', $hang)->pluck('gia_ban', 'bien_the_id');
        $nhap = app(NhapHang::class);
        $tach = array_chunk($hang, 14);
        $hanMuc = app(BusinessSettings::class)->purchase_approval_amount;
        for ($i = 0; $i < 20; $i++) {
            // 15 phieu dau la hang nen; phieu cho duyet va nhap nam trong may ngay gan day.
            BuocVanHanhMau::luc($i < 15 ? $moc->subDays(420)->addHours($i) : $moc->subDays(20 - $i));
            ToChucVanHanhMau::voi($chu, $goc, fn (): int => $this->buoc->chay('nhap-'.$i, 'phieu_nhap_hang', function () use ($i, $tach, $hang, $gia, $hanMuc, $nhap, $chu, $ncc): int {
                $ids = $i < 15 ? $tach[$i] : [$hang[10]];
                $dong = [];
                foreach ($ids as $id) {
                    $giaNhap = intdiv((int) $gia[$id] * 7, 10);
                    $so = $i < 15 ? 180 : ($i < 18 ? intdiv($hanMuc, max(1, $giaNhap)) + 1 : 4);
                    if ($so > 1000000) {
                        throw new RuntimeException('Hạn mức nhập quá lớn để tạo phiếu chờ duyệt hợp lệ.');
                    }
                    $dong[] = ['bien_the_id' => $id, 'so_luong' => $so, 'gia_nhap' => $giaNhap, 'thue_suat' => '10'];
                }
                $p = $nhap->luu($chu, ['don_vi_id' => ToChucVanHanhMau::donVi('A-KHO')->id, 'nha_cung_cap_id' => $ncc[$i % 4],
                    'ghi_chu' => 'Dữ liệu mẫu: nhập đợt '.($i + 1), 'dong' => $dong]);
                if ($i < 18) {
                    $nhap->hoanThanh($chu, $p->id);
                }
                if ($i < 15 && $p->refresh()->trang_thai === 'cho_duyet') {
                    $nhap->duyet($chu, $p->id);
                }

                return $p->id;
            }));
        }
    }

    /** @param array<string, list<int>> $phanBo
     * @param  array<string, list<int>>  $nhanSu
     */
    public function chuyen(CarbonImmutable $moc, array $phanBo, array $nhanSu): void
    {
        $chu = $this->toChuc->chu();
        $goc = OrgUnit::query()->whereNull('parent_id')->firstOrFail();
        $chuyen = app(ChuyenKho::class);
        for ($i = 0; $i < 25; $i++) {
            BuocVanHanhMau::luc($i < 15 ? $moc->subDays(410)->addHours($i) : $moc->subDay()->addHours($i - 15));
            $ma = ToChucVanHanhMau::CUA_HANG[$i < 15 ? intdiv($i, 3) : ($i - 15) % 5];
            $ids = $i < 15 ? array_chunk($phanBo[$ma], 27)[$i % 3] : array_slice($phanBo[$ma], ($i * 7) % 60, 4);
            ToChucVanHanhMau::voi($chu, $goc, fn (): int => $this->buoc->chay('chuyen-'.$i, 'phieu_chuyen_kho', function () use ($i, $ma, $ids, $chuyen, $chu, $nhanSu): int {
                $den = ToChucVanHanhMau::donVi($ma);
                $p = $chuyen->luu($chu, ['tu_don_vi_id' => ToChucVanHanhMau::donVi('A-KHO')->id, 'den_don_vi_id' => $den->id,
                    'ghi_chu' => 'Dữ liệu mẫu: phân phối đợt '.($i + 1), 'dong' => array_map(fn (int $id): array => ['bien_the_id' => $id, 'so_luong' => $i < 15 ? 40 : 3], $ids)]);
                if ($i < 23) {
                    $chuyen->gui($chu, $p->id);
                }
                if ($i < 20) {
                    $chuyen->duyet($chu, $p->id);
                }
                if ($i < 15) {
                    $thuKho = User::query()->findOrFail($nhanSu[$ma][1]);
                    ToChucVanHanhMau::voi($thuKho, $den, fn () => $chuyen->nhan($thuKho, $p->id));
                }

                return $p->id;
            }));
        }
    }
}
