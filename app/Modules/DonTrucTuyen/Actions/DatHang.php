<?php

namespace App\Modules\DonTrucTuyen\Actions;

use App\Actions\GhiKho;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Notifications\ThuTinhTrangDon;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\QuaNamMoi;
use App\Modules\DonTrucTuyen\Support\TinhPhuong;
use App\Modules\KhachHang\Actions\KhachTheoSo;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use App\Modules\ThanhToan\Support\MaQrChuyenKhoan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Tao don truc tuyen thu ho tu gio hang (thiet ke: mua-hang-va-tai-khoan-khach).
 * Don thuoc nuoc khach dang chon (NuocWeb): gia, cua hang giao va noi giao deu cua nuoc do, kiem lai o day.
 * Gia, gia von, thue suat doc lai tu co so du lieu. Khong tru ton kho: cua hang xac nhan moi tru; don cho xac nhan giu hang (GiuHang).
 * Dat xong thi bao cua hang duoc gan va gui thu cho khach. Tra bang QR (the WEB-03) thi doi tien ve
 * (ChotDonChoTraTien) roi moi bao.
 */
class DatHang
{
    /**
     * @param  array<int, int>  $gio  [bien_the_id => so_luong]
     * @param  array{ten: string, so_dien_thoai: string, dia_chi: string, ghi_chu?: string|null}  $nguoiNhan
     * @param  float  $viDo  Toa do phuong khach chon, KHONG phai dia chi nha.
     * @param  int  $tongDaXem  Tong tien khach dang thay; khac gia hien tai thi khong tao don.
     * @param  bool  $traQr  tra truoc bang QR chuyen khoan
     * @return int id don hang
     *
     * @throws ValidationException
     */
    public function handle(User $khach, array $gio, float $viDo, float $kinhDo, array $nguoiNhan, int $tongDaXem, bool $traQr = false): int
    {
        if ($traQr && MaQrChuyenKhoan::taiKhoan() === null) {
            $this->tuChoi('Cửa hàng chưa nhận chuyển khoản. Chọn trả khi nhận hàng.');
        }

        if (! BusinessSettings::dangNhanDon()) {
            $this->tuChoi(BusinessSettings::TAM_NGUNG);
        }

        if ($gio === []) {
            $this->tuChoi('Giỏ hàng đang trống.');
        }

        // Tran so don (VH-05): chi dem don da tao, nen bi tu choi vi het hang hay doi gia khong mat luot.
        $gioiHan = [
            "dat-don:tk:{$khach->id}" => config('gioi-han.dat_don'),
            "dat-don:so:{$nguoiNhan['so_dien_thoai']}" => config('gioi-han.dat_don'),
            'dat-don:ip:'.request()->ip() => config('gioi-han.dat_don_ip'),
        ];
        foreach ($gioiHan as $o => $muc) {
            if (RateLimiter::tooManyAttempts($o, $muc['so_lan'])) {
                $this->tuChoi('Bạn đã đặt nhiều đơn trong thời gian ngắn. Giỏ hàng vẫn còn, thử lại sau '.max(1, (int) ceil(RateLimiter::availableIn($o) / 60)).' phút hoặc liên hệ cửa hàng.');
            }
        }

        // Giu khoa sau khi dat xong de yeu cau bam dup (con mang gio cu) khong tao don thu hai.
        $khoa = Cache::lock('dat-hang:'.$khach->id, 10);
        if (! $khoa->get()) {
            $this->tuChoi('Đơn vừa được gửi. Xem lịch sử đơn hàng trước khi đặt lại.');
        }

        try {
            $don = DB::transaction(fn (): int => $this->tao($khach, $gio, $viDo, $kinhDo, $nguoiNhan, $tongDaXem, $traQr), 5);
        } catch (Throwable $e) {
            $khoa->release();

            throw $e;
        }

        foreach ($gioiHan as $o => $muc) {
            RateLimiter::hit($o, $muc['phut'] * 60);
        }

        if ($traQr) {
            return $don;
        }

        // Don moi giu hang: trang web khong hien con nhu cu.
        DanhMucWeb::xoaDem();

        // Don da luu: loi thong bao chi ghi nhat ky, khong lam hong viec dat hang.
        rescue(fn () => XuLyDonHang::baoCuaHang(DonHang::query()->findOrFail($don), 'Đơn mới'));
        ThuTinhTrangDon::gui($don, 'cho_xac_nhan');

        return $don;
    }

