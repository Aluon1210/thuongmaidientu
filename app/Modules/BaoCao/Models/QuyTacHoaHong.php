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
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Mot muc hoa hong gan voi dung mot nhom_hang_id HOAC san_pham_id, co hieu luc tu ap_dung_tu
 * (gio Viet Nam). Chi them dong moi, khong sua/xoa dong da toi ngay ap dung (BC-07): doi muc la
 * them dong moi tu ngay sau, so da tinh cho cac don truoc do khong doi.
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

    private const KHOA_BO_NHO = 'bc07_quy_tac_hoa_hong_tat_ca';

    private const KHOA_BO_NHO_NHOM_CHA = 'bc07_quy_tac_hoa_hong_nhom_cha';

    protected $table = 'quy_tac_hoa_hong';

    protected static function booted(): void
    {
        static::created(fn () => Cache::store('array')->forget(self::KHOA_BO_NHO));
    }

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
     * Dat mot quy tac moi. Chi Chu dat duoc; dung mot trong hai doi tuong; muc phai hop le theo
     * kieu (0-10000 phan van cho phan tram, khong am cho so tien); trung doi tuong va ngay ap
     * dung thi co so du lieu tu choi (chi muc khong trung).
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

        if (self::query()->where('nhom_hang_id', $nhomHang?->id)->where('san_pham_id', $sanPham?->id)->where('ap_dung_tu', $ngayApDung)->exists()) {
            throw new InvalidArgumentException('Đã có quy tắc cho đối tượng này vào đúng ngày áp dụng đó.');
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
     * hang chua no, roi lan luot nhom cha; khong co thi muc 0. Nap toan bo quy tac va chuoi nhom
     * cha vao kho nho tien trinh o lan goi dau (hai truy van), cac lan sau chi tra mang: BC-08
     * goi ham nay cho tung dong don nen khong duoc dong mot chum truy van cho moi san pham.
     */
    public static function mucCho(SanPham $sanPham, CarbonImmutable $ngay): MucHoaHong
    {
        $ngayVN = $ngay->setTimezone(self::GIO)->toDateString();
        $theoDoiTuong = self::boNhoTatCa();

        if ($muc = self::ungVien($theoDoiTuong, 'sp:'.$sanPham->id, $ngayVN)) {
            return $muc;
        }

        $nhomChaCua = self::boNhoNhomCha();
        $nhomId = $sanPham->nhom_hang_id;
        while ($nhomId !== null) {
            if ($muc = self::ungVien($theoDoiTuong, 'nh:'.$nhomId, $ngayVN)) {
                return $muc;
            }
            $nhomId = $nhomChaCua[$nhomId] ?? null;
        }

        return MucHoaHong::khong();
    }

    /**
     * Muc dang ap dung hom nay va muc sap toi (quy tac gan nhat trong tuong lai, neu co) cho
     * mot nhom hang hoac san pham, de man hinh dat quy tac hien thi.
     *
     * @return array{hien_hanh: ?self, sap_toi: ?self}
     */
    public static function hienHanhVaSapToi(NhomHang|SanPham $doiTuong): array
    {
        $homNay = CarbonImmutable::now(self::GIO)->toDateString();

        $query = $doiTuong instanceof NhomHang
            ? self::query()->where('nhom_hang_id', $doiTuong->id)
            : self::query()->where('san_pham_id', $doiTuong->id);

        return [
            'hien_hanh' => (clone $query)->where('ap_dung_tu', '<=', $homNay)->orderByDesc('ap_dung_tu')->first(),
            'sap_toi' => (clone $query)->where('ap_dung_tu', '>', $homNay)->orderBy('ap_dung_tu')->first(),
        ];
    }

    private static function kiemMuc(KieuHoaHong $kieu, int $muc): void
    {
        $hopLe = match ($kieu) {
            KieuHoaHong::PhanTram => $muc >= 0 && $muc <= 10_000,
            KieuHoaHong::SoTien => $muc >= 0,
        };

        if (! $hopLe) {
            throw new InvalidArgumentException(match ($kieu) {
                KieuHoaHong::PhanTram => 'Phần trăm phải từ 0 đến 100.',
                KieuHoaHong::SoTien => 'Số tiền không được âm.',
            });
        }
    }

    /** @param array<string, list<self>> $theoDoiTuong */
    private static function ungVien(array $theoDoiTuong, string $khoa, string $ngayVN): ?MucHoaHong
    {
        foreach ($theoDoiTuong[$khoa] ?? [] as $quyTac) {
            if ($quyTac->ap_dung_tu->toDateString() <= $ngayVN) {
                return new MucHoaHong($quyTac->kieu, $quyTac->muc);
            }
        }

        return null;
    }

    /** @return array<string, list<self>> moi doi tuong da sap xep moi nhat truoc */
    private static function boNhoTatCa(): array
    {
        return Cache::store('array')->rememberForever(self::KHOA_BO_NHO, function (): array {
            $gom = [];
            foreach (self::query()->orderByDesc('ap_dung_tu')->get() as $quyTac) {
                $khoa = $quyTac->san_pham_id !== null ? 'sp:'.$quyTac->san_pham_id : 'nh:'.$quyTac->nhom_hang_id;
                $gom[$khoa][] = $quyTac;
            }

            return $gom;
        });
    }

    /** @return array<int, int|null> nhom_hang_id => nhom_cha_id */
    private static function boNhoNhomCha(): array
    {
        return Cache::store('array')->rememberForever(self::KHOA_BO_NHO_NHOM_CHA, fn (): array => NhomHang::query()->pluck('nhom_cha_id', 'id')->all());
    }
}
