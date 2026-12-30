<?php

namespace App\Modules\ThanhToan\Actions;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Events\TienDaVe;
use App\Modules\ThanhToan\Models\TienVe;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Noi duy nhat ghi bang tien_ve (the QUAY-16): ghi nhan, doi chieu va danh dau da xu ly.
 * Khong kiem quyen: noi goi lam. Khong tu hoan thanh don; phat TienDaVe de don web tu chot.
 */
class DoiChieuTienVe
{
    public const QUYEN = 'XuLy:TienVe';

    /**
     * Ghi mot khoan tien ve. Goi lap cung ma giao dich: bao tu dong tra lai khoan cu, bam tay bi tu choi.
     *
     * @param  User|null  $nguoi  nguoi bam tay; null la bao tu dong tu ngan hang
     *
     * @throws ValidationException
     */
    public function nhan(int $soTien, string $noiDung, string $maGiaoDich, ?User $nguoi = null): TienVe
    {
        $maGiaoDich = Str::upper((string) preg_replace('/\s+/u', '', $maGiaoDich));
        if (! preg_match('#\A[A-Z0-9._/\-]{4,100}\z#', $maGiaoDich)) {
            throw ValidationException::withMessages(['ma_giao_dich' => 'Mã giao dịch gồm 4 đến 100 chữ số hoặc chữ không dấu.']);
        }
        if ($soTien < 1 || $soTien > 1_000_000_000_000) {
            throw ValidationException::withMessages(['so_tien' => 'Số tiền phải lớn hơn 0.']);
        }

        // Ma da ghi o thanh_toan (ke ca hoan tien) thi luc tao don se vuong chi muc khong trung: chan tu day.
        if ($nguoi !== null && ($cau = $this->daDung($maGiaoDich)) !== null) {
            throw ValidationException::withMessages(['ma_giao_dich' => $cau]);
        }

        try {
            $khoan = TienVe::query()->create([
                'so_tien' => $soTien,
                'noi_dung' => Str::limit($noiDung, 500, ''),
                'ma_giao_dich' => $maGiaoDich,
                'nhan_luc' => now(),
                'nguon' => $nguoi === null ? 'ngan_hang' : 'bam_tay',
                'ma_tham_chieu' => self::maThamChieu($noiDung),
                'nguoi_nhap_id' => $nguoi?->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            if ($nguoi !== null) {
                // Hai nguoi ghi cung luc: khong doc lai o day (MariaDB bao loi 1020 trong giao dich dang mo).
                throw ValidationException::withMessages(['ma_giao_dich' => 'Mã giao dịch này đã dùng, vừa được ghi xong. Bấm lại để xem đơn nào.']);
            }
            $cu = TienVe::query()->where('ma_giao_dich', $maGiaoDich)->sole();
            if ($cu->so_tien !== $soTien) {
                Log::warning('Bao tien ve lap lai nhung khac so tien', ['tien_ve' => $cu->id, 'so_tien_moi' => $soTien]);
            } elseif ($cu->nguon === 'bam_tay') {
                // Ngan hang bao dung ma va so tien da go tay: khong can ke toan doi chieu nua.
                TienVe::query()->whereKey($cu->id)->where(fn (Builder $q) => $q->whereNull('doi_chieu')->orWhere('doi_chieu', '!=', 'khop'))
                    ->update(['doi_chieu' => 'khop', 'doi_chieu_luc' => now(), 'nguoi_doi_chieu_id' => null]);
            }

            return $cu;
        }

        if ($khoan->ma_tham_chieu !== null) {
            TienDaVe::dispatch($khoan->id);
        }

        return $khoan;
    }

    private function daDung(string $maGiaoDich): ?string
    {
        $khoan = TienVe::query()->where('ma_giao_dich', $maGiaoDich)->first();
        $don = $khoan->don_hang_id ?? DB::table('thanh_toan')->where('ma_giao_dich', $maGiaoDich)->value('don_hang_id');

        return match (true) {
            $don !== null => 'Mã giao dịch này đã dùng cho đơn '.TienIch::ma((int) $don).'.',
            $khoan !== null => 'Mã giao dịch này đã dùng cho khoản '.TienIch::tien($khoan->so_tien).' ghi lúc '
                .$khoan->nhan_luc->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y').', chưa gắn đơn.',
            default => null,
        };
    }

    /**
     * Ket qua ke toan so khoan go tay voi sao ke. Chi danh dau: khong doi so tien, don hay tien ket.
     * Chua doi chieu -> khop hoac khong thay; khong thay -> khop (tien ve muon); khop la cuoi.
     *
     * @throws ValidationException
     */
    public function doiChieuSaoKe(int $khoan, User $nguoi, bool $khop, string $ghiChu): bool
    {
        $ghiChu = trim($ghiChu);
        if ((! $khop && $ghiChu === '') || mb_strlen($ghiChu) > 255) {
            throw ValidationException::withMessages(['ghi_chu' => $khop ? 'Ghi chú tối đa 255 ký tự.' : 'Ghi rõ vì sao không thấy tiền, tối đa 255 ký tự.']);
        }
        $ketQua = $khop ? 'khop' : 'khong_thay';

        return DB::transaction(function () use ($khoan, $nguoi, $khop, $ghiChu, $ketQua): bool {
            // Dieu kien nam trong cau cap nhat: hai nguoi cung bam thi chi mot lan co tac dung.
            $doi = TienVe::query()->whereKey($khoan)->where('nguon', 'bam_tay')->whereNotNull('don_hang_id')
                ->where(fn (Builder $q) => $q->whereNull('doi_chieu')->when($khop, fn (Builder $q) => $q->orWhere('doi_chieu', 'khong_thay')))
                ->update(['doi_chieu' => $ketQua, 'doi_chieu_luc' => now(), 'nguoi_doi_chieu_id' => $nguoi->id, 'ghi_chu_doi_chieu' => $ghiChu === '' ? null : $ghiChu]) === 1;
            if ($doi) {
                activity()->performedOn(TienVe::query()->findOrFail($khoan))->causedBy($nguoi)->event('doi_chieu')
                    ->withProperties(['ket_qua' => $ketQua, 'ghi_chu' => $ghiChu])
                    ->log($khop ? 'Đã khớp sao kê' : 'Không thấy tiền trong sao kê');
            }

            return $doi;
        });
    }

    /** Ma tam cua gio (TQ...) hoac ma don (DH...) trong noi dung; ngan hang co the them chu truoc sau. */
    public static function maThamChieu(string $noiDung): ?string
    {
        return preg_match('/TQ[A-Z0-9]{8}|DH\d{6,18}/', Str::upper($noiDung), $khop) ? $khop[0] : null;
    }

    /** Tong tien da ve cho ma nay, chua gan don va chua xu ly. */
    public function daVe(string $maThamChieu): int
    {
        return (int) $this->cho($maThamChieu)->sum('so_tien');
    }

    /**
     * Gan cac khoan cua ma vao don va ghi thanh_toan. Phai nam trong giao dich tao don.
     *
     * @param  CarbonInterface|null  $den  chi lay khoan nhan khong sau luc nay
     * @return list<TienVe>|int cac khoan da gan; neu tong khong khop thi tra ve tong dang co va khong gan
     */
    public function ganDon(string $maThamChieu, int $phaiVe, int $don, ?CarbonInterface $den = null): array|int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('DoiChieuTienVe::ganDon phai nam trong giao dich.');
        }

        // Don o nuoc chua bat SePay khong nhan tien ve: coi nhu chua co dong nao.
        if (DonHang::query()->find($don)?->donVi->batMoDun('sepay') === false) {
            return 0;
        }

        $khoan = $this->cho($maThamChieu)->when($den, fn (Builder $q) => $q->where('nhan_luc', '<=', $den))->lockForUpdate()->orderBy('id')->get();
        $tong = (int) $khoan->sum('so_tien');
        if ($tong !== $phaiVe) {
            return $tong;
        }
        TienVe::query()->whereKey($khoan->modelKeys())->update(['don_hang_id' => $don]);

        return array_values($khoan->all());
    }

