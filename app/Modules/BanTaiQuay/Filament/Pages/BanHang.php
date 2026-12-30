<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Concerns\ThuTien;
use App\Modules\BanTaiQuay\Models\YeuCauGiamGia;
use App\Modules\BanTaiQuay\Support\GhepQuet;
use App\Modules\BanTaiQuay\Support\GioQuay;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use BackedEnum;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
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
        $this->datSoLuong($bienThe, fn (int $cu): int => $cu + 1);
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
            $this->datSoLuong($bienThe, fn (int $cu): int => max(1, $cu - 1));
        }
    }

    /** @return int so luong dang o trong gio, de o nhap hien lai khi so go vao bi tu choi */
    public function doiSoLuong(int $bienThe, mixed $so): int
    {
        if (isset($this->gio()[$bienThe])) {
            $this->datSoLuong($bienThe, fn (): mixed => $so);
        }

        return $this->gio()[$bienThe] ?? 0;
    }

    public function xoa(int $bienThe): void
    {
        GioQuay::sua($this->khoaGio(), function (array $gio) use ($bienThe): array {
            unset($gio[$bienThe]);

            return $gio;
        });
        $this->ketQua = null;
    }

    /** Hien ma QR de nhan vien khac cung cua hang quet hang vao gio nay bang dien thoai. */
    public function batGhep(): void
    {
        GhepQuet::tao(self::nguoi(), app(CaLamViec::class)->cuaHangDangLam(self::nguoi()), $this->khoaGio());
    }

    public function ngungGhep(): void
    {
        GhepQuet::ngung($this->khoaGio());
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
                GioQuay::sua($this->khoaGio(), fn (): array => []);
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
        $boMa = [];

        foreach ($doc['dong'] as $dong) {
            if (! $dong['con_ban']) {
                $daBo[] = $dong['ten'] !== '' ? $dong['ten'] : 'một mặt hàng đã xóa';
                $boMa[$dong['bien_the_id']] = true;
            }
        }
        if ($daBo !== []) {
            // Chi bo dong da het ban, giu mon dien thoai vua them trong luc doc.
            $gio = GioQuay::sua($this->khoaGio(), fn (array $g): array => array_diff_key($g, $boMa));
            $doc = HangTaiQuay::gio(self::nguoi(), $gio);
        }
        $maGhep = GhepQuet::dangDung($this->khoaGio());

        return [
            'cuaHang' => $cuaHang,
            'tienTe' => OrgUnit::tienTeCua($cuaHang->id),
            'ca' => app(CaLamViec::class)->dangMo(self::nguoi()),
            'gio' => $doc,
            'nguoiBanDuoc' => $this->nguoiBanDuoc($cuaHang->id),
            ...$this->giamGiaHien($doc['tong']),
            'daBo' => $daBo,
            'timThay' => HangTaiQuay::timTen(self::nguoi(), $this->tuKhoa),
            'nguoiQuet' => GioQuay::nguoiQuet($this->khoaGio()),
            'ghep' => $maGhep === null ? null : [
                'url' => $url = QuetHo::getUrl(['ma' => $maGhep]),
                'qr' => (new QRCode(new QROptions(['eccLevel' => EccLevel::M])))->render($url),
            ],
        ];
    }

    /** @param callable(int): mixed $so */
    private function datSoLuong(int $bienThe, callable $so): void
    {
        $this->ketQua = GioQuay::dat(self::nguoi(), $this->khoaGio(), $bienThe, $so);
        if ($this->ketQua['ok']) {
            $this->donVuaBan = null;
        }
    }

    private function bao(bool $ok, string $cau): void
    {
        $this->ketQua = ['ok' => $ok, 'cau' => $cau];
    }

    /** @return array<int, int> */
    private function gio(): array
    {
        return GioQuay::doc($this->khoaGio());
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
