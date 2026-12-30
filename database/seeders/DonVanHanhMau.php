<?php

namespace Database\Seeders;

use App\Models\GiaBanTheoNuoc;
use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\BaoHanh\Actions\XuLyBaoHanh;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

final class DonVanHanhMau
{
    public function __construct(private BuocVanHanhMau $buoc) {}

    /** @param list<int> $khach
     * @param  array<string, list<int>>  $nhanSu
     * @param  array<string, list<int>>  $phanBo
     */
    public function chay(CarbonImmutable $moc, array $khach, array $nhanSu, array $phanBo): void
    {
        $gia = DB::table('gia_ban_theo_nuoc')->where('quoc_gia_id', GiaBanTheoNuoc::idNuoc())->whereIn('bien_the_id', array_merge(...array_values($phanBo)))->pluck('gia_ban', 'bien_the_id');
        $lich = [];
        for ($i = 0; $i < 300; $i++) {
            $ngay = $i < 10 ? 400 : ($i >= 20 && $i < 70 ? 4 + $i % 10 : ($i * 17) % 60);
            $luc = $moc->subDays($ngay)->addSeconds($i * 3);
            $lich[] = [$luc, $i, 'tao'];
            if ($i < 180 || ($i >= 220 && $i < 235)) {
                $lich[] = [$luc->addMinutes(5), $i, 'xac_nhan'];
            }
            if ($i < 120) {
                $lich[] = [$luc->addMinutes(40), $i, 'hoan_thanh'];
            }
            if ($i >= 220 && $i < 235) {
                $lich[] = [$luc->addHours(2), $i, 'that_bai'];
            }
            if ($i >= 235 && $i < 250) {
                $lich[] = [$luc->addMinutes(15), $i, 'huy'];
            }
            if ($i >= 20 && $i < 40) {
                $lich[] = [$luc->addDays(2), $i, 'tra_hang'];
            }
            if ($i >= 40 && $i < 70) {
                $lich[] = [$luc->addDay(), $i, 'bao_hanh'];
                if ($i >= 48) {
                    $lich[] = [$luc->addDay()->addHour(), $i, 'xu_ly'];
                }
                if ($i >= 58) {
                    $lich[] = [$luc->addDay()->addHours(5), $i, 'cho_tra'];
                }
                if ($i >= 64) {
                    $lich[] = [$luc->addDays(2), $i, 'tra_may'];
                }
            }
        }
        usort($lich, fn (array $a, array $b): int => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
        foreach ($lich as [$luc, $i, $viec]) {
            BuocVanHanhMau::luc($luc);
            $ma = ToChucVanHanhMau::CUA_HANG[$i % 5];
            $nguoi = User::query()->findOrFail($nhanSu[$ma][2]);
            $noi = ToChucVanHanhMau::donVi($ma);
            $idKhach = $khach[$i % 100];
            if ($viec === 'tao') {
                // Moi gio co may bao hanh va mon phu; tao du dieu kien tra mot phan, tra het.
                $co = $phanBo[$ma];
                $gio = [$co[($i * 7) % 32] => 1, $co[32 + ($i * 11) % 48] => 1 + $i % 2];
                $tong = 0;
                foreach ($gio as $id => $so) {
                    $tong += (int) $gia[$id] * $so;
                }
                $u = User::query()->findOrFail($idKhach);
                $k = KhachHang::query()->where('tai_khoan_id', $u->id)->firstOrFail();
                if ($i < 250) {
                    $this->buoc->chay('don-'.$i, 'don_hang', function () use ($u, $k, $gio, $tong, $noi): int {
                        // Chi kho dem rieng cua tien trinh nay; khong xoa khoa cua nguoi dung that.
                        Cache::lock('dat-hang:'.$u->id)->forceRelease();
                        foreach (['dat-don:tk:'.$u->id, 'dat-don:so:'.$k->so_dien_thoai, 'dat-don:ip:'.request()->ip()] as $key) {
                            RateLimiter::clear($key);
                        }

                        return app(DatHang::class)->handle($u, $gio, (float) $noi->latitude, (float) $noi->longitude,
                            ['ten' => $k->ten, 'so_dien_thoai' => $k->so_dien_thoai, 'dia_chi' => $k->dia_chi ?? 'Địa chỉ mẫu', 'ghi_chu' => 'Đơn dữ liệu mẫu'], $tong);
                    });
                } else {
                    ToChucVanHanhMau::voi($nguoi, $noi, function () use ($i, $nguoi, $k, $gio, $tong): void {
                        $ca = $this->moCa('ban-'.$i, $nguoi);
                        $this->buoc->chay('don-'.$i, 'don_hang', function () use ($i, $nguoi, $k, $gio, $tong): int {
                            $seri = [];
                            foreach ($gio as $id => $so) {
                                $seri[$id] = array_map(fn (int $n): string => 'MAU-'.$i.'-'.$id.'-'.$n, range(1, $so));
                            }

                            return app(BanTaiQuay::class)->hoanThanh($nguoi, ['gio' => $gio, 'tong_da_xem' => $tong,
                                'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $tong]], 'nguoi_ban_id' => $nguoi->id,
                                'so_dien_thoai' => $k->so_dien_thoai, 'ten_khach' => $k->ten, 'seri' => $seri])->id;
                        });
                        $this->dongCa('ban-'.$i, $nguoi, $ca);
                    });
                }

                continue;
            }
            $daLam = $this->buoc->daLam('don-'.$i) ?? throw new RuntimeException('Thiếu bước đặt đơn '.$i);
            $don = DonHang::query()->findOrFail((int) $daLam->properties->get('id'));
            // Dung cua hang that do nghiep vu chon, khong gan lai don_vi_id.
            $noi = $don->donVi;
            $ma = $noi->code;
            $nguoi = User::query()->findOrFail($nhanSu[$ma][2]);
            ToChucVanHanhMau::voi($nguoi, $noi, function () use ($viec, $i, $don, $nguoi, $nhanSu, $ma, $noi): void {
                $xuLy = app(XuLyDonHang::class);
                if (in_array($viec, ['xac_nhan', 'hoan_thanh', 'that_bai', 'huy'], true)) {
                    $ca = $viec === 'hoan_thanh' ? $this->moCa('giao-'.$i, $nguoi) : null;
                    $this->buoc->chay($viec.'-'.$i, 'don_hang', function () use ($viec, $i, $don, $nguoi, $xuLy): int {
                        $seri = [];
                        foreach ($don->dongNhapSeri() as $d) {
                            $seri[$d->id] = 'MAU-DH-'.$i.'-'.$d->id;
                        }
                        match ($viec) {
                            'xac_nhan' => $xuLy->xacNhan($don, $nguoi, $nguoi->id, $seri),
                            'hoan_thanh' => $xuLy->hoanThanh($don, $nguoi, $seri),
                            'that_bai' => $xuLy->giaoThatBai($don, $nguoi, 'Khách hẹn lại, giao không thành (mẫu)'),
                            'huy' => $xuLy->huy($don, $nguoi, 'Khách đổi ý (mẫu)'),
                        };

                        return $don->id;
                    });
                    if ($ca !== null) {
                        $this->dongCa('giao-'.$i, $nguoi, $ca);
                    }
                } elseif ($viec === 'tra_hang') {
                    $ca = $this->moCa('tra-'.$i, $nguoi);
                    $this->buoc->chay('tra-'.$i, 'don_hang', function () use ($i, $don, $nguoi): int {
                        $dong = $don->chiTiet()->get();
                        if ($i < 30) {
                            $dong = $dong->take(1);
                        }

                        return app(TraHang::class)->tra($nguoi, $don->id, $dong->pluck('so_luong', 'id')->all(), 'Khách trả '.($i < 30 ? 'một phần' : 'toàn bộ').' (mẫu)')->id;
                    });
                    $this->dongCa('tra-'.$i, $nguoi, $ca);
                } else {
                    $baoHanh = app(XuLyBaoHanh::class);
                    // Mot so may duoc tiep nhan tai cua hang khac noi ban.
                    if ($i % 6 === 0) {
                        $ma = ToChucVanHanhMau::CUA_HANG[($i + 1) % 5];
                        $noi = ToChucVanHanhMau::donVi($ma);
                    }
                    $actor = User::query()->findOrFail($nhanSu[$ma][$viec === 'xu_ly' ? 0 : ($viec === 'cho_tra' ? 3 : 2)]);
                    ToChucVanHanhMau::voi($actor, $noi, function () use ($baoHanh, $viec, $i, $don, $actor, $noi, $nhanSu, $ma): void {
                        if ($viec === 'bao_hanh') {
                            $this->buoc->chay('bao-hanh-'.$i, 'phieu_bao_hanh', function () use ($baoHanh, $i, $don, $actor, $noi): int {
                                $k = KhachHang::query()->findOrFail($don->khach_hang_id);
                                $dong = $don->chiTiet()->whereNotNull('bao_hanh_den')->firstOrFail();

                                return $baoHanh->tiepNhan($actor, ['tu_khoa' => $don->ma(), 'chi_tiet_don_hang_id' => $dong->id, 'don_vi_id' => $noi->id,
                                    'ten_nguoi_giao' => $k->ten, 'so_dien_thoai_lien_he' => $k->so_dien_thoai,
                                    'mo_ta_loi' => ['Nguồn chập chờn', 'Âm thanh không ổn định', 'Kết nối thường ngắt', 'Thiết bị nóng khi sử dụng'][$i % 4],
                                    'tinh_trang_tiep_nhan' => 'Đã kiểm tra ngoại quan, có dấu sử dụng nhẹ.', 'phu_kien_kem_theo' => $i % 2 ? 'Cáp và hộp' : 'Không kèm phụ kiện',
                                    'ngay_hen_tra' => now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString(), 'ghi_chu_noi_bo' => 'Phiếu mẫu, không có thiết bị thật.'])->id;
                            });
                        } else {
                            $p = $this->buoc->daLam('bao-hanh-'.$i) ?? throw new RuntimeException('Thiếu phiếu bảo hành');
                            $id = (int) $p->properties->get('id');
                            $this->buoc->chay($viec.'-'.$i, 'phieu_bao_hanh', function () use ($baoHanh, $viec, $actor, $id, $nhanSu, $ma, $don): int {
                                if ($viec === 'xu_ly') {
                                    $baoHanh->phanCong($actor, $id, $nhanSu[$ma][3]);
                                    $baoHanh->batDau($actor, $id);
                                } elseif ($viec === 'cho_tra') {
                                    $baoHanh->choTra($actor, $id, 'Đã kiểm tra, hiệu chỉnh và chạy thử ổn định. Khách có thể nhận máy.');
                                } else {
                                    $baoHanh->traMay($actor, $id, KhachHang::query()->findOrFail($don->khach_hang_id)->ten);
                                }

                                return $id;
                            });
                        }
                    });
                }
            });
        }
    }

    private function moCa(string $ma, User $nguoi): CaLam
    {
        $id = $this->buoc->chay('mo-ca-'.$ma, 'ca_lam', function () use ($nguoi): int {
            $cu = CaLam::query()->where('thu_ngan_id', $nguoi->id)->where('mo_luc', now())->first();

            return $cu->id ?? app(CaLamViec::class)->mo($nguoi, 50000000)->id;
        }, false);

        return CaLam::query()->findOrFail($id);
    }

    private function dongCa(string $ma, User $nguoi, CaLam $ca): void
    {
        $this->buoc->chay('dong-ca-'.$ma, 'ca_lam', function () use ($nguoi, $ca): int {
            $ca->refresh();
            if ($ca->dong_luc === null) {
                $viec = app(CaLamViec::class);
                $viec->dong($nguoi, $ca->id, $viec->duKien($ca), 'Đối chiếu ca dữ liệu mẫu');
            }

            return $ca->id;
        });
    }
}
