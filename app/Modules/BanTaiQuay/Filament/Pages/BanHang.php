<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Concerns\ThuTien;
use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use UnitEnum;

/**
 * Man hinh ban tai quay (QUAY-02): quet, tim ten, gio. Gio chi gom ma bien the => so luong, theo phien dang nhap,
 * nguoi va cua hang; gia, ten, so con do may chu doc lai moi lan ve. Thu tien: trait ThuTien.
 */
class BanHang extends Page
{
    use ThuTien;

    protected static ?string $slug = 'ban-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?int $navigationSort = -2;

    protected static ?string $navigationLabel = 'Bán hàng';

    protected static ?string $title = 'Bán hàng';

    protected string $view = 'filament.pages.ban-hang';

    public string $tuKhoa = '';

    /** @var array{ok: bool, cau: string}|null ket qua lan quet hoac doi so luong gan nhat */
    #[Locked]
    public ?array $ketQua = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->can(CaLamViec::QUYEN) === true;
    }

    public function quet(string $ma): void
    {
        $kq = HangTaiQuay::quet(self::nguoi(), $ma);

        if ($kq['hang'] === null) {
            $this->bao(false, 'Chưa thêm · '.$kq['loi']);

            return;
        }

        $this->tang($kq['hang']['bien_the_id']);
    }

    /** Them mot cai: quet, chon trong ket qua tim ten va nut cong dung chung. */
    public function tang(int $bienThe): void
    {
        $this->datSoLuong($bienThe, ($this->gio()[$bienThe] ?? 0) + 1);
    }

    public function chon(int $bienThe): void
    {
        $this->tang($bienThe);

        if ($this->ketQua['ok'] ?? false) {
            $this->tuKhoa = '';
        }
    }

    public function giam(int $bienThe): void
    {
        $so = $this->gio()[$bienThe] ?? 0;

        if ($so > 1) {
            $this->datSoLuong($bienThe, $so - 1);
        }
    }

    /** @return int so luong dang o trong gio, de o nhap hien lai khi so go vao bi tu choi */
    public function doiSoLuong(int $bienThe, mixed $so): int
    {
        if (isset($this->gio()[$bienThe])) {
            $this->datSoLuong($bienThe, $so);
        }

        return $this->gio()[$bienThe] ?? 0;
    }

    public function xoa(int $bienThe): void
    {
        $gio = $this->gio();
        unset($gio[$bienThe]);
        $this->luuGio($gio);
        $this->ketQua = null;
    }

    public function xoaGioAction(): Action
    {
        return Action::make('xoaGio')
            ->label('Xóa cả giỏ')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading('Xóa cả giỏ?')
            ->modalDescription('Mọi mặt hàng đã quét sẽ bị bỏ.')
            ->action(function (): void {
                $this->luuGio([]);
                YeuCauGiamGia::huyCua(self::nguoi()->id, app(CaLamViec::class)->cuaHangDangLam(self::nguoi())->id);
                $this->reset('giamGia', 'kieuGiam', 'lyDoGiam');
                $this->ketQua = null;
            });
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        try {
            $cuaHang = app(CaLamViec::class)->cuaHangDangLam(self::nguoi());
        } catch (AuthorizationException $loi) {
            return ['cuaHang' => null, 'lyDo' => $loi->getMessage()];
        }

        $gio = $this->gio();
        $doc = HangTaiQuay::gio(self::nguoi(), $gio);
        $daBo = [];

        foreach ($doc['dong'] as $dong) {
            if (! $dong['con_ban']) {
                $daBo[] = $dong['ten'] !== '' ? $dong['ten'] : 'một mặt hàng đã xóa';
                unset($gio[$dong['bien_the_id']]);
            }
        }
        if ($daBo !== []) {
            $this->luuGio($gio);
            $doc = HangTaiQuay::gio(self::nguoi(), $gio);
        }

        return [
            'cuaHang' => $cuaHang,
            'ca' => app(CaLamViec::class)->dangMo(self::nguoi()),
            'gio' => $doc,
            'nguoiBanDuoc' => $this->nguoiBanDuoc($cuaHang->id),
            ...$this->giamGiaHien($doc['tong']),
            'daBo' => $daBo,
            'timThay' => HangTaiQuay::timTen(self::nguoi(), $this->tuKhoa),
        ];
    }

    /** Ghi so luong moi neu ban duoc. Giam thi luon duoc, de sua gio khi so con da it di. */
    private function datSoLuong(int $bienThe, mixed $so): void
    {
        $gio = $this->gio();
        $cu = $gio[$bienThe] ?? 0;

        if ($cu === 0 && count($gio) >= HangTaiQuay::TOI_DA_DONG) {
            $this->bao(false, 'Chưa thêm · Một đơn tối đa '.HangTaiQuay::TOI_DA_DONG.' mặt hàng.');

            return;
        }

        $dong = HangTaiQuay::gio(self::nguoi(), [$bienThe => $so])['dong'][0];
        $moi = $dong['so_luong'];
        // so_luong = 0 la go sai; con lai thi loi chi chan khi tang (hoac hang khong con ban).
        if ($dong['loi'] !== null && ($moi === 0 || $moi > $cu || ! $dong['con_ban'])) {
            $this->bao(false, ($cu === 0 ? 'Chưa thêm' : 'Chưa đổi').' · '.$dong['loi']);

            return;
        }

        $gio[$bienThe] = $moi;
        $this->luuGio($gio);
        $this->donVuaBan = null;
        $this->bao(true, ($moi > $cu ? 'Đã thêm' : 'Đã đổi')." · {$dong['ten']}: {$moi} trong giỏ.");
    }

    private function bao(bool $ok, string $cau): void
    {
        $this->ketQua = ['ok' => $ok, 'cau' => $cau];
    }

    /** @return array<int, int> */
    private function gio(): array
    {
        return Cache::get($this->khoaGio(), []);
    }

    /** @param array<int, int> $gio */
    private function luuGio(array $gio): void
    {
        Cache::put($this->khoaGio(), $gio, now()->addDay());
    }

    /** Bo dem chu khong phai phien: moi yeu cau (ca chuong tu hoi lai) ghi de ca phien bang ban no doc, se lam mat mon vua quet. */
    private function khoaGio(): string
    {
        return 'gio_quay.'.session()->getId().'.'.self::nguoi()->id.'.'.app(CaLamViec::class)->cuaHangDangLam(self::nguoi())->id;
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
