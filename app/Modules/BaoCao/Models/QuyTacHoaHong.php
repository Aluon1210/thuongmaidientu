<?php

namespace App\Modules\BaoCao\Models;

use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\BaoCao\Support\KieuHoaHong;
use App\Modules\BaoCao\Support\MucHoaHong;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * Mot muc hoa hong gan voi dung mot nhom_hang_id HOAC san_pham_id, co hieu luc tu ap_dung_tu
 * (gio Viet Nam). Quy tac tu hom nay tro di con sua duoc (ghi de cung dong); quy tac da qua
 * ngay ap dung thi khong sua/xoa, doi muc la them dong moi tu ngay sau, so da tinh khong doi.
 *
 * @property int $id
 * @property int|null $nhom_hang_id
 * @property int|null $san_pham_id
 * @property KieuHoaHong $kieu
 * @property int $muc
 * @property CarbonImmutable $ap_dung_tu
 * @property int $nguoi_dat_id
 * @property-read NhomHang|null $nhomHang
 * @property-read SanPham|null $sanPham
 * @property-read User $nguoiDat
 */
#[Fillable(['nhom_hang_id', 'san_pham_id', 'kieu', 'muc', 'ap_dung_tu', 'nguoi_dat_id'])]
class QuyTacHoaHong extends Model
{
    private const GIO = 'Asia/Ho_Chi_Minh';

    private const SO_TIEN_TOI_DA = 1_000_000_000;

    protected $table = 'quy_tac_hoa_hong';

    protected function casts(): array
    {
        return [
            'nhom_hang_id' => 'integer', 'san_pham_id' => 'integer',
            'kieu' => KieuHoaHong::class, 'muc' => 'integer',
            'ap_dung_tu' => 'date:Y-m-d', 'nguoi_dat_id' => 'integer',
        ];
    }

    /** @return BelongsTo<NhomHang, $this> */
    public function nhomHang(): BelongsTo
    {
        return $this->belongsTo(NhomHang::class, 'nhom_hang_id');
    }

