<?php

namespace App\Modules\DonTrucTuyen\Actions;

use App\Actions\GhiKho;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Notifications\ThuChuyenCuaHang;
use App\Modules\DonTrucTuyen\Notifications\ThuTinhTrangDon;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\GuiThu;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

/**
 * Cua hang xu ly don truc tuyen (thiet ke: man-hinh-don-truc-tuyen).
 * cho_xac_nhan -> dang_giao (tru ton) -> hoan_thanh (thu tien, bao hanh) hoac giao_that_bai (nhap lai);
 * cho_xac_nhan -> da_huy (cua hang hoac chinh khach dat). Moi ham khoa dong don va kiem tra lai trang thai, quyen, pham vi.
 * Khi con cho_xac_nhan, don chuyen duoc sang cua hang khac con du hang (the WEB-04),
 * hoac cua hang tu choi nhan de don tu sang cua hang gan ke tiep (the WEB-12).
 */
class XuLyDonHang
{
    public const QUYEN = 'XuLy:DonHang';

    /** Ly do khach chon khi tu huy; duoc de trong. */
    public const LY_DO_KHACH = ['Đặt nhầm món hoặc số lượng', 'Muốn đổi địa chỉ hoặc người nhận', 'Không muốn mua nữa'];

    public function __construct(private GhiKho $kho, private KhoCuaDon $khoDon, private GhiThanhToan $thanhToan) {}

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

            $this->khoDon->truTon($don, $nguoi);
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
            $this->khoDon->ghiBaoHanh($don);

            $this->thanhToan->daThuHo($don->id, $don->nguoi_giao_id, DB::table('ca_lam')
                // Chua co man hinh ca nen thuong de trong.
                ->where(['thu_ngan_id' => $don->nguoi_giao_id, 'don_vi_id' => $don->don_vi_id])
                ->whereNull('dong_luc')
                ->orderByDesc('mo_luc')
                // Khoa: ca dang dong thi cho, roi khong gan tien vao ca da chot so du kien.
                ->lockForUpdate()
                ->value('id'));

