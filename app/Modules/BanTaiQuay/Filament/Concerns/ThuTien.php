<?php

namespace App\Modules\BanTaiQuay\Filament\Concerns;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\DuyetGiamGia;
use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
use App\Modules\BanTaiQuay\Support\GioQuay;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\KhachHang\Actions\DoiDiem;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use App\Modules\ThanhToan\Support\MaQrChuyenKhoan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Hop "Thu tien" cua man hinh ban (QUAY-03). Giao dien: filament/partials/thu-tien.
 */
trait ThuTien
{
    public string $soDienThoai = '';

    public string $tenKhach = '';

    public string $tienKhachDua = '';

    /** @var array<int, array{hinh_thuc: string, so_tien: string}> cac khoan khong phai tien mat */
    public array $khoanKhac = [];

    /** Bam tay "Da nhan tien" (QUAY-16): ma giao dich va so tien thay trong ung dung ngan hang. */
    public string $maGiaoDich = '';

    public string $soTienVe = '';

    public string $giamGia = '';

    /** 'tien' hoac 'phan_tram' */
    public string $kieuGiam = 'tien';

    public string $lyDoGiam = '';

    public string $soDiem = '';

    public ?int $nguoiBan = null;

    /** @var array<string, mixed> thong tin nguoi mua tren hoa don dien tu (HD-02), bo trong duoc */
    public array $nguoiMua = [];

    /** @var array<int, array<int, string>> [bien_the_id => so se-ri tung may] */
    public array $seri = [];

    /** @var array{ma: string, tong: int, dua: int, khac: int}|null don vua ban, hien den khi them mon moi */
    #[Locked]
    public ?array $donVuaBan = null;

    /** Tai lai trang khi dang cho duyet: dien lai o giam gia tu yeu cau con mo cua gio nay. */
    public function mountThuTien(): void
    {
        rescue(function (): void {
            $gio = $this->gio();
            $y = YeuCauGiamGia::query()->where(['nguoi_gui_id' => self::nguoi()->id, 'don_vi_id' => app(CaLamViec::class)->cuaHangDangLam(self::nguoi())->id])
                ->whereIn('trang_thai', YeuCauGiamGia::CON_MO)->latest('id')->first();
            if ($y !== null && $y->gio == $gio) {
                [$this->giamGia, $this->kieuGiam, $this->lyDoGiam] = [(string) $y->tien_giam, 'tien', $y->ly_do];
            }
        }, report: false);
    }

    public function guiDuyet(): void
    {
        $this->resetErrorBag();
        try {
            app(DuyetGiamGia::class)->gui(self::nguoi(), $this->gio(), $this->giamGia, $this->kieuGiam, $this->lyDoGiam);
            $this->ketQua = null;
        } catch (ValidationException $loi) {
            foreach ($loi->errors() as $o => $cau) {
                $this->addError($o, $cau[0]);
            }
            $this->ketQua = ['ok' => false, 'cau' => 'Chưa gửi · '.$loi->getMessage()];
        } catch (AuthorizationException $loi) {
            $this->ketQua = ['ok' => false, 'cau' => 'Chưa gửi · '.$loi->getMessage()];
        }
    }

    public function thuTien(int $tongDaXem): void
    {
        $this->resetErrorBag();
        // Hai the cung gio bam cung luc: the sau cho, roi thay gio trong.
        $khoa = Cache::lock('thu-tien:'.$this->khoaGio(), 30);
        if (! $khoa->get()) {
            return;
        }

        try {
            $gio = $this->gio();
            if ($gio === []) {
                return;
            }
            $don = app(BanTaiQuay::class)->hoanThanh(self::nguoi(), [
                'gio' => $gio,
                'tong_da_xem' => $tongDaXem,
                'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $this->tienKhachDua], ...array_values($this->khoanKhac)],
                'nguoi_ban_id' => $this->nguoiBan,
                'giam_gia' => $this->giamGia,
                'kieu_giam' => $this->kieuGiam,
                'ly_do_giam_gia' => $this->lyDoGiam,
                'so_diem' => $this->soDiem,
                'so_dien_thoai' => $this->soDienThoai,
                'ten_khach' => $this->tenKhach,
                'seri' => $this->seri,
                'ma_ck' => $this->noiDungCk(),
                'nguoi_mua' => $this->nguoiMua,
            ]);

            // Lan nguoc tu sao ke ngan hang ra don. Don da ban xong: ghi loi thi bao cho lap trinh, khong bao loi cho thu ngan.
            if (in_array('chuyen_khoan', array_column($this->khoanKhac, 'hinh_thuc'), true)) {
                rescue(fn () => activity()->performedOn($don)->causedBy(self::nguoi())->event('chuyen_khoan')
                    ->withProperties(['noi_dung' => $this->noiDungCk()])->log('Nội dung chuyển khoản'));
            }
            // Chi tru phan da ban, giu mon dien thoai quet ho them vao trong luc thu tien.
            GioQuay::bot($this->khoaGio(), $gio);
            $this->donVuaBan = [
                'ma' => $don->ma(),
                'tong' => (int) $don->tong_tien,
                'dua' => (int) BanTaiQuay::soTien($this->tienKhachDua),
                'khac' => (int) array_sum(array_map(fn (array $k): int => (int) BanTaiQuay::soTien($k['so_tien']), $this->khoanKhac)),
            ];
            $this->ketQua = null;
            $this->reset('soDienThoai', 'tenKhach', 'tienKhachDua', 'khoanKhac', 'nguoiBan', 'seri', 'giamGia', 'kieuGiam', 'lyDoGiam', 'soDiem', 'maGiaoDich', 'soTienVe', 'nguoiMua');
        } catch (ValidationException $loi) {
            foreach ($loi->errors() as $o => $cau) {
                $this->addError($o, $cau[0]);
            }
            $this->ketQua = ['ok' => false, 'cau' => 'Chưa thu tiền · '.$loi->getMessage()];
        } catch (AuthorizationException $loi) {
            $this->ketQua = ['ok' => false, 'cau' => 'Chưa thu tiền · '.$loi->getMessage()];
        } finally {
            $khoa->release();
        }
    }

