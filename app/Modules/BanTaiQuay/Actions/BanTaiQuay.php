<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Actions\GhiKho;
use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\DonTrucTuyen\Actions\KhoCuaDon;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Actions\LapHoaDon;
use App\Modules\KhachHang\Actions\DoiDiem;
use App\Modules\KhachHang\Actions\KhachTheoSo;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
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
        private DoiDiem $doiDiem,
        private DoiChieuTienVe $doiChieu,
        private LapHoaDon $hoaDon,
        private DuyetGiamGia $duyetGiam,
    ) {}

    /**
     * So tien giam tu o nhap: theo tien hoac theo % nguyen (lam tron xuong dong). Bo trong la 0, sai la null.
     * Man hinh va may chu dung chung ham nay.
     */
    public static function tienGiam(int $tienHang, mixed $nhap, string $kieu): ?int
    {
        // Khong bo dau phay, cham cua phan tram: "7,5" ma bo thanh 75%.
        $so = preg_replace($kieu === 'phan_tram' ? '/[\s%]+/u' : '/[\s.,đ]+/u', '', (string) $nhap) ?? '';
        if ($so === '') {
            return 0;
        }
        $so = filter_var($so, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $kieu === 'phan_tram' ? 100 : $tienHang]]);

        return $so === false ? null : ($kieu === 'phan_tram' ? intdiv($tienHang * $so, 100) : $so);
    }

    /** So diem go o quay: bo trong la 0, sai la null. Man hinh va may chu dung chung. */
    public static function soDiem(mixed $nhap): ?int
    {
        $so = preg_replace('/[\s.,]+/u', '', (string) $nhap) ?? '';
        if ($so === '') {
            return 0;
        }
        $so = filter_var($so, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $so === false ? null : $so;
    }

    /** So tien go o quay: bo trong la 0, sai la null. Man hinh va may chu dung chung. */
    public static function soTien(mixed $nhap): ?int
    {
        $so = preg_replace('/[\s.,đ]+/u', '', (string) $nhap) ?? '';
        if ($so === '') {
            return 0;
        }
        $so = filter_var($so, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000_000_000]]);

        return $so === false ? null : $so;
    }

    public static function vuotNguong(int $tienHang, int $tienGiam): bool
    {
        $caiDat = app(BusinessSettings::class);

        return $tienGiam * 100 > $tienHang * $caiDat->discount_approval_percent || $tienGiam > $caiDat->giam_gia_can_duyet;
    }

    /**
     * Goi hai lan voi cung du lieu se ra hai don: noi goi tu chan bam lap.
     *
     * @param  array{gio: array<int, int>, tong_da_xem: int, khoan_tra: list<array{hinh_thuc?: mixed, so_tien?: mixed}>, nguoi_ban_id: mixed, giam_gia?: mixed, kieu_giam?: string, ly_do_giam_gia?: string|null, so_diem?: mixed, so_dien_thoai?: string|null, ten_khach?: string|null, seri?: array<int, array<int, string|null>>, ma_ck?: string|null, nguoi_mua?: array<array-key, mixed>}  $duLieu
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function hoanThanh(User $thuNgan, array $duLieu): DonHang
    {
        $don = DB::transaction(function () use ($thuNgan, $duLieu): DonHang {
            $ca = $this->ca->caHomNay($thuNgan);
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
            $giam = self::tienGiam($doc['tong'], $duLieu['giam_gia'] ?? '', $duLieu['kieu_giam'] ?? 'tien');
            if ($giam === null) {
                $this->tuChoi('giam_gia', 'Giảm giá là số nguyên từ 0, không quá tiền hàng (hoặc 100%).');
            }
            $phaiTra = $doc['tong'] - $giam;
            $lyDo = $giam > 0 ? trim((string) ($duLieu['ly_do_giam_gia'] ?? '')) : '';
            if (mb_strlen($lyDo) > 255 || ($lyDo === '' && self::vuotNguong($doc['tong'], $giam))) {
                $this->tuChoi('ly_do_giam_gia', 'Giảm vượt mức: ghi lý do, tối đa 255 ký tự.');
            }
            $duyet = null;
            if (DuyetGiamGia::canDuyet($thuNgan, $doc['tong'], $giam)) {
                $duyet = $this->duyetGiam->cuaGio($thuNgan->id, $ca->don_vi_id, $gio, $doc['tong'], $giam, khoa: true);
                if ($duyet?->trang_thai !== 'da_duyet') {
                    $this->tuChoi('giam_gia', 'Giảm vượt mức: cần quản lý duyệt đúng giỏ và số giảm này trước khi thu tiền.');
                }
                $lyDo = $duyet->ly_do;
            }
            $soDiem = self::soDiem($duLieu['so_diem'] ?? '');
            if ($soDiem === null) {
                $this->tuChoi('so_diem', 'Số điểm là số nguyên từ 0.');
            }
            $nguoiBan = filter_var($duLieu['nguoi_ban_id'], FILTER_VALIDATE_INT);
            if ($nguoiBan === false || ! XuLyDonHang::nguoiGiao($ca->don_vi_id)->whereKey($nguoiBan)->exists()) {
                $this->tuChoi('nguoi_ban_id', 'Người bán phải là nhân viên đang làm việc tại cửa hàng này.');
            }

            $seri = $this->seri($doc['dong'], $duLieu['seri'] ?? []);
            $khach = $this->khachHang((string) ($duLieu['so_dien_thoai'] ?? ''), (string) ($duLieu['ten_khach'] ?? ''), $seri !== [], SoDienThoai::maNuocCua($thuNgan->activeUnit()));
            if ($soDiem > 0 && $khach === null) {
                $this->tuChoi('so_diem', 'Nhập số điện thoại khách để dùng điểm.');
            }

            $don = new DonHang;
            $don->forceFill([
                'kenh' => 'tai_quay',
                'trang_thai' => 'hoan_thanh',
                'don_vi_id' => $ca->don_vi_id,
                'khach_hang_id' => $khach,
                'nguoi_tao_id' => $thuNgan->id,
                'nguoi_ban_id' => $nguoiBan,
                'tien_hang' => $doc['tong'],
                'tien_giam_gia' => $giam,
                'ly_do_giam_gia' => $lyDo === '' ? null : $lyDo,
                'tong_tien' => $phaiTra,
                'hoan_thanh_luc' => now(),
            ])->save();

            // Sau khoa ton va dong don: DoiDiem khoa khach roi so diem (hop dong KH-03).
            if ($soDiem > 0) {
                $truDiem = $this->doiDiem->tru((int) $khach, $soDiem, $don->id);
                $phaiTra -= $truDiem;
                $don->forceFill(['tien_tru_diem' => $truDiem, 'tong_tien' => $phaiTra])->save();
            }
            // So sau giam va tru diem phai dung so thu ngan dang thay; tu choi thi giao dich quay lui ca don lan diem.
            if ($phaiTra !== $duLieu['tong_da_xem']) {
                $this->tuChoi('gio', 'Giá, giỏ hoặc mức điểm vừa thay đổi. Xem lại tổng tiền rồi bấm thu tiền lại.');
            }
            $tienTe = OrgUnit::tienTeCua($ca->don_vi_id);
            $khoan = $this->khoanThu($duLieu['khoan_tra'], $phaiTra, $tienTe, $ca->donVi->batMoDun('sepay'));

            foreach ($doc['dong'] as $d) {
                // gia_von do truTon ghi lai theo gia von binh quan luc xuat.
                $dong = ['don_hang_id' => $don->id, 'bien_the_id' => $d['bien_the_id'], 'ten_hang' => $d['ten'], 'don_gia' => $d['gia'], 'gia_von' => 0, 'thue_suat' => $d['thue_suat']];
                foreach ($seri[$d['bien_the_id']] ?? [null] as $so) {
                    ChiTietDonHang::query()->insert($dong + ['so_luong' => $so === null ? $d['so_luong'] : 1, 'so_seri' => $so]);
                }
            }

            $this->khoDon->truTon($don, $thuNgan);
            // Chuyen khoan chi tinh khi tien da ve (QUAY-16): moi khoan ve mot dong thanh_toan co ma giao dich.
            $chuyenKhoan = 0;
            foreach ($khoan as [$hinhThuc, $soTien]) {
                if ($hinhThuc === 'chuyen_khoan') {
                    $chuyenKhoan += $soTien;
                } else {
                    $this->thanhToan->taiQuay($don->id, $hinhThuc, $soTien, $ca->id, $thuNgan->id);
                }
            }
            if ($chuyenKhoan > 0) {
                $ma = (string) ($duLieu['ma_ck'] ?? '');
                $ve = $ma === '' ? 0 : $this->doiChieu->ganDon($ma, $chuyenKhoan, $don->id);
                if (is_int($ve)) {
                    $this->tuChoi('khoan_tra', 'Tiền chuyển khoản đã về '.TienIch::tien($ve, $tienTe).', cần đúng '.TienIch::tien($chuyenKhoan, $tienTe).'.');
                }
                foreach ($ve as $v) {
                    $this->thanhToan->taiQuay($don->id, 'chuyen_khoan', $v->so_tien, $ca->id, $thuNgan->id, $v->ma_giao_dich);
                }
            }
            $this->khoDon->ghiBaoHanh($don);
            // Truoc su kien: lop nghe gui hoa don doc thong tin nguoi mua (HD-02).
            $this->hoaDon->ghiNguoiMua($don->id, $duLieu['nguoi_mua'] ?? []);
            DonHoanThanh::dispatch($don->id);
            $duyet?->forceFill(['trang_thai' => 'da_dung', 'don_hang_id' => $don->id])->save();
            YeuCauGiamGia::huyCua($thuNgan->id, $ca->don_vi_id);

            return $don;
        }, 5);

        return $don;
    }

    /**
     * Cac dong thanh toan phai ghi. Khoan tien mat gui len la tien khach dua (duoc du, phan du la tien thoi);
     * cac khoan khac phai khit. Don 0 dong van ghi mot dong 0: danh sach don cua ca va huy don tim ca qua thanh_toan.
     *
     * @param  list<array{hinh_thuc?: mixed, so_tien?: mixed}>  $nhap
     * @return list<array{string, int}>
     */
    private function khoanThu(array $nhap, int $phaiTra, string $tienTe, bool $coSepay): array
    {
        $tienMat = 0;
        $khac = [];
        foreach ($nhap as $k) {
            $hinhThuc = (string) ($k['hinh_thuc'] ?? '');
            $so = self::soTien($k['so_tien'] ?? '');
            if ($hinhThuc === 'tien_mat') {
                if ($so === null) {
                    $this->tuChoi('tien_khach_dua', 'Tiền khách đưa là số nguyên từ 0.');
                }
                $tienMat += $so;
            } elseif ($hinhThuc === 'chuyen_khoan' && ! $coSepay) {
                $this->tuChoi('khoan_tra', 'Cửa hàng ở nước này không nhận chuyển khoản.');
            } elseif (! isset(GhiThanhToan::TAI_QUAY[$hinhThuc]) || ! $so) {
                $this->tuChoi('khoan_tra', 'Mỗi dòng thẻ, ví, chuyển khoản cần số tiền lớn hơn 0; không dùng thì bỏ dòng.');
            } else {
                $khac[] = [$hinhThuc, $so];
            }
        }

        $conLai = $phaiTra - array_sum(array_column($khac, 1));
        if ($conLai < 0) {
            $this->tuChoi('khoan_tra', 'Thẻ, ví, chuyển khoản đang dư '.TienIch::tien(-$conLai, $tienTe).'.');
        }
        if ($tienMat < $conLai) {
            $this->tuChoi('tien_khach_dua', 'Còn thiếu '.TienIch::tien($conLai - $tienMat, $tienTe).'.');
        }
        if ($conLai === 0 && $tienMat > 0) {
            $this->tuChoi('tien_khach_dua', 'Đã đủ tiền, bỏ số tiền mặt.');
        }

        return $conLai > 0 || $khac === [] ? [['tien_mat', $conLai], ...$khac] : $khac;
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

    private function khachHang(string $go, string $ten, bool $batBuoc, string $maNuoc): ?int
    {
        $so = SoDienThoai::chuanHoa($go, $maNuoc);
        if ($so === '') {
            return $batBuoc ? $this->tuChoi('so_dien_thoai', 'Nhập số điện thoại khách.') : null;
        }
        if (! SoDienThoai::hopLe($go, $maNuoc)) {
            $this->tuChoi('so_dien_thoai', SoDienThoai::baoLoi($go, $maNuoc));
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