    /** @return BelongsTo<SanPham, $this> */
    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiDat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_dat_id');
    }

    /**
     * Dat mot quy tac. Chi Chu dat duoc; dung mot trong hai doi tuong; muc phai hop le theo kieu;
     * ngay ap dung khong duoc o qua khu. Trung doi tuong va ngay ap dung thi SUA muc dong cu
     * (ngay ap dung do da chan khong o qua khu nen dong cu chac chan chua toi hoac dung hom nay,
     * sua duoc) thay vi bao loi trung, de chu go nham thi sua lai duoc ngay.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     */
    public static function dat(User $nguoiDat, ?NhomHang $nhomHang, ?SanPham $sanPham, KieuHoaHong $kieu, int $muc, CarbonImmutable $apDungTu): self
    {
        if (! $nguoiDat->isOwner()) {
            throw new AuthorizationException('Chỉ Chủ mới đặt được quy tắc hoa hồng.');
        }

        if (($nhomHang === null) === ($sanPham === null)) {
            throw new InvalidArgumentException('Chọn đúng một trong hai: nhóm hàng hoặc sản phẩm.');
        }

        self::kiemMuc($kieu, $muc);

        $ngayApDung = $apDungTu->setTimezone(self::GIO)->toDateString();
        $homNay = CarbonImmutable::now(self::GIO)->toDateString();

        if ($ngayApDung < $homNay) {
            throw new InvalidArgumentException('Ngày áp dụng không được ở quá khứ.');
        }

        $quyTacCu = self::query()->where('nhom_hang_id', $nhomHang?->id)->where('san_pham_id', $sanPham?->id)->where('ap_dung_tu', $ngayApDung)->first();

        if ($quyTacCu !== null) {
            $quyTacCu->update(['kieu' => $kieu, 'muc' => $muc]);

            return $quyTacCu;
        }

        return self::create([
            'nhom_hang_id' => $nhomHang?->id,
            'san_pham_id' => $sanPham?->id,
            'kieu' => $kieu,
            'muc' => $muc,
            'ap_dung_tu' => $ngayApDung,
            'nguoi_dat_id' => $nguoiDat->id,
        ]);
    }

    /**
     * Muc ap dung cho mot san pham tai mot ngay: uu tien quy tac rieng cua san pham, roi nhom
     * hang chua no, roi lan luot nhom cha; khong co thi muc 0. BC-08 goi ham nay cho tung dong
     * don nen chi dung dung hai truy van (xem timQuyTac()), khong nap ca bang vao bo nho tien
     * trinh — gia tri cu se con tro neu doi muc giua luc mot tien trinh hang doi dang chay.
     */
    public static function mucCho(SanPham $sanPham, CarbonImmutable $ngay): MucHoaHong
    {
        $ketQua = self::timQuyTac($sanPham, $ngay->setTimezone(self::GIO)->toDateString());

        return $ketQua === null ? MucHoaHong::khong() : new MucHoaHong($ketQua['quy_tac']->kieu, $ketQua['quy_tac']->muc);
    }

    /**
     * Nhu mucCho() nhung kem ten doi tuong da cho ra muc do (san pham hoac nhom hang), de man
     * hinh dat quy tac hien ro nguon khi chon mot san pham.
     *
     * @return array{quy_tac: self, nguon: string}|null
     */
    public static function nguonMucCho(SanPham $sanPham, CarbonImmutable $ngay): ?array
    {
        return self::timQuyTac($sanPham, $ngay->setTimezone(self::GIO)->toDateString());
    }

    /**
     * Muc hom nay cho mot nhom hang, ke thua tu nhom cha khi nhom nay chua dat; tra ve ca quy
     * tac va nhom da dat de man hinh ghi ro nguon. Chi dung cho man hinh (bang nhom hang nho),
     * khong phai duong di nong cua BC-08 nen khong ngai di tung nhom cha mot.
     *
     * @return array{quy_tac: self, nguon: NhomHang}|null
     */
    public static function hienHanhKeThuaChoNhom(NhomHang $nhom): ?array
    {
        $homNay = CarbonImmutable::now(self::GIO)->toDateString();

        for ($hienTai = $nhom; $hienTai !== null; $hienTai = $hienTai->cha) {
            $quyTac = self::query()->where('nhom_hang_id', $hienTai->id)->where('ap_dung_tu', '<=', $homNay)->orderByDesc('ap_dung_tu')->first();
            if ($quyTac !== null) {
                return ['quy_tac' => $quyTac, 'nguon' => $hienTai];
            }
        }

        return null;
    }

    /**
     * Muc sap toi (quy tac rieng cua nhom hang hoac san pham nay, chua tinh ke thua) co ngay ap
     * dung o tuong lai, neu co, de man hinh dat quy tac hien thi.
     */
    public static function sapToi(NhomHang|SanPham $doiTuong): ?self
    {
        $homNay = CarbonImmutable::now(self::GIO)->toDateString();

        $query = $doiTuong instanceof NhomHang
            ? self::query()->where('nhom_hang_id', $doiTuong->id)
            : self::query()->where('san_pham_id', $doiTuong->id);

        return $query->where('ap_dung_tu', '>', $homNay)->orderBy('ap_dung_tu')->first();
    }

    private static function kiemMuc(KieuHoaHong $kieu, int $muc): void
    {
        $hopLe = match ($kieu) {
            KieuHoaHong::PhanTram => $muc >= 0 && $muc <= 10_000,
            KieuHoaHong::SoTien => $muc >= 0 && $muc <= self::SO_TIEN_TOI_DA,
        };

        if (! $hopLe) {
            throw new InvalidArgumentException(match ($kieu) {
                KieuHoaHong::PhanTram => 'Phần trăm phải từ 0 đến 100.',
                KieuHoaHong::SoTien => 'Số tiền phải từ 0 đến '.number_format(self::SO_TIEN_TOI_DA, 0, ',', '.').'.',
            });
        }
    }

    /**
     * Mot cau lay cap nhom va nhom cha (ca bang nhom_hang, de co ten dung luon), mot cau lay
     * quy tac cua san pham va cac nhom lien quan; roi chon theo thu tu san pham truoc, nhom gan
     * nhat sau, trong cung doi tuong lay ngay ap dung moi nhat khong sau ngay hoi.
     *
     * @return array{quy_tac: self, nguon: string}|null
     */
    private static function timQuyTac(SanPham $sanPham, string $ngayVN): ?array
    {
        $nhomTheoId = NhomHang::query()->get(['id', 'nhom_cha_id', 'ten'])->keyBy('id');

        $chuoiNhom = [];
        $nhomId = $sanPham->nhom_hang_id;
        while ($nhomId !== null) {
            $chuoiNhom[] = $nhomId;
            $nhomId = $nhomTheoId[$nhomId]->nhom_cha_id ?? null;
        }

        $ungVien = self::query()
            ->where(fn ($q) => $q->where('san_pham_id', $sanPham->id)
                ->when($chuoiNhom !== [], fn ($q2) => $q2->orWhereIn('nhom_hang_id', $chuoiNhom)))
            ->where('ap_dung_tu', '<=', $ngayVN)
            ->get();

        $theoKhoa = [];
        foreach ($ungVien as $quyTac) {
            $khoa = $quyTac->san_pham_id !== null ? 'sp' : 'nh:'.$quyTac->nhom_hang_id;
            if (! isset($theoKhoa[$khoa]) || $quyTac->ap_dung_tu->gt($theoKhoa[$khoa]->ap_dung_tu)) {
                $theoKhoa[$khoa] = $quyTac;
            }
        }

        if (isset($theoKhoa['sp'])) {
            return ['quy_tac' => $theoKhoa['sp'], 'nguon' => $sanPham->ten];
        }

        foreach ($chuoiNhom as $id) {
            if (isset($theoKhoa['nh:'.$id])) {
                return ['quy_tac' => $theoKhoa['nh:'.$id], 'nguon' => $nhomTheoId[$id]->ten ?? ''];
            }
        }

        return null;
    }
}