    /**
     * @param  array<int, int>  $gio
     * @param  array{ten: string, so_dien_thoai: string, dia_chi: string, ghi_chu?: string|null}  $nguoiNhan
     */
    private function tao(User $khach, array $gio, float $viDo, float $kinhDo, array $nguoiNhan, int $tongDaXem, bool $traQr): int
    {
        if (TinhPhuong::ganNhat($viDo, $kinhDo) === null) {
            $this->tuChoi('Nơi giao không thuộc '.NuocWeb::ten().'. Chọn lại nơi giao.');
        }

        // Gia cua nuoc dang chon; mon chua co gia o nuoc nay bi loai nhu mon ngung ban.
        $bienThe = DanhMucWeb::bienTheDangBan()->whereIn('bien_the.id', array_keys($gio))->get()->keyBy('id');
        if ($bienThe->count() !== count($gio)) {
            $this->tuChoi('Một món trong giỏ không còn bán ở '.NuocWeb::ten().'. Kiểm tra lại giỏ rồi đặt lại.');
        }

        // Mot chiec cua moi mon qua tinh nua gia; khoa dong qua de don khac khong dung lai.
        $qua = array_intersect_key(QuaNamMoi::chuaDung($khach, khoa: true), $gio);
        $tong = 0;
        foreach ($gio as $id => $soLuong) {
            $gia = (int) $bienThe[$id]->gia_ban;
            $tong += $gia * $soLuong - (isset($qua[$id]) ? $gia - QuaNamMoi::gia($gia) : 0);
        }
        if ($tong !== $tongDaXem) {
            $this->tuChoi('Giỏ hàng hoặc giá vừa thay đổi. Xem lại tổng tiền rồi bấm đặt hàng lại.');
        }

        [$donVi, $ton] = $this->chonCuaHang($gio, $bienThe, $viDo, $kinhDo);
        if ($traQr && ! OrgUnit::query()->findOrFail($donVi)->batMoDun('sepay')) {
            $this->tuChoi('Cửa hàng giao đơn này không nhận chuyển khoản. Chọn trả khi nhận hàng.');
        }
        $luc = now();
        $moc = ['created_at' => $luc, 'updated_at' => $luc];

        $don = DB::table('don_hang')->insertGetId([
            'kenh' => 'truc_tuyen',
            'trang_thai' => $traQr ? 'cho_tra_tien' : 'cho_xac_nhan',
            'don_vi_id' => $donVi,
            'khach_hang_id' => $this->khachHang($khach, $nguoiNhan),
            'nguoi_tao_id' => $khach->id,
            'tien_hang' => $tong,
            'tong_tien' => $tong,
            'ghi_chu' => $nguoiNhan['ghi_chu'] ?? null,
            'ten_nguoi_nhan' => $nguoiNhan['ten'],
            'so_dien_thoai_nhan' => $nguoiNhan['so_dien_thoai'],
            'dia_chi_giao' => $nguoiNhan['dia_chi'],
            // De tim cua hang gan khach khi chuyen don.
            'vi_do_giao' => $viDo,
            'kinh_do_giao' => $kinhDo,
            ...$moc,
        ]);

        foreach ($gio as $id => $soLuong) {
            $b = $bienThe[$id];
            $dong = [
                'don_hang_id' => $don,
                'bien_the_id' => $id,
                'ten_hang' => TienIch::tenBienThe($b),
                'don_gia' => $b->gia_ban,
                'gia_von' => $ton[$id]->gia_von_binh_quan,
                'thue_suat' => $b->thue_suat,
            ];
            // Mon qua la mot dong rieng voi don gia da giam: tra hang, hoa don, diem va bao cao tu dung.
            if (isset($qua[$id])) {
                $gia = QuaNamMoi::gia((int) $b->gia_ban);
                DB::table('chi_tiet_don_hang')->insert(['ten_hang' => mb_substr($dong['ten_hang'], 0, 255 - mb_strlen(QuaNamMoi::HAU_TO)).QuaNamMoi::HAU_TO,
                    'don_gia' => $gia, 'so_luong' => 1] + $dong);
                DB::table('qua_nam_moi')->where('id', $qua[$id])->update(['don_hang_id' => $don, 'tien_giam' => (int) $b->gia_ban - $gia, 'updated_at' => $luc]);
                $soLuong--;
            }
            // Hang bao hanh moi may mot dong de sau nay ghi so se-ri.
            $moiMay = $b->so_thang_bao_hanh > 0;
            for ($i = 0; $i < ($moiMay ? $soLuong : min($soLuong, 1)); $i++) {
                DB::table('chi_tiet_don_hang')->insert($dong + ['so_luong' => $moiMay ? 1 : $soLuong]);
            }
        }

        if (! $traQr) {
            app(GhiThanhToan::class)->choThuHo($don, $tong);
        }

        return $don;
    }

