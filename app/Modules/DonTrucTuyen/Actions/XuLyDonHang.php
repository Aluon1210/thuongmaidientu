<?php

namespace App\Modules\DonTrucTuyen\Actions;

use App\Actions\GhiKho;
use App\Enums\OrgUnitType;
use App\Models\OrgUnit;
use App\Models\Role;
use App\Models\User;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Validation\ValidationException;

/**
 * Cua hang xu ly don truc tuyen (thiet ke: man-hinh-don-truc-tuyen).
 * cho_xac_nhan -> dang_giao (tru ton) -> hoan_thanh (thu tien, bao hanh) hoac giao_that_bai (nhap lai);
 * cho_xac_nhan -> da_huy (cua hang hoac chinh khach dat). Moi ham khoa dong don va kiem tra lai trang thai, quyen, pham vi.
 * Khi con cho_xac_nhan, don chuyen duoc sang cua hang khac con du hang (the WEB-04).
 */
class XuLyDonHang
{
    public const QUYEN = 'XuLy:DonHang';

    /** Ly do khach chon khi tu huy; duoc de trong. */
    public const LY_DO_KHACH = ['Đặt nhầm món hoặc số lượng', 'Muốn đổi địa chỉ hoặc người nhận', 'Không muốn mua nữa'];

    private const GIO = 'Asia/Ho_Chi_Minh';

    public function __construct(private GhiKho $kho) {}