    public function daXuLy(int $khoan, User $nguoi, string $ghiChu): bool
    {
        $ghiChu = trim($ghiChu);
        if ($ghiChu === '' || mb_strlen($ghiChu) > 255) {
            throw ValidationException::withMessages(['ghi_chu' => 'Ghi rõ đã xử lý thế nào, tối đa 255 ký tự.']);
        }

        // Dieu kien nam trong cau cap nhat: khoan vua gan vao don hoac vua xu ly thi khong doi.
        return TienVe::query()->whereKey($khoan)->whereNull('don_hang_id')->whereNull('xu_ly_luc')
            ->update(['xu_ly_luc' => now(), 'nguoi_xu_ly_id' => $nguoi->id, 'ghi_chu_xu_ly' => $ghiChu]) === 1;
    }

    /** Quay dang cho ma nay bao nhieu tien; chi de giai thich o danh sach chua khop. */
    public function nhoDangCho(string $maThamChieu, int $soTien): void
    {
        Cache::put('ck-cho:'.$maThamChieu, $soTien, now()->addDay());
    }

    public function boDangCho(string $maThamChieu): void
    {
        Cache::forget('ck-cho:'.$maThamChieu);
    }

    public function lyDo(TienVe $khoan): string
    {
        if ($khoan->ma_tham_chieu === null) {
            return 'Nội dung không có mã';
        }
        if (str_starts_with($khoan->ma_tham_chieu, 'DH')) {
            $don = DB::table('don_hang')->where(['id' => (int) substr($khoan->ma_tham_chieu, 2), 'kenh' => 'truc_tuyen'])->first(['trang_thai', 'tong_tien']);
            if ($don !== null) {
                return match ($don->trang_thai) {
                    'cho_tra_tien' => 'Lệch số tiền, đơn trên web cần '.number_format((int) $don->tong_tien, 0, ',', '.').'đ',
                    'het_han' => 'Tiền về sau khi đơn hết hạn, cần trả lại khách',
                    default => 'Đơn đã xử lý, khoản này chuyển thừa',
                };
            }
        }
        $cho = Cache::get('ck-cho:'.$khoan->ma_tham_chieu);
        if ($cho === null) {
            return 'Không khớp đơn hay giỏ nào';
        }

        return $this->daVe($khoan->ma_tham_chieu) === $cho ? 'Đang chờ quầy thu tiền' : 'Lệch số tiền, quầy đang chờ '.number_format($cho, 0, ',', '.').'đ';
    }

    /** @return Builder<TienVe> */
    private function cho(string $maThamChieu)
    {
        return TienVe::query()->where('ma_tham_chieu', $maThamChieu)->whereNull('don_hang_id')->whereNull('xu_ly_luc');
    }
}
