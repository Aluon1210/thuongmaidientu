<?php

namespace App\Modules\BanTaiQuay\Actions;

use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\BanTaiQuay\Support\ChuongQuay;
use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use App\Modules\DonTrucTuyen\Actions\KhoCuaDon;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Doi, tra hang tai quay (the QUAY-10): don tra la don am tro ve don goc. Nhan ca don web da giao xong,
 * tra tai cua hang da giao; don tra luon la kenh tai_quay vi giao dich o quay.
 */
class TraHang
{
    /** QD-12: ngay mua cong 7 ngay, tinh theo ngay Viet Nam. */
    public const SO_NGAY = 7;

    private const GIO = 'Asia/Ho_Chi_Minh';

    public function __construct(
        private CaLamViec $ca,
        private KhoCuaDon $khoDon,
        private GhiThanhToan $thanhToan,
    ) {}

    /**
     * Xem truoc, khong ghi gi: cac dong con tra duoc va so tien se hoan cho so luong da chon.
     *
     * @param  array<int|string, mixed>  $dong  [dong_goc_id => so luong]
     * @param  string  $hoanBang  chi dung cho don web da chuyen khoan truoc: chuyen_khoan hoac tien_mat
     * @return array{don: DonHang, dong: list<array{id: int, ten: string, so_seri: string|null, don_gia: int, con: int}>, hoan: int, khoan: list<array{string, int}>, chon_cach: bool}
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function xem(User $thuNgan, int $donGoc, array $dong = [], string $hoanBang = 'chuyen_khoan'): array
    {
        return DB::transaction(function () use ($thuNgan, $donGoc, $dong, $hoanBang): array {
            $ca = $this->ca->caHomNay($thuNgan, 'trả hàng');
            $goc = $this->donGoc($ca, $donGoc);
            $lap = $this->lap($goc, $dong, $hoanBang);

            return ['don' => $goc, 'dong' => $lap['con'], 'hoan' => $lap['hoan'], 'khoan' => $lap['khoan'],
                'chon_cach' => $goc->kenh === 'truc_tuyen' && $goc->daTraTruoc() > 0];
        });
    }

    /**
     * @param  array<int|string, mixed>  $dong  [dong_goc_id => so luong tra]
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tra(User $thuNgan, int $donGoc, array $dong, string $lyDo, string $hoanBang = 'chuyen_khoan'): DonHang
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 255) {
            $this->tuChoi('ly_do', 'Ghi lý do trả, tối đa 255 ký tự.');
        }

        $don = DB::transaction(function () use ($thuNgan, $donGoc, $dong, $lyDo, $hoanBang): DonHang {
            // Cung chieu khoa voi ban va huy: ca, don, roi ton (GhiKho khoa khi ghi).
            $ca = $this->ca->caHomNay($thuNgan, 'trả hàng');
            $goc = $this->donGoc($ca, $donGoc);
            $lap = $this->lap($goc, $dong, $hoanBang);
            if ($lap['chon'] === []) {
                $this->tuChoi('dong', 'Chọn ít nhất một món để trả.');
            }

            $don = new DonHang;
            $don->forceFill([
                'kenh' => 'tai_quay',
                'trang_thai' => 'hoan_thanh',
                'don_vi_id' => $ca->don_vi_id,
                'don_goc_id' => $goc->id,
                'khach_hang_id' => $goc->khach_hang_id,
                'nguoi_tao_id' => $thuNgan->id,
                // Doanh so tru vao nguoi ban cua don goc.
                'nguoi_ban_id' => $goc->getAttribute('nguoi_ban_id'),
                'tien_hang' => -$lap['tien_hang'],
                'tien_giam_gia' => -($lap['tien_hang'] - $lap['hoan'] - $lap['tru_diem']),
                'tien_tru_diem' => -$lap['tru_diem'],
                'tong_tien' => -$lap['hoan'],
                'ghi_chu' => $lyDo,
                // Trang "Can hoan tien" goi khach theo hai cot nay.
                'ten_nguoi_nhan' => $goc->getAttribute('ten_nguoi_nhan'),
                'so_dien_thoai_nhan' => $goc->getAttribute('so_dien_thoai_nhan'),
                'hoan_thanh_luc' => now(),
            ])->save();

            foreach ($lap['chon'] as [$m, $soLuong]) {
                ChiTietDonHang::query()->insert([
                    'don_hang_id' => $don->id,
                    'dong_goc_id' => $m->id,
                    'bien_the_id' => $m->bien_the_id,
                    'ten_hang' => $m->ten_hang,
                    'so_luong' => -$soLuong,
                    'don_gia' => $m->don_gia,
                    'gia_von' => $m->gia_von,
                    'thue_suat' => $m->getAttribute('thue_suat'),
                    'so_seri' => $m->so_seri,
                ]);
            }

            $this->khoDon->nhapLai($don, $thuNgan);
            // Don web da tra truoc: chuyen khoan hay tien mat deu cho duyet moi dua tien (QD-21, chu chot 28/12/2026).
            $choDuyet = $goc->kenh === 'truc_tuyen' && $goc->daTraTruoc() > 0;
            foreach ($lap['khoan'] as [$hinhThuc, $soTien]) {
                $choDuyet && $soTien > 0
                    ? $this->thanhToan->choHoan($don->id, $soTien, $ca->id, $hinhThuc)
                    : $this->thanhToan->taiQuay($don->id, $hinhThuc, -$soTien, $ca->id, $thuNgan->id);
            }
            // Diem: the KH-05 nghe su kien nay va doc tien_tru_diem am cua don tra.
            DonHoanThanh::dispatch($don->id);

            return $don;
        }, 5);

        // Sau giao dich: gui chuong loi khong duoc lam hong don tra da luu.
        $cho = (int) DB::table('thanh_toan')->where(['don_hang_id' => $don->id, 'hinh_thuc' => 'tien_mat', 'trang_thai' => 'cho_thanh_toan'])->sum('so_tien');
        if ($cho < 0) {
            ChuongQuay::bao($don, 'Hoàn tiền mặt chờ duyệt', TienIch::tien(-$cho, OrgUnit::tienTeCua($don->don_vi_id)).' · '.$thuNgan->name, $thuNgan->id, 'hoan-tien-mat', 'Mở trang duyệt');
        }

        return $don;
    }

    private function donGoc(CaLam $ca, int $id): DonHang
    {
        $don = DonHang::query()->lockForUpdate()->find($id);
        // don_vi_id cua don web khong doi sau khi giao di, nen la cua hang da giao (ke ca da chuyen WEB-04, WEB-12).
        if ($don === null || $don->getAttribute('don_goc_id') !== null || $don->don_vi_id !== $ca->don_vi_id) {
            $this->tuChoi('don', 'Không tìm thấy đơn đã bán tại cửa hàng này.');
        }
        if ($don->trang_thai !== 'hoan_thanh') {
            $this->tuChoi('don', $don->trang_thai === 'da_huy' ? 'Đơn này đã hủy, không trả được.' : 'Đơn chưa giao xong, chưa trả được.');
        }
        $ngayMua = $don->hoan_thanh_luc?->timezone(self::GIO)->startOfDay();
        if ($ngayMua === null || $ngayMua->addDays(self::SO_NGAY)->lt(now(self::GIO)->startOfDay())) {
            $this->tuChoi('don', 'Đơn đã quá '.self::SO_NGAY.' ngày, không trả được.');
        }

        return $don;
    }

    /**
     * Phan tinh chung cho xem truoc va tra that. Phai nam trong giao dich da khoa don goc.
     *
     * @param  array<int|string, mixed>  $dong
     * @return array{con: list<array{id: int, ten: string, so_seri: string|null, don_gia: int, con: int}>, chon: list<array{ChiTietDonHang, int}>, tien_hang: int, hoan: int, tru_diem: int, khoan: list<array{string, int}>}
     */
    private function lap(DonHang $goc, array $dong, string $hoanBang): array
    {
        // Doc co khoa: giao dich da doc tu truoc nen cau doc thuong khong thay don tra may khac vua ghi.
        /** @var Collection<int, DonHang> $cu */
        $cu = DonHang::query()->where(['don_goc_id' => $goc->id, 'trang_thai' => 'hoan_thanh'])->lockForUpdate()->get();
        $idCu = $cu->modelKeys();
        $daTra = ChiTietDonHang::query()->whereIn('don_hang_id', $idCu)->lockForUpdate()->get()
            ->groupBy('dong_goc_id')->map(fn ($d): int => -(int) $d->sum('so_luong'));

        $con = $chon = [];
        $tienHang = 0;
        foreach ($goc->chiTiet()->lockForUpdate()->get() as $m) {
            $conLai = $m->so_luong - (int) ($daTra[$m->id] ?? 0);
            $con[] = ['id' => $m->id, 'ten' => $m->ten_hang, 'so_seri' => $m->so_seri, 'don_gia' => $m->don_gia, 'con' => $conLai];

            $nhap = trim((string) ($dong[$m->id] ?? ''));
            if ($nhap === '' || $nhap === '0') {
                continue;
            }
            if (PhieuBaoHanh::query()->where('chi_tiet_don_hang_id', $m->id)->where('trang_thai', '!=', 'da_tra')->lockForUpdate()->value('id') !== null) {
                $this->tuChoi('dong', "{$m->ten_hang}: máy đang được giữ bảo hành, cần bàn giao lại trước khi trả hàng.");
            }
            $so = filter_var($nhap, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => max(0, $conLai)]]);
            if ($so === false || $conLai < 1) {
                $this->tuChoi('dong', "{$m->ten_hang}: chỉ còn trả được {$conLai}.");
            }
            $chon[] = [$m, $so];
            $tienHang += $so * $m->don_gia;
        }
        if (array_diff(array_keys($dong), array_column($con, 'id')) !== []) {
            $this->tuChoi('dong', 'Món trả không thuộc đơn này.');
        }

        // Chia theo ty le luy ke tren so thuc thu: tra het thi tong hoan dung bang so da thu.
        $goc->refresh();
        $hang = (int) $goc->getAttribute('tien_hang');
        $luyKe = $tienHang - (int) $cu->sum('tien_hang');
        $phan = fn (int $tong): int => $hang === 0 ? 0 : BigInteger::of($tong)->multipliedBy($luyKe)->dividedBy($hang, RoundingMode::Down)->toInt();
        $hoan = $chon === [] ? 0 : $phan($goc->tong_tien) + (int) $cu->sum('tong_tien');
        $truDiem = $chon === [] ? 0 : $phan((int) $goc->getAttribute('tien_tru_diem')) + (int) $cu->sum('tien_tru_diem');

        return ['con' => $con, 'chon' => $chon, 'tien_hang' => $tienHang, 'hoan' => $hoan, 'tru_diem' => $truDiem, 'khoan' => $chon === [] ? [] : $this->khoanHoan($goc, $idCu, $hoan, $hoanBang)];
    }

    /**
     * Don quay: tien mat truoc, roi cac khoan khac theo thu tu da thu; moi hinh thuc khong qua so da thu tru so da hoan.
     * Don web chi co mot cach thu: thu ho hoan tien mat, chuyen khoan truoc thi theo $hoanBang.
     *
     * @param  array<int, mixed>  $idCu
     * @return list<array{string, int}>
     */
    private function khoanHoan(DonHang $donGoc, array $idCu, int $hoan, string $hoanBang): array
    {
        $dong = DB::table('thanh_toan')->whereIn('don_hang_id', [$donGoc->id, ...$idCu])
            ->orderBy('id')->lockForUpdate()->get(['hinh_thuc', 'so_tien', 'trang_thai', 'ca_lam_id'])
            // Khoan cho hoan, da duyet (am) cung tinh la da hoan.
            ->filter(fn (\stdClass $k): bool => $k->trang_thai === 'da_thanh_toan' || (in_array($k->trang_thai, ['cho_thanh_toan', 'da_duyet'], true) && $k->so_tien < 0));

        if ($donGoc->kenh === 'truc_tuyen') {
            if ($hoan > (int) $dong->sum('so_tien')) {
                $this->tuChoi('don', 'Số tiền đã thu của đơn không đủ để hoàn. Báo quản lý.');
            }
            // Tien thu ho chua vao ca thi chua vao ket, khong chi ra duoc.
            if ($hoan > 0 && $dong->contains(fn (\stdClass $k): bool => $k->hinh_thuc === 'thu_ho' && $k->ca_lam_id === null)) {
                $this->tuChoi('don', 'Tiền thu hộ của đơn này chưa vào ca. Vào mục "Ca làm", nhận tiền thu hộ vào ca trước rồi mới trả hàng, hoàn tiền mặt.');
            }
            $hinhThuc = $donGoc->daTraTruoc() > 0 ? $hoanBang : 'tien_mat';
            if (! in_array($hinhThuc, ['tien_mat', 'chuyen_khoan'], true)) {
                $this->tuChoi('don', 'Chọn hoàn bằng chuyển khoản hoặc tiền mặt.');
            }

            return [[$hoan === 0 ? 'tien_mat' : $hinhThuc, $hoan]];
        }

        $con = $dong->groupBy('hinh_thuc')->map(fn ($k): int => (int) $k->sum('so_tien'))
            ->sortBy(fn (int $so, string $hinhThuc): int => $hinhThuc === 'tien_mat' ? 0 : 1);

        $khoan = [];
        $thieu = $hoan;
        foreach ($con as $hinhThuc => $so) {
            $lay = min($thieu, max(0, $so));
            if ($lay > 0) {
                $khoan[] = [(string) $hinhThuc, $lay];
                $thieu -= $lay;
            }
        }
        if ($thieu > 0) {
            $this->tuChoi('don', 'Số tiền đã thu của đơn không đủ để hoàn. Báo quản lý.');
        }

        // Hoan 0 dong van ghi mot dong: danh sach don cua ca tim qua thanh_toan.
        return $khoan === [] ? [['tien_mat', 0]] : $khoan;
    }

    private function tuChoi(string $o, string $thongBao): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