    /**
     * Nhan vien dang lam viec co phan cong tai dung cua hang nay.
     *
     * @return Builder<User>
     */
    public static function nguoiGiao(int $donVi): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('assignments', fn (Builder $q) => $q->where('org_unit_id', $donVi))
            ->orderBy('name');
    }

    /**
     * @param  array<int, string|null>  $seri  [id dong => so se-ri]
     */
    public function xacNhan(DonHang $don, User $nguoi, int $nguoiGiao, array $seri = []): void
    {
        $this->thucHien($don, $nguoi, 'cho_xac_nhan', 'xac_nhan', 'Xác nhận và giao', function (DonHang $don) use ($nguoi, $nguoiGiao, $seri): void {
            if (! self::nguoiGiao($don->don_vi_id)->whereKey($nguoiGiao)->exists()) {
                $this->tuChoi('Người giao phải là nhân viên đang làm việc tại cửa hàng của đơn.', 'nguoi_giao_id');
            }

            $this->truTon($don, $nguoi);
            $this->ghiSeri($don, $seri);
            $don->forceFill(['trang_thai' => 'dang_giao', 'nguoi_giao_id' => $nguoiGiao, 'bat_dau_giao_luc' => now()]);
        });
    }

    /**
     * Da giao va da thu tien thu ho.
     *
     * @param  array<int, string|null>  $seri
     */
    public function hoanThanh(DonHang $don, User $nguoi, array $seri = []): void
    {
        $this->thucHien($don, $nguoi, 'dang_giao', 'hoan_thanh', 'Đã giao, đã thu tiền', function (DonHang $don) use ($seri): void {
            $this->ghiSeri($don, $seri);
            $this->ghiBaoHanh($don);

            DB::table('thanh_toan')
                ->where(['don_hang_id' => $don->id, 'hinh_thuc' => 'thu_ho', 'trang_thai' => 'cho_thanh_toan'])
                ->update([
                    'trang_thai' => 'da_thanh_toan',
                    'nguoi_thu_id' => $don->nguoi_giao_id,
                    'thanh_toan_luc' => now(),
                    // Chua co man hinh ca nen thuong de trong.
                    'ca_lam_id' => DB::table('ca_lam')
                        ->where(['thu_ngan_id' => $don->nguoi_giao_id, 'don_vi_id' => $don->don_vi_id])
                        ->whereNull('dong_luc')
                        ->orderByDesc('mo_luc')
                        ->value('id'),
                    'updated_at' => now(),
                ]);

            $don->forceFill(['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()]);
        });
    }

    /**
     * Bam khi hang da mang ve cua hang.
     */
    public function giaoThatBai(DonHang $don, User $nguoi, string $lyDo): void
    {
        $lyDo = $this->lyDo($lyDo);
        $this->thucHien($don, $nguoi, 'dang_giao', 'giao_that_bai', 'Giao không thành', function (DonHang $don) use ($nguoi, $lyDo): void {
            $this->nhapLai($don, $nguoi);
            $this->boThuTien($don);
            $don->forceFill(['trang_thai' => 'giao_that_bai', 'ly_do_huy' => $lyDo]);
        });
    }

    public function huy(DonHang $don, User $nguoi, string $lyDo): void
    {
        $this->thucHien($don, $nguoi, 'cho_xac_nhan', 'huy', 'Hủy đơn', $this->ghiHuy($nguoi, $this->lyDo($lyDo)));
    }

    /**
     * Cua hang nhan duoc don: dang hoat dong, du moi mon, trong ban kinh giao, tru cua hang dang giu; gan khach truoc.
     * Cua hang nhan co the ngoai pham vi cua nguoi chuyen nen chi tra ten va so km, khong tra ton.
     *
     * @return list<array{id: int, ten: string, km: float}>
     *
     * @throws AuthorizationException
     */
    public function cuaHangNhanDuoc(DonHang $don, User $nguoi): array
    {
        $don = DonHang::query()->findOrFail($don->id);
        if (! $this->duocXuLy($nguoi, $don)) {
            throw new AuthorizationException('Bạn không được xử lý đơn này.');
        }

        return $don->kenh === 'truc_tuyen' && $don->trang_thai === 'cho_xac_nhan' ? $this->cuaHangDuHang($don) : [];
    }

    /**
     * Chuyen don cho cua hang khac. Nguoi chuyen co the khong con quyen mo don sau do.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function chuyen(DonHang $don, User $nguoi, int $donViMoi): void
    {
        $this->thucHien($don, $nguoi, 'cho_xac_nhan', 'chuyen_cua_hang', 'Chuyển sang cửa hàng khác', function (DonHang $don) use ($donViMoi): void {
            if ($this->cuaHangDuHang($don, $donViMoi) === []) {
                $this->tuChoi('Cửa hàng này không nhận được đơn: không còn đủ hàng, ngoài vùng giao hoặc đã ngừng hoạt động.', 'don_vi_id');
            }
            $don->forceFill(['don_vi_id' => $donViMoi]);
        }, donViMoi: $donViMoi);

        // Don da chuyen: loi thong bao chi ghi nhat ky.
        rescue(fn () => self::baoCuaHang($don->refresh(), 'Đơn chuyển đến'));
    }

    /**
     * Khach tu huy don da dat tren trang web khi cua hang chua xac nhan. Chi tai khoan da dat don;
     * nguoi thay don nho trung so dien thoai thi khong. Huy xong bao cua hang.
     */
    public function khachHuy(DonHang $don, User $khach, string $lyDo = ''): void
    {
        $lyDo = $this->lyDo($lyDo === '' ? 'Khách tự hủy' : 'Khách tự hủy: '.$lyDo);
        $this->thucHien($don, $khach, 'cho_xac_nhan', 'huy', 'Khách hủy đơn', $this->ghiHuy($khach, $lyDo),
            fn (DonHang $don): bool => (int) $don->nguoi_tao_id === $khach->id);

        // Don da huy: loi thong bao chi ghi nhat ky.
        rescue(fn () => self::baoCuaHang($don->refresh(), 'Khách hủy đơn'));
    }

    /**
     * Bao chuong cho nhan vien xu ly don tai cua hang cua don; khong co ai thi bao chu.
     * sendNow: thong bao cua Filament mac dinh vao hang doi, du an chua chay tien trinh hang doi.
     */
    public static function baoCuaHang(DonHang $don, string $viec): void
    {
        $co = fn (Closure $phanCong) => User::query()->where('is_active', true)->whereHas('assignments', $phanCong)->get();

        $nguoi = $co(fn (Builder $q) => $q->where('org_unit_id', $don->don_vi_id)->whereHas('role.permissions', fn (Builder $p) => $p->where('name', self::QUYEN)));
        if ($nguoi->isEmpty()) {
            $nguoi = $co(fn (Builder $q) => $q->whereHas('role', fn (Builder $r) => $r->where('name', Role::OWNER)));
        }

        NotificationFacade::sendNow($nguoi, Notification::make()
            ->title($viec.' '.$don->ma())
            ->body($don->donVi->name.' · '.DonCuaKhach::tien($don->tong_tien))
            ->actions([Action::make('xem')->label('Xem đơn')->url(DonHangResource::getUrl('view', ['record' => $don->id], panel: 'admin'))->markAsRead()])
            ->toDatabase());
    }

    /**
     * @return Closure(DonHang): void
     */
    private function ghiHuy(User $nguoi, string $lyDo): Closure
    {
        return function (DonHang $don) use ($nguoi, $lyDo): void {
            $this->boThuTien($don);
            $don->forceFill(['trang_thai' => 'da_huy', 'ly_do_huy' => $lyDo, 'huy_luc' => now(), 'nguoi_huy_id' => $nguoi->id]);
        };
    }

    /**
     * @param  Closure(DonHang): void  $ghi
     * @param  (Closure(DonHang): bool)|null  $duocLam  Bo trong: nhan vien co quyen va pham vi tren cua hang cua don.
     */
    private function thucHien(DonHang $don, User $nguoi, string $tu, string $suKien, string $moTa, Closure $ghi, ?Closure $duocLam = null, ?int $donViMoi = null): void
    {
        // Nhan vien bam tren man hinh cu: don da sang cua hang khac thi khong lam gi. Khach huy thi van duoc.
        $noiDaThay = $duocLam === null ? (int) $don->don_vi_id : null;
        $duocLam ??= fn (DonHang $don): bool => $this->duocXuLy($nguoi, $don);

        DB::transaction(function () use ($don, $nguoi, $tu, $suKien, $moTa, $ghi, $duocLam, $donViMoi, $noiDaThay): void {
            $khoa = DonHang::query()->lockForUpdate()->findOrFail($don->id);
            // Khoa ton truoc moi lan doc thuong: MariaDB 11.8 chup du lieu o lan doc thuong dau tien, khoa sau do
            // mot dong nguoi khac vua sua thi bao loi 1020, dong nguoi bam cung luc thi het luot thu lai.
            // Chuyen don khoa ton ca hai cua hang theo thu tu id: hai don chuyen nguoc chieu khong khoa cheo nhau.
            $bienThe = ChiTietDonHang::query()->where('don_hang_id', $khoa->id)->lockForUpdate()->pluck('bien_the_id');
            $noiKhoa = array_unique(array_filter([(int) $khoa->don_vi_id, $donViMoi]));
            sort($noiKhoa);
            foreach ($noiKhoa as $donVi) {
                $this->kho->khoa($donVi, $bienThe);
            }

            if ($noiDaThay !== null && (int) $khoa->don_vi_id !== $noiDaThay) {
                $this->tuChoi('Đơn đã được chuyển sang cửa hàng khác.');
            }
            if (! $duocLam($khoa)) {
                throw new AuthorizationException('Bạn không được xử lý đơn này.');
            }
            if ($khoa->kenh !== 'truc_tuyen' || $khoa->trang_thai !== $tu) {
                $this->tuChoi('Đơn đã được xử lý. Xem lại trạng thái mới của đơn.');
            }

            $noiCu = (int) $khoa->don_vi_id;
            $ghi($khoa);
            $khoa->save();

            $cu = ['trang_thai' => $tu];
            $moi = ['trang_thai' => $khoa->trang_thai];
            if ((int) $khoa->don_vi_id !== $noiCu) {
                $ten = OrgUnit::query()->whereKey([$noiCu, $khoa->don_vi_id])->pluck('name', 'id');
                $cu += ['don_vi_id' => $noiCu, 'cua_hang' => $ten[$noiCu] ?? null];
                $moi += ['don_vi_id' => (int) $khoa->don_vi_id, 'cua_hang' => $ten[$khoa->don_vi_id] ?? null];
            }

            activity()
                ->performedOn($khoa)
                ->causedBy($nguoi)
                ->event($suKien)
                ->withProperties(['old' => $cu, 'attributes' => $moi])
                ->log($moTa);
            // Hai don tru cung dong ton mot luc: MariaDB bao loi 1020 cho nguoi sau, thu lai la doc duoc ton moi.
        }, 5);
    }

    private function duocXuLy(User $nguoi, DonHang $don): bool
    {
        return $nguoi->can(self::QUYEN) && $nguoi->canAccessUnit($don->donVi);
    }

    /**
     * Do tu khu vuc khach chon; don cu chua ghi thi do tu cua hang dang giu; khong co diem do thi khong cua hang nao.
     *
     * @param  int|null  $chi  chi xet cua hang nay, doc ton co khoa; dung trong giao dich chuyen don
     * @return list<array{id: int, ten: string, km: float}>
     */
    private function cuaHangDuHang(DonHang $don, ?int $chi = null): array
    {
        [$viDo, $kinhDo] = $don->vi_do_giao !== null && $don->kinh_do_giao !== null
            ? [$don->vi_do_giao, $don->kinh_do_giao]
            : [$don->donVi->latitude, $don->donVi->longitude];
        if ($viDo === null || $kinhDo === null) {
            return [];
        }

        $can = $this->soLuongCanDung($don);
        $ton = $chi === null
            ? DB::table('ton_kho')->whereIn('bien_the_id', $can->keys())->get(['don_vi_id', 'bien_the_id', 'so_luong'])->groupBy('don_vi_id')
            : collect([$chi => $this->kho->khoa($chi, $can->keys())->values()]);
        $du = $ton->filter(function (Collection $dong) use ($can): bool {
            $con = $dong->pluck('so_luong', 'bien_the_id');

            return $can->every(fn (int $soLuong, int $bienThe): bool => (int) ($con[$bienThe] ?? 0) >= $soLuong);
        })->keys();

        return array_values(OrgUnit::query()
            ->where('type', OrgUnitType::Store)
            ->where('is_active', true)
            ->whereKeyNot($don->don_vi_id)
            ->whereKey($du)
            ->toBase()
            ->get(['id', 'name', 'latitude', 'longitude'])
            ->map(fn (\stdClass $c): array => ['id' => (int) $c->id, 'ten' => (string) $c->name, 'km' => DanhMucWeb::kmGiua((float) $viDo, (float) $kinhDo, $c)])
            ->filter(fn (array $c): bool => $c['km'] !== null && $c['km'] < DanhMucWeb::BAN_KINH_GIAO)
            ->sortBy('km')
            ->all());
    }

    /** Kiem du hang roi tru ton, ghi so kho va gia von luc giao vao dong don. */
    private function truTon(DonHang $don, User $nguoi): void
    {
        $can = $this->soLuongCanDung($don);
        $ton = $this->kho->khoa($don->don_vi_id, $can->keys());

        $thieu = [];
        foreach ($can as $bienThe => $soLuong) {
            $con = (int) ($ton->get($bienThe)->so_luong ?? 0);
            if ($con < $soLuong) {
                $thieu[] = $don->chiTiet->firstWhere('bien_the_id', $bienThe)?->ten_hang." (cần {$soLuong}, còn {$con})";
            }
        }
        if ($thieu !== []) {
            $this->tuChoi('Không đủ hàng trong kho: '.implode('; ', $thieu).'.');
        }

        $dong = $can->map(fn (int $soLuong): array => ['so_luong' => -$soLuong])->all();

        foreach ($this->kho->ghi($don->don_vi_id, $dong, 'don_hang', $don->id, $nguoi) as $bienThe => $giaVon) {
            ChiTietDonHang::query()->where(['don_hang_id' => $don->id, 'bien_the_id' => $bienThe])->update(['gia_von' => $giaVon]);
        }
    }

    /** Cong lai ton theo gia von da xuat. */
    private function nhapLai(DonHang $don, User $nguoi): void
    {
        $dong = $this->soLuongCanDung($don)->map(fn (int $soLuong, int $bienThe): array => [
            'so_luong' => $soLuong,
            'gia_von' => (int) $don->chiTiet->firstWhere('bien_the_id', $bienThe)?->gia_von,
        ])->all();

        $this->kho->ghi($don->don_vi_id, $dong, 'don_hang', $don->id, $nguoi);
    }

    /**
     * Hang bao hanh nam nhieu dong nen cong theo bien the.
     *
     * @return Collection<int, int>
     */
    private function soLuongCanDung(DonHang $don): Collection
    {
        return $don->chiTiet->groupBy('bien_the_id')
            ->map(fn (Collection $dong): int => (int) $dong->sum('so_luong'));
    }

    /**
     * Chi nhan se-ri cho dong hang bao hanh cua chinh don nay.
     *
     * @param  array<int, string|null>  $seri
     */
    private function ghiSeri(DonHang $don, array $seri): void
    {
        foreach ($don->dongNhapSeri() as $dong) {
            if (! array_key_exists($dong->id, $seri)) {
                continue;
            }
            $so = trim((string) $seri[$dong->id]);
            if (mb_strlen($so) > 100) {
                $this->tuChoi('Số sê-ri dài tối đa 100 ký tự.');
            }
            $dong->forceFill(['so_seri' => $so === '' ? null : $so])->save();
        }
    }

    private function ghiBaoHanh(DonHang $don): void
    {
        $ngay = now(self::GIO)->startOfDay();

        foreach ($don->chiTiet->loadMissing('bienThe.sanPham') as $dong) {
            if ($dong->soThangBaoHanh() === 0) {
                continue;
            }
            if ($don->khach_hang_id === null) {
                $this->tuChoi('Đơn có hàng bảo hành phải gắn số điện thoại khách.');
            }
            // addMonthsNoOverflow: 31/01 cong 1 thang ra cuoi thang 2.
            $dong->forceFill(['bao_hanh_den' => $ngay->addMonthsNoOverflow($dong->soThangBaoHanh())->toDateString()])->save();
        }
    }

    private function boThuTien(DonHang $don): void
    {
        DB::table('thanh_toan')
            ->where(['don_hang_id' => $don->id, 'trang_thai' => 'cho_thanh_toan'])
            ->update(['trang_thai' => 'that_bai', 'updated_at' => now()]);
    }

    private function lyDo(string $lyDo): string
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 255) {
            $this->tuChoi('Nhập lý do, tối đa 255 ký tự.', 'ly_do');
        }

        return $lyDo;
    }

    private function tuChoi(string $thongBao, string $o = 'don'): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