    /**
     * Cua hang gan noi giao nhat co du moi mon; khong tach don.
     *
     * @param  array<int, int>  $gio
     * @param  Collection<int|string, \stdClass>  $bienThe
     * @return array{int, Collection<int|string, \stdClass>} [don vi, ton kho theo bien the]
     */
    private function chonCuaHang(array $gio, Collection $bienThe, float $viDo, float $kinhDo): array
    {
        $tim = $this->timCuaHang($gio, $viDo, $kinhDo, khoa: true);
        if ($tim === null) {
            $this->tuChoi('Nơi giao này cách mọi cửa hàng từ '.DanhMucWeb::banKinhGiao().' km trở lên nên chưa giao được. Chọn nơi giao khác.');
        }
        if ($tim['thieu'] === []) {
            return [$tim['id'], $tim['ton']];
        }

        $ten = array_map(fn (int $b): string => TienIch::tenBienThe($bienThe[$b]), $tim['thieu']);
        $this->tuChoi('Không cửa hàng nào giao được đến nơi này có đủ: '.implode('; ', $ten).'. Giảm số lượng, bỏ món hoặc đổi nơi giao.');
    }

    /**
     * Luat chon cua hang, dung chung cho dat hang va gio hang (WEB-16). Khong ghi gi; chi khoa ton khi $khoa.
     * Khong cua hang nao du thi "thieu" la mon thieu cua cua hang dap ung duoc nhieu mon nhat (bang nhau thi gan hon).
     *
     * @param  array<int, int>  $gio
     * @return array{id: int|null, km: float|null, ton: Collection<int|string, \stdClass>, thieu: list<int>}|null null khi moi cua hang ngoai ban kinh
     */
    public function timCuaHang(array $gio, float $viDo, float $kinhDo, bool $khoa = false): ?array
    {
        $banKinh = DanhMucWeb::banKinhGiao();
        $km = OrgUnit::query()->nhanDonWeb()->where('quoc_gia_id', NuocWeb::id())->toBase()
            ->get(['id', 'latitude', 'longitude'])
            ->map(fn (\stdClass $c): array => ['id' => (int) $c->id, 'km' => TienIch::kmGiua($viDo, $kinhDo, $c)])
            ->filter(fn (array $c): bool => $c['km'] !== null && $c['km'] < $banKinh)
            ->sortBy('km')
            ->pluck('km', 'id');
        if ($km->isEmpty()) {
            return null;
        }
        $cuaHang = $km->keys();

        // Khi dat: khoa ton moi cua hang theo thu tu id (nhu chuyen don) truoc khi doc so dang giu: hai khach khong giu trung.
        // Gio hang chi doc: gom moi cua hang vao mot truy van.
        $ton = $khoa
            ? $cuaHang->sort()->mapWithKeys(fn (int $id): array => [$id => app(GhiKho::class)->khoa($id, array_keys($gio))])
            : DB::table('ton_kho')->whereIn('don_vi_id', $cuaHang->all())->whereIn('bien_the_id', array_keys($gio))->get()
                ->groupBy('don_vi_id')->map(fn (Collection $dong): Collection => $dong->keyBy('bien_the_id'));
        $giu = GiuHang::theo($cuaHang->all(), array_keys($gio));

        $itThieuNhat = array_keys($gio);
        foreach ($cuaHang as $id) {
            $taiDay = $ton[$id] ?? collect();
            $thieu = array_keys(array_filter($gio, fn (int $soLuong, int $b): bool => ($taiDay->get($b)->so_luong ?? 0) - ($giu[$id][$b] ?? 0) < $soLuong, ARRAY_FILTER_USE_BOTH));
            if ($thieu === []) {
                return ['id' => $id, 'km' => $km[$id], 'ton' => $taiDay, 'thieu' => []];
            }
            if (count($thieu) < count($itThieuNhat)) {
                $itThieuNhat = $thieu;
            }
        }

        return ['id' => null, 'km' => null, 'ton' => collect(), 'thieu' => $itThieuNhat];
    }

    /**
     * Tai khoan da xac minh so thi dung khach da lien ket; chua thi tim hoac tao theo so nguoi nhan, khong lien ket.
     *
     * @param  array{ten: string, so_dien_thoai: string, dia_chi: string, ghi_chu?: string|null}  $nguoiNhan
     */
    private function khachHang(User $khach, array $nguoiNhan): int
    {
        $lienKet = DB::table('khach_hang')->where('tai_khoan_id', $khach->id)->value('id');
        if ($lienKet !== null) {
            return (int) $lienKet;
        }

        return app(KhachTheoSo::class)->timHoacTao($nguoiNhan['so_dien_thoai'], $nguoiNhan['ten']);
    }

    private function tuChoi(string $thongBao): never
    {
        throw ValidationException::withMessages(['dat_hang' => $thongBao]);
    }
}
