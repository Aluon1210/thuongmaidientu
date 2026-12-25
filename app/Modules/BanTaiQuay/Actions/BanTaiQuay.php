<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Actions\GhiKho;
use App\Models\User;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\DonTrucTuyen\Actions\KhoCuaDon;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\KhachHang\Actions\KhachTheoSo;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ban hang tai quay (the QUAY-03): thu tien mat, don hoan thanh ngay.
 */
class BanTaiQuay
{
    public function __construct(
        private CaLamViec $ca,
        private GhiKho $kho,
        private KhoCuaDon $khoDon,
        private KhachTheoSo $khach,
        private GhiThanhToan $thanhToan,
    ) {}

    /**
     * Goi hai lan voi cung du lieu se ra hai don: noi goi tu chan bam lap.
     *
     * @param  array{gio: array<int, int>, tong_da_xem: int, tien_khach_dua: mixed, nguoi_ban_id: mixed, so_dien_thoai?: string|null, ten_khach?: string|null, seri?: array<int, array<int, string|null>>}  $duLieu
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function hoanThanh(User $thuNgan, array $duLieu): DonHang
    {
        return DB::transaction(function () use ($thuNgan, $duLieu): DonHang {
            $ca = $this->ca->caDeBan($thuNgan);
            $gio = $duLieu['gio'];
            if ($gio === []) {
                $this->tuChoi('gio', 'Giỏ đang trống.');
            }

            // Khoa ton truoc khi doc gia va so con: may sau cho, roi thay ton moi.
            $this->kho->khoa($ca->don_vi_id, array_keys($gio));
            $doc = HangTaiQuay::gio($thuNgan, $gio);
            if (! $doc['hop_le']) {
                $this->tuChoi('gio', implode(' ', array_filter(array_column($doc['dong'], 'loi'))));
            }
            if ($doc['tong'] !== $duLieu['tong_da_xem']) {
                $this->tuChoi('gio', 'Giá hoặc giỏ vừa thay đổi. Xem lại tổng tiền rồi bấm thu tiền lại.');
            }

            $dua = filter_var($duLieu['tien_khach_dua'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000_000_000]]);
            if ($dua === false || $dua < $doc['tong']) {
                $this->tuChoi('tien_khach_dua', 'Tiền khách đưa là số nguyên, không ít hơn tổng tiền.');
            }

            $nguoiBan = filter_var($duLieu['nguoi_ban_id'], FILTER_VALIDATE_INT);
            if ($nguoiBan === false || ! XuLyDonHang::nguoiGiao($ca->don_vi_id)->whereKey($nguoiBan)->exists()) {
                $this->tuChoi('nguoi_ban_id', 'Người bán phải là nhân viên đang làm việc tại cửa hàng này.');
            }

            $seri = $this->seri($doc['dong'], $duLieu['seri'] ?? []);
            $khach = $this->khachHang((string) ($duLieu['so_dien_thoai'] ?? ''), (string) ($duLieu['ten_khach'] ?? ''), $seri !== []);

            $don = new DonHang;
            $don->forceFill([
                'kenh' => 'tai_quay',
                'trang_thai' => 'hoan_thanh',
                'don_vi_id' => $ca->don_vi_id,
                'khach_hang_id' => $khach,
                'nguoi_tao_id' => $thuNgan->id,
                'nguoi_ban_id' => $nguoiBan,
                'tien_hang' => $doc['tong'],
                'tong_tien' => $doc['tong'],
                'hoan_thanh_luc' => now(),
            ])->save();

            foreach ($doc['dong'] as $d) {
                // gia_von do truTon ghi lai theo gia von binh quan luc xuat.
                $dong = ['don_hang_id' => $don->id, 'bien_the_id' => $d['bien_the_id'], 'ten_hang' => $d['ten'], 'don_gia' => $d['gia'], 'gia_von' => 0, 'thue_suat' => $d['thue_suat']];
                foreach ($seri[$d['bien_the_id']] ?? [null] as $so) {
                    ChiTietDonHang::query()->insert($dong + ['so_luong' => $so === null ? $d['so_luong'] : 1, 'so_seri' => $so]);
                }
            }

            $this->khoDon->truTon($don, $thuNgan);
            $this->thanhToan->tienMat($don->id, $doc['tong'], $ca->id, $thuNgan->id);
            $this->khoDon->ghiBaoHanh($don);
            DonHoanThanh::dispatch($don->id);

            return $don;
        }, 5);
    }

    /**
     * Moi may bao hanh mot so se-ri.
     *
     * @param  list<array{bien_the_id: int, ten: string, so_luong: int, bao_hanh: int}>  $dong
     * @param  array<int, array<int, string|null>>  $nhap
     * @return array<int, list<string>> [bien_the_id => so se-ri], chi gom hang bao hanh
     */
    private function seri(array $dong, array $nhap): array
    {
        $seri = [];
        foreach ($dong as $d) {
            if ($d['bao_hanh'] === 0) {
                continue;
            }
            for ($i = 0; $i < $d['so_luong']; $i++) {
                $so = trim((string) ($nhap[$d['bien_the_id']][$i] ?? ''));
                if ($so === '' || mb_strlen($so) > 100) {
                    $this->tuChoi("seri.{$d['bien_the_id']}.{$i}", "Nhập số sê-ri của {$d['ten']}, tối đa 100 ký tự.");
                }
                $seri[$d['bien_the_id']][] = $so;
            }
        }

        return $seri;
    }

    private function khachHang(string $so, string $ten, bool $batBuoc): ?int
    {
        $so = SoDienThoai::chuanHoa($so);
        if ($so === '' && ! $batBuoc) {
            return null;
        }
        if (! preg_match(SoDienThoai::DANG, $so)) {
            $this->tuChoi('so_dien_thoai', 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.');
        }

        $co = DB::table('khach_hang')->where('so_dien_thoai', $so)->value('id');
        if ($co !== null) {
            return (int) $co;
        }

        $ten = trim($ten);
        if ($ten === '' || mb_strlen($ten) > 255) {
            $this->tuChoi('ten_khach', 'Khách mới: nhập tên khách, tối đa 255 ký tự.');
        }

        return $this->khach->timHoacTao($so, $ten);
    }

    private function tuChoi(string $o, string $thongBao): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