    /** Thu ngan da thay tien trong tai khoan cong ty (QUAY-16). Don van chi hoan thanh khi bam "Thu tien". */
    public function daNhanTien(): void
    {
        $this->resetErrorBag();
        try {
            if ($this->gio() === []) {
                return;
            }
            $soTien = BanTaiQuay::soTien($this->soTienVe);
            DB::transaction(function () use ($soTien): void {
                app(CaLamViec::class)->caHomNay(self::nguoi());
                if (! $this->cuaHang()->batMoDun('sepay')) {
                    throw new AuthorizationException('Cửa hàng ở nước này không nhận chuyển khoản.');
                }
                app(DoiChieuTienVe::class)->nhan((int) $soTien, $this->noiDungCk(), $this->maGiaoDich, self::nguoi());
            });
            $this->reset('maGiaoDich', 'soTienVe');
            $this->ketQua = null;
        } catch (ValidationException $loi) {
            foreach ($loi->errors() as $o => $cau) {
                $this->addError($o, $cau[0]);
            }
        } catch (AuthorizationException $loi) {
            $this->ketQua = ['ok' => false, 'cau' => $loi->getMessage()];
        }
    }

    public function themKhoan(): void
    {
        // Moi cach mot dong la du; chan bam them mai.
        if (count($this->khoanKhac) < count(GhiThanhToan::TAI_QUAY) - 1) {
            $this->khoanKhac[] = ['hinh_thuc' => $this->cuaHang()->batMoDun('sepay') ? 'chuyen_khoan' : 'the_ngan_hang', 'so_tien' => ''];
        }
    }

    public function boKhoan(int $i): void
    {
        unset($this->khoanKhac[$i]);
    }

    /** Diem da go la cua khach truoc: doi so thi bo, khong tru nham. */
    public function updatedSoDienThoai(): void
    {
        $this->reset('soDiem');
    }

    private function cuaHang(): OrgUnit
    {
        return app(CaLamViec::class)->cuaHangDangLam(self::nguoi());
    }

    /** Khach da co ho so theo so dang go; chi de xem diem va hang, khong mo ho so. */
    private function khachQuen(): ?KhachHang
    {
        return SoDienThoai::hopLe($this->soDienThoai)
            ? KhachHang::query()->where('so_dien_thoai', SoDienThoai::chuanHoa($this->soDienThoai))->first()
            : null;
    }

    /**
     * Diem cua khach quen; khach moi, khach le hoac dang tat doi diem thi diemCo la null.
     *
     * @return array{diemCo: int|null, diemToiDa: int, truDiem: int, loiDiem: string|null}
     */
    private function diemHien(?KhachHang $khach, int $phaiTra): array
    {
        $giaTri = app(BusinessSettings::class)->loyalty_point_value;
        if ($khach === null || $phaiTra <= 0 || $giaTri <= 0 || ! $this->cuaHang()->batMoDun('diem_thanh_vien')) {
            return ['diemCo' => null, 'diemToiDa' => 0, 'truDiem' => 0, 'loiDiem' => null];
        }

        $co = $khach->diem();
        $toiDa = app(DoiDiem::class)->toiDa($phaiTra, $co);
        $muon = BanTaiQuay::soDiem($this->soDiem);
        $loi = match (true) {
            $muon === null => 'Số điểm là số nguyên từ 0.',
            $muon > $toiDa => 'Đơn này chỉ dùng được tối đa '.number_format($toiDa, 0, ',', '.').' điểm.',
            default => null,
        };

        return ['diemCo' => $co, 'diemToiDa' => $toiDa, 'truDiem' => $loi === null ? (int) $muon * $giaTri : 0, 'loiDiem' => $loi];
    }