            $don->forceFill(['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()])->save();
            DonHoanThanh::dispatch($don->id);
        });
    }

    /**
     * Bam khi hang da mang ve cua hang.
     */
    public function giaoThatBai(DonHang $don, User $nguoi, string $lyDo): void
    {
        $lyDo = $this->lyDo($lyDo);
        $this->thucHien($don, $nguoi, 'dang_giao', 'giao_that_bai', 'Giao không thành', function (DonHang $don) use ($nguoi, $lyDo): void {
            $this->khoDon->nhapLai($don, $nguoi);
            $this->thanhToan->boChoThu($don->id);
            $this->thanhToan->canHoan($don->id);
            $don->forceFill(['trang_thai' => 'giao_that_bai', 'ly_do_huy' => $lyDo]);
        });
    }

    public function huy(DonHang $don, User $nguoi, string $lyDo): void
    {
        $this->thucHien($don, $nguoi, 'cho_xac_nhan', 'huy', 'Hủy đơn', $this->ghiHuy($nguoi, $this->lyDo($lyDo)));
    }

    /**
     * Cua hang nhan duoc don: dang nhan don web, du moi mon, trong ban kinh giao, tru cua hang dang giu; gan khach truoc.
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
                $this->tuChoi('Cửa hàng này không nhận được đơn: không còn đủ hàng, ngoài vùng giao, chưa nhận đơn trực tuyến hoặc đã ngừng hoạt động.', 'don_vi_id');
            }
            $don->forceFill(['don_vi_id' => $donViMoi]);
        }, khoaThem: [$donViMoi]);

        // Don da chuyen: loi thong bao chi ghi nhat ky.
        rescue(fn () => self::baoCuaHang($don->refresh(), 'Đơn chuyển đến'));
    }

    /**
     * Cua hang khong nhan don: don sang cua hang gan khach nhat con du hang va chua tu choi; het thi huy (the WEB-12).
     * $don la don nhu nguoi bam dang thay: da sang cua hang khac thi khong lam gi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tuChoiNhan(DonHang $don, User $nguoi, string $lyDo): void
    {
        $lyDo = $this->lyDo($lyDo);
        // Doc truoc giao dich de biet phai khoa ton nhung cua hang nao; trong giao dich chi chon trong so nay.
        $ung = array_column($this->cuaHangDuHang(DonHang::query()->findOrFail($don->id)), 'id');
        $noiMoi = null;

        $this->thucHien($don, $nguoi, 'cho_xac_nhan', 'tu_choi_nhan', 'Cửa hàng từ chối đơn', function (DonHang $don) use ($nguoi, $lyDo, $ung, &$noiMoi): array {
            $them = ['old' => ['don_vi_id' => (int) $don->don_vi_id, 'cua_hang' => $don->donVi->name], 'attributes' => ['ly_do' => $lyDo]];
            $noiMoi = array_find($this->cuaHangDuHang($don), fn (array $c): bool => in_array($c['id'], $ung, true));
            if ($noiMoi === null) {
                $this->ghiHuy($nguoi, 'Không cửa hàng nào nhận được đơn')($don);
            } else {
                $don->forceFill(['don_vi_id' => $noiMoi['id']]);
            }

            return $them;
        }, khoaThem: $ung);

        // Don bi huy: thucHien da gui thu "Da huy don".
        if ($noiMoi === null) {
            return;
        }

        // Don da chuyen: loi thong bao chi ghi nhat ky.
        rescue(function () use ($don, $noiMoi): void {
            $moi = DonHang::query()->findOrFail($don->id);
            rescue(fn () => self::baoCuaHang($moi, 'Đơn chuyển đến'));
            GuiThu::choCuaHang($noiMoi['id'], self::QUYEN, new ThuChuyenCuaHang($moi->id, $noiMoi['ten'], null, choCuaHang: true));
            // Don cu khong co toa do giao: so km do tu cua hang cu, khong phai tu khach.
            $km = $moi->vi_do_giao === null ? null : $noiMoi['km'];
            GuiThu::toi(User::query()->whereKey($moi->nguoi_tao_id)->get(), new ThuChuyenCuaHang($moi->id, $noiMoi['ten'], $km));
        });
    }

    /**
     * Cac lan cua hang tu choi don nay, cu truoc.
     *
     * @return Collection<int, Activity>
     */
    public static function lanTuChoi(DonHang $don): Collection
    {
        return Activity::query()
            ->where(['subject_type' => $don->getMorphClass(), 'subject_id' => $don->id, 'event' => 'tu_choi_nhan'])
            ->orderBy('id')
            ->get()
            ->toBase();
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
            ->body($don->donVi->name.' · '.TienIch::tien($don->tong_tien, OrgUnit::tienTeCua($don->don_vi_id)))
            // Ma don trong du lieu de danh dau da doc dung thong bao khi don da co nguoi nhan.
            ->viewData(['don_hang_id' => $don->id])
            ->actions([Action::make('xem')->label('Xem đơn')->url(DonHangResource::getUrl('view', ['record' => $don->id], panel: 'admin'))->markAsRead()])
            ->toDatabase());
    }

    /**
     * @return Closure(DonHang): void
     */
    private function ghiHuy(User $nguoi, string $lyDo): Closure
    {
        return function (DonHang $don) use ($nguoi, $lyDo): void {
            $this->thanhToan->boChoThu($don->id);
            $this->thanhToan->canHoan($don->id);
            $don->forceFill(['trang_thai' => 'da_huy', 'ly_do_huy' => $lyDo, 'huy_luc' => now(), 'nguoi_huy_id' => $nguoi->id]);
        };
    }

    /**
     * @param  Closure(DonHang): mixed  $ghi  tra mang {old, attributes} neu can ghi them vao nhat ky
     * @param  (Closure(DonHang): bool)|null  $duocLam  Bo trong: nhan vien co quyen va pham vi tren cua hang cua don.
     * @param  list<int>  $khoaThem  cua hang co the nhan don: khoa ton cung cua hang dang giu
     */
    private function thucHien(DonHang $don, User $nguoi, string $tu, string $suKien, string $moTa, Closure $ghi, ?Closure $duocLam = null, array $khoaThem = []): void
    {
        // Nhan vien bam tren man hinh cu: don da sang cua hang khac thi khong lam gi. Khach huy thi van duoc.
        $noiDaThay = $duocLam === null ? (int) $don->don_vi_id : null;
        $duocLam ??= fn (DonHang $don): bool => $this->duocXuLy($nguoi, $don);

        $moi = DB::transaction(function () use ($don, $nguoi, $tu, $suKien, $moTa, $ghi, $duocLam, $khoaThem, $noiDaThay): string {
            $khoa = DonHang::query()->lockForUpdate()->findOrFail($don->id);
            // Khoa ton truoc moi lan doc thuong: MariaDB 11.8 chup du lieu o lan doc thuong dau tien, khoa sau do
            // mot dong nguoi khac vua sua thi bao loi 1020, dong nguoi bam cung luc thi het luot thu lai.
            // Chuyen don khoa ton cac cua hang theo thu tu id: hai don chuyen nguoc chieu khong khoa cheo nhau.
            $bienThe = ChiTietDonHang::query()->where('don_hang_id', $khoa->id)->lockForUpdate()->pluck('bien_the_id');
            $noiKhoa = array_unique([(int) $khoa->don_vi_id, ...$khoaThem]);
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
            $them = $ghi($khoa);
            $khoa->save();

            $cu = ['trang_thai' => $tu];
            $moi = ['trang_thai' => $khoa->trang_thai];
            if ((int) $khoa->don_vi_id !== $noiCu) {
                $ten = OrgUnit::query()->whereKey([$noiCu, $khoa->don_vi_id])->pluck('name', 'id');
                $cu += ['don_vi_id' => $noiCu, 'cua_hang' => $ten[$noiCu] ?? null];
                $moi += ['don_vi_id' => (int) $khoa->don_vi_id, 'cua_hang' => $ten[$khoa->don_vi_id] ?? null];
            }

            if (is_array($them)) {
                $cu = array_merge($cu, $them['old']);
                $moi = array_merge($moi, $them['attributes']);
            }

            activity()
                ->performedOn($khoa)
                ->causedBy($nguoi)
                ->event($suKien)
                ->withProperties(['old' => $cu, 'attributes' => $moi])
                ->log($moTa);

            return $khoa->trang_thai;
            // Hai don tru cung dong ton mot luc: MariaDB bao loi 1020 cho nguoi sau, thu lai la doc duoc ton moi.
        }, 5);

        // Trang thai hoac cua hang doi thi so dang giu doi.
        DanhMucWeb::xoaDem();

        // Don het cho nhan thi chuong "Don moi" cua don do xong. Lam truoc khi nguoi goi gui "Khach huy don".
        if ($tu === 'cho_xac_nhan' && $moi !== $tu) {
            rescue(fn () => DatabaseNotification::query()
                ->whereNull('read_at')
                ->where('data->viewData->don_hang_id', $don->id)
                ->update(['read_at' => now()]));
        }

        // Ngoai giao dich: giao dich thu lai may lan thi van mot thu. Chuyen cua hang khong doi trang thai nen khong gui.
        if ($moi !== $tu) {
            ThuTinhTrangDon::gui($don->id, $moi);
        }
    }

    private function duocXuLy(User $nguoi, DonHang $don): bool
    {
        return $nguoi->can(self::QUYEN) && $nguoi->canAccessUnit($don->donVi);
    }

    /**
     * Cua hang cung nuoc voi don, du hang va trong ban kinh giao.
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

        $can = $this->khoDon->soLuongCanDung($don);
        $ton = $chi === null
            ? DB::table('ton_kho')->whereIn('bien_the_id', $can->keys())->get(['don_vi_id', 'bien_the_id', 'so_luong'])->groupBy('don_vi_id')
            : collect([$chi => $this->kho->khoa($chi, $can->keys())->values()]);
        $daTuChoi = self::lanTuChoi($don)->map(fn (Activity $a): int => (int) ($a->properties['old']['don_vi_id'] ?? 0))->all();
        $giu = GiuHang::theo($ton->keys()->all(), $can->keys());
        $du = $ton->filter(function (Collection $dong, int $donVi) use ($can, $giu): bool {
            $con = $dong->pluck('so_luong', 'bien_the_id');

            return $can->every(fn (int $soLuong, int $bienThe): bool => (int) ($con[$bienThe] ?? 0) - ($giu[$donVi][$bienThe] ?? 0) >= $soLuong);
        })->keys();

        $banKinh = DanhMucWeb::banKinhGiao();

        return array_values(OrgUnit::query()
            ->nhanDonWeb()
            // Don khong sang nuoc khac: gia va tien te cua don la cua nuoc dang giu don.
            ->where('quoc_gia_id', $don->donVi->quoc_gia_id)
            ->whereKey($du)
            // Da tu choi thi khong bao gio nhan lai don nay, ke ca chuyen tay.
            ->whereKeyNot([$don->don_vi_id, ...$daTuChoi])
            ->toBase()
            ->get(['id', 'name', 'latitude', 'longitude'])
            ->map(fn (\stdClass $c): array => ['id' => (int) $c->id, 'ten' => (string) $c->name, 'km' => TienIch::kmGiua((float) $viDo, (float) $kinhDo, $c)])
            ->filter(fn (array $c): bool => $c['km'] !== null && $c['km'] < $banKinh)
            ->sortBy('km')
            ->all());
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
