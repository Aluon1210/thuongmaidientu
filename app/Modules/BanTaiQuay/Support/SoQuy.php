<?php

namespace App\Modules\BanTaiQuay\Support;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\PhieuThuChi;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * So quy tien mat cua mot cua hang (QUAY-17), chi doc; noi goi kiem quyen va pham vi.
 *
 * Moi thu ngan mot ket (ca_lam). Ton dau = tien trong ket luc bat dau ky; ca sau cua cung nguoi mo voi so
 * khac so ca truoc phai con thi ra mot dong dieu chinh, nen ton cuoi = tien phai co cua ca cuoi moi nguoi.
 * shortcut: hai nguoi ban giao cung mot ket trong ngay bi tinh hai lan; can ghi ban giao ket khi cua hang lam vay.
 */
class SoQuy
{
    public const GIO = 'Asia/Ho_Chi_Minh';

    public function __construct(private CaLamViec $ca) {}

    /** @return array<string, mixed> */
    public function ngay(int $donVi, string $ngay): array
    {
        return $this->khoang($donVi, $ngay, $ngay);
    }

    /**
     * @param  string  $tu  ngay Viet Nam, Y-m-d
     * @return array{ton_dau: int, thu: int, chi: int, ton_cuoi: int, khong_tien_mat: int, dong: list<array{luc: string, noi_dung: string, nguoi: string, thu: int, chi: int}>, ca: list<array{thu_ngan: string, mo_luc: string, dau_ca: int, phai_co: int, dem_duoc: int|null, chenh_lech: string}>}
     */
    public function khoang(int $donVi, string $tu, string $den): array
    {
        $dau = CarbonImmutable::parse($tu, self::GIO)->startOfDay()->utc();
        $cuoi = CarbonImmutable::parse($den, self::GIO)->endOfDay()->utc();

        // Ca co mat trong ky: mo truoc khi ky het, va chua dong hoac dong sau khi ky bat dau.
        $cacCa = CaLam::query()->with('thuNgan')->where('don_vi_id', $donVi)->where('mo_luc', '<=', $cuoi)
            ->where(fn ($q) => $q->whereNull('dong_luc')->orWhere('dong_luc', '>=', $dau))
            ->orderBy('mo_luc')->orderBy('id')->get();
        $bienDong = $this->bienDong($cacCa->modelKeys());

        $tonDau = 0;
        $dong = $tomTatCa = $conLai = [];

        foreach ($cacCa as $ca) {
            $moLuc = $ca->mo_luc->toDateTimeString();
            $ten = $ca->thuNgan->name;
            $truocKy = $trongKy = 0;

            foreach ($bienDong[$ca->id] ?? [] as $mot) {
                // Tien thu ho nhan vao ca sau khi giao: tinh tu luc mo ca.
                $luc = max($mot['luc'], $moLuc);
                if ($luc < $dau->toDateTimeString()) {
                    $truocKy += $mot['tien'];
                } elseif ($luc <= $cuoi->toDateTimeString()) {
                    $trongKy += $mot['tien'];
                    $dong[] = $this->dong($luc, $mot['noi_dung'], $ten, $mot['tien']);
                }
            }

            $dauCa = $ca->tien_dau_ca + $truocKy;
            if (! array_key_exists($ca->thu_ngan_id, $conLai)) {
                $tonDau += $dauCa;
            } elseif ($dauCa !== $conLai[$ca->thu_ngan_id]) {
                $dong[] = $this->dong($moLuc, 'Tiền đầu ca khác số ca trước phải còn', $ten, $dauCa - $conLai[$ca->thu_ngan_id]);
            }
            $conLai[$ca->thu_ngan_id] = $dauCa + $trongKy;

            $phaiCo = $this->ca->duKien($ca);
            $tomTatCa[] = [
                'thu_ngan' => $ten, 'mo_luc' => $moLuc, 'dau_ca' => $ca->tien_dau_ca, 'phai_co' => $phaiCo, 'dem_duoc' => $ca->tien_mat_dem_duoc,
                'chenh_lech' => $ca->dong_luc === null ? 'Đang mở' : CaLam::chenhLech($ca->tien_mat_du_kien, $ca->tien_mat_dem_duoc),
            ];
        }

        usort($dong, fn (array $a, array $b): int => $a['luc'] <=> $b['luc']);
        $thu = array_sum(array_column($dong, 'thu'));
        $chi = array_sum(array_column($dong, 'chi'));

        return [
            'ton_dau' => $tonDau, 'thu' => $thu, 'chi' => $chi, 'ton_cuoi' => $tonDau + $thu - $chi,
            // Chuyen khoan, the, vi (gom QR): khong vao ket, gom ca khoan khach tra truoc tren web.
            'khong_tien_mat' => (int) DB::table('thanh_toan')->join('don_hang', 'don_hang.id', '=', 'thanh_toan.don_hang_id')
                ->where(['don_hang.don_vi_id' => $donVi, 'thanh_toan.trang_thai' => 'da_thanh_toan'])
                ->whereNotIn('thanh_toan.hinh_thuc', GhiThanhToan::TRONG_KET)
                ->whereBetween('thanh_toan.thanh_toan_luc', [$dau, $cuoi])
                ->sum('thanh_toan.so_tien'),
            'dong' => $dong,
            'ca' => $tomTatCa,
        ];
    }

    /** @return array{luc: string, noi_dung: string, nguoi: string, thu: int, chi: int} */
    private function dong(string $luc, string $noiDung, string $nguoi, int $tien): array
    {
        return ['luc' => $luc, 'noi_dung' => $noiDung, 'nguoi' => $nguoi, 'thu' => max(0, $tien), 'chi' => max(0, -$tien)];
    }

    /**
     * Moi lan tien vao (duong) hay ra (am) ket cua cac ca.
     *
     * @param  array<int, mixed>  $ca
     * @return array<int, list<array{luc: string, noi_dung: string, tien: int}>>
     */
    private function bienDong(array $ca): array
    {
        $ra = [];

        $thanhToan = DB::table('thanh_toan')->whereIn('ca_lam_id', $ca)->where('trang_thai', 'da_thanh_toan')
            ->whereIn('hinh_thuc', GhiThanhToan::TRONG_KET)->where('so_tien', '!=', 0)->orderBy('id')
            ->get(['ca_lam_id', 'don_hang_id', 'hinh_thuc', 'so_tien', 'thanh_toan_luc']);
        foreach ($thanhToan as $k) {
            $viec = match (true) {
                $k->so_tien < 0 => 'Trả lại tiền khi đổi trả, hủy đơn',
                $k->hinh_thuc === 'thu_ho' => 'Tiền thu hộ đơn trực tuyến',
                default => 'Bán tại quầy',
            };
            $ra[$k->ca_lam_id][] = ['luc' => (string) $k->thanh_toan_luc, 'noi_dung' => $viec.' · '.TienIch::ma($k->don_hang_id), 'tien' => (int) $k->so_tien];
        }

        foreach (DB::table('phieu_thu_chi')->whereIn('ca_lam_id', $ca)->where('trang_thai', 'da_duyet')->orderBy('id')->get() as $p) {
            $ra[$p->ca_lam_id][] = ['luc' => (string) $p->duyet_luc, 'noi_dung' => PhieuThuChi::LOAI[$p->loai].' · '.$p->ly_do, 'tien' => (int) ($p->loai === 'thu' ? $p->so_tien : -$p->so_tien)];
        }

        return $ra;
    }
}