    /**
     * Tong sau giam de hien tren man hinh; gio trong thi bo giam gia cua khach truoc.
     *
     * @return array{tienGiam: int, phaiTra: int, canLyDo: bool, canDuyet: bool, yeuCau: YeuCauGiamGia|null, hangKhach: string|null, diemCo: int|null, diemToiDa: int, truDiem: int, loiDiem: string|null, taiKhoanNhan: array{ngan_hang: string, so: string, chu: string}|null, noiDungCk: string, maQr: array<int, array{anh: string, so_tien: int}>, canCk: int, daVe: int, coSepay: bool, coHoaDon: bool}
     */
    protected function giamGiaHien(int $tienHang): array
    {
        if ($tienHang === 0) {
            $this->reset('giamGia', 'kieuGiam', 'lyDoGiam', 'soDiem', 'khoanKhac', 'maGiaoDich', 'soTienVe', 'nguoiMua');
            if (($ma = Cache::pull($this->khoaGio().'.ck')) !== null) {
                app(DoiChieuTienVe::class)->boDangCho($ma);
            }
        }

        $giam = BanTaiQuay::tienGiam($tienHang, $this->giamGia, $this->kieuGiam) ?? 0;

        $khach = $this->khachQuen();
        $diem = $this->diemHien($khach, $tienHang - $giam);

        $phaiTra = $tienHang - $giam - $diem['truDiem'];

        $canDuyet = $giam > 0 && DuyetGiamGia::canDuyet(self::nguoi(), $tienHang, $giam);
        $yeuCau = $canDuyet
            ? app(DuyetGiamGia::class)->cuaGio(self::nguoi()->id, app(CaLamViec::class)->cuaHangDangLam(self::nguoi())->id, $this->gio(), $tienHang, $giam)
            : null;

        return ['tienGiam' => $giam, 'phaiTra' => $phaiTra, 'canLyDo' => BanTaiQuay::vuotNguong($tienHang, $giam), 'canDuyet' => $canDuyet, 'yeuCau' => $yeuCau, 'hangKhach' => $this->cuaHang()->batMoDun('diem_thanh_vien') ? $khach?->dongHang() : null,
            'coSepay' => $this->cuaHang()->batMoDun('sepay'), 'coHoaDon' => $this->cuaHang()->batMoDun('hoa_don_dien_tu')] + $diem + $this->maQrHien($phaiTra);
    }

    /**
     * Ma QR cho tung khoan chuyen khoan (QUAY-15) va tien da ve (QUAY-16). Tai khoan, noi dung do may chu quyet.
     *
     * @return array{taiKhoanNhan: array{ngan_hang: string, so: string, chu: string}|null, noiDungCk: string, maQr: array<int, array{anh: string, so_tien: int}>, canCk: int, daVe: int}
     */
    private function maQrHien(int $phaiTra): array
    {
        $kq = ['taiKhoanNhan' => null, 'noiDungCk' => '', 'maQr' => [], 'canCk' => 0, 'daVe' => 0];
        $chuyenKhoan = array_filter($this->khoanKhac, fn (array $k): bool => $k['hinh_thuc'] === 'chuyen_khoan');
        if ($chuyenKhoan === [] || ! $this->cuaHang()->batMoDun('sepay')) {
            return $kq;
        }

        $doiChieu = app(DoiChieuTienVe::class);
        $so = array_map(fn (array $k): int => (int) BanTaiQuay::soTien($k['so_tien']), $this->khoanKhac);
        $kq['noiDungCk'] = $this->noiDungCk();
        $kq['canCk'] = (int) array_sum(array_intersect_key($so, $chuyenKhoan));
        $kq['daVe'] = $doiChieu->daVe($kq['noiDungCk']);
        $doiChieu->nhoDangCho($kq['noiDungCk'], $kq['canCk']);

        if (($kq['taiKhoanNhan'] = MaQrChuyenKhoan::taiKhoan()) !== null && array_sum($so) <= $phaiTra) {
            // Khach tra lam hai lan: ma sau chi con phan thieu.
            $bu = $kq['daVe'];
            foreach (array_intersect_key($so, $chuyenKhoan) as $i => $soTien) {
                $tru = min($soTien, $bu);
                $bu -= $tru;
                if ($soTien > $tru) {
                    $kq['maQr'][$i] = ['anh' => MaQrChuyenKhoan::anh(MaQrChuyenKhoan::noiDung($soTien - $tru, $kq['noiDungCk'])), 'so_tien' => $soTien - $tru];
                }
            }
        }

        return $kq;
    }

    /** Khach quet truoc khi co don, nen noi dung la ma tam cua gio; giu trong bo dem de tai lai trang van la ma do. */
    private function noiDungCk(): string
    {
        return Cache::remember($this->khoaGio().'.ck', now()->addDay(), fn (): string => 'TQ'.Str::upper(Str::random(8)));
    }

    /**
     * Nhan vien chon duoc lam nguoi ban; mac dinh la nguoi dang thu tien (QD-08).
     *
     * @return array<int, string>
     */
    protected function nguoiBanDuoc(int $cuaHang): array
    {
        $ds = XuLyDonHang::nguoiGiao($cuaHang)->pluck('name', 'id')->all();

        if (! isset($ds[$this->nguoiBan])) {
            $toi = self::nguoi()->id;
            $this->nguoiBan = isset($ds[$toi]) ? $toi : null;
        }

        return $ds;
    }
}
