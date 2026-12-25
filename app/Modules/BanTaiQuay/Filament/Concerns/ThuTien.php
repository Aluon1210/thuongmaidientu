<?php

namespace App\Modules\BanTaiQuay\Filament\Concerns;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\KhachHang\Actions\DoiDiem;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\SoDienThoai;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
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

    public string $giamGia = '';

    /** 'tien' hoac 'phan_tram' */
    public string $kieuGiam = 'tien';

    public string $lyDoGiam = '';

    public string $soDiem = '';

    public ?int $nguoiBan = null;

    /** @var array<int, array<int, string>> [bien_the_id => so se-ri tung may] */
    public array $seri = [];

    /** @var array{ma: string, tong: int, dua: int}|null don vua ban, hien den khi them mon moi */
    #[Locked]
    public ?array $donVuaBan = null;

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
            $dua = preg_replace('/[\s.,đ]+/u', '', $this->tienKhachDua) ?? '';

            // Giam 100% thi khong phai go so 0.
            if ($dua === '' && $tongDaXem === 0) {
                $dua = '0';
            }

            $don = app(BanTaiQuay::class)->hoanThanh(self::nguoi(), [
                'gio' => $gio,
                'tong_da_xem' => $tongDaXem,
                'tien_khach_dua' => $dua,
                'nguoi_ban_id' => $this->nguoiBan,
                'giam_gia' => $this->giamGia,
                'kieu_giam' => $this->kieuGiam,
                'ly_do_giam_gia' => $this->lyDoGiam,
                'so_diem' => $this->soDiem,
                'so_dien_thoai' => $this->soDienThoai,
                'ten_khach' => $this->tenKhach,
                'seri' => $this->seri,
            ]);

            $this->luuGio([]);
            $this->donVuaBan = ['ma' => $don->ma(), 'tong' => (int) $don->tong_tien, 'dua' => (int) $dua];
            $this->ketQua = null;
            $this->reset('soDienThoai', 'tenKhach', 'tienKhachDua', 'nguoiBan', 'seri', 'giamGia', 'kieuGiam', 'lyDoGiam', 'soDiem');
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

    /** Diem da go la cua khach truoc: doi so thi bo, khong tru nham. */
    public function updatedSoDienThoai(): void
    {
        $this->reset('soDiem');
    }

    /**
     * Diem cua khach quen theo so dien thoai; khach moi, khach le hoac dang tat doi diem thi diemCo la null.
     * Chi doc so diem, khong mo ho so khach.
     *
     * @return array{diemCo: int|null, diemToiDa: int, truDiem: int, loiDiem: string|null}
     */
    private function diemHien(int $phaiTra): array
    {
        $so = SoDienThoai::chuanHoa($this->soDienThoai);
        $khach = $phaiTra > 0 && preg_match(SoDienThoai::DANG, $so) ? KhachHang::query()->where('so_dien_thoai', $so)->first() : null;
        $giaTri = app(BusinessSettings::class)->loyalty_point_value;
        if ($khach === null || $giaTri <= 0) {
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
     * @return array{tienGiam: int, phaiTra: int, canLyDo: bool, diemCo: int|null, diemToiDa: int, truDiem: int, loiDiem: string|null}
     */
    protected function giamGiaHien(int $tienHang): array
    {
        if ($tienHang === 0) {
            $this->reset('giamGia', 'kieuGiam', 'lyDoGiam', 'soDiem');
        }

        $giam = BanTaiQuay::tienGiam($tienHang, $this->giamGia, $this->kieuGiam) ?? 0;

        $diem = $this->diemHien($tienHang - $giam);

        return ['tienGiam' => $giam, 'phaiTra' => $tienHang - $giam - $diem['truDiem'], 'canLyDo' => BanTaiQuay::vuotNguong($tienHang, $giam)] + $diem;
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
