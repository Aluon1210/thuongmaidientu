<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Support\HoaDon;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\TraCuuHoaDon;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use UnitEnum;

/**
 * Man hinh doi, tra hang (the QUAY-10). Moi luat nam o TraHang.
 * Tu khoa khong len dia chi trang vi co the la so dien thoai khach.
 */
class DoiTraHang extends Page
{
    protected static ?string $slug = 'doi-tra-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Đổi, trả hàng';

    protected static ?string $title = 'Đổi, trả hàng';

    protected string $view = 'filament.pages.doi-tra-hang';

    public string $tuKhoa = '';

    /** @var list<int> */
    #[Locked]
    public array $timThay = [];

    #[Locked]
    public ?int $don = null;

    /** @var array<int, string|int|null> [dong_goc_id => so luong tra] */
    public array $so = [];

    public string $lyDo = '';

    /** Chi dung cho don web da chuyen khoan truoc. */
    public string $hoanBang = 'chuyen_khoan';

    #[Locked]
    public string $thongBao = '';

    #[Locked]
    public string $daTra = '';

    public static function canAccess(): bool
    {
        $nguoi = Auth::user();

        // Tim don qua TraCuuHoaDon nen can ca hai quyen.
        return $nguoi?->can(CaLamViec::QUYEN) === true && $nguoi->can(TraCuuHoaDon::QUYEN);
    }

    public function tim(): void
    {
        $this->reset('timThay', 'don', 'so', 'lyDo', 'hoanBang', 'thongBao', 'daTra');

        $ma = array_column(TraCuuHoaDon::tim(self::nguoi(), $this->tuKhoa)['don'], 'ma');
        $id = array_map(HoaDon::id(...), $ma);

        // Loc truoc cho do bam nham; TraHang kiem lai moi dieu kien.
        $this->timThay = array_values(DonHang::query()->whereKey($id)
            ->where('don_vi_id', self::nguoi()->activeUnit()?->id)
            ->where('hoan_thanh_luc', '>=', now('Asia/Ho_Chi_Minh')->startOfDay()->subDays(TraHang::SO_NGAY)->utc())
            ->orderByDesc('id')->pluck('id')->map(intval(...))->all());

        if ($this->timThay === []) {
            $this->thongBao = 'Không có đơn nào trả được: kiểm tra mã hoặc số điện thoại. Chỉ trả đơn mua tại cửa hàng này, hoặc đơn web cửa hàng này đã giao, trong '.TraHang::SO_NGAY.' ngày.';
        }
    }

    public function chon(int $don): void
    {
        $this->reset('so', 'lyDo', 'hoanBang', 'thongBao');
        $this->don = in_array($don, $this->timThay, true) ? $don : null;
    }

    public function traHangAction(): Action
    {
        return Action::make('traHang')
            ->label('Trả hàng và hoàn tiền')
            ->size(Size::Large)
            ->requiresConfirmation()
            ->modalHeading('Trả hàng?')
            ->modalDescription(function (): string {
                $xem = $this->xemTruoc();

                if (is_string($xem)) {
                    return $xem;
                }
                $cho = match (true) {
                    ! $xem['chon_cach'] || $xem['hoan'] === 0 => '',
                    $this->hoanBang === 'tien_mat' => ' (chờ quản lý duyệt, chưa đưa tiền)',
                    default => ' (chờ người duyệt chuyển, không đưa tiền mặt)',
                };

                return 'Hàng trở về kho. Trả lại khách: '.self::cachHoan($xem['khoan'], $this->tienTe()).$cho.'. Không hoàn tác được.';
            })
            ->modalSubmitActionLabel('Xác nhận trả')
            ->modalCancelActionLabel('Không trả')
            // TraHang tu mo giao dich.
            ->databaseTransaction(false)
            ->action(function (): void {
                try {
                    $tra = app(TraHang::class)->tra(self::nguoi(), (int) $this->don, $this->so, $this->lyDo, $this->hoanBang);
                } catch (ValidationException|AuthorizationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->send();

                    return;
                }
                $dong = DB::table('thanh_toan')->where('don_hang_id', $tra->id)->orderBy('id')->get();
                $khoan = array_values($dong->map(fn (\stdClass $k): array => [(string) $k->hinh_thuc, -(int) $k->so_tien])->all());
                $this->reset('tuKhoa', 'timThay', 'don', 'so', 'lyDo', 'hoanBang', 'thongBao');
                $cho = $dong->firstWhere('trang_thai', 'cho_thanh_toan')?->hinh_thuc;
                $this->daTra = 'Đã trả '.$tra->ma().'. '.match ($cho) {
                    'tien_mat' => 'Chưa đưa tiền: chờ quản lý duyệt ở mục Hoàn tiền mặt: ',
                    'chuyen_khoan' => 'Chờ người duyệt chuyển khoản lại khách (mục Cần hoàn tiền): ',
                    default => 'Trả lại khách: ',
                }.self::cachHoan($khoan, $this->tienTe()).'.';
                Notification::make()->success()->title($this->daTra)->send();
            });
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $data = ['danhSach' => DonHang::query()->with('chiTiet')->whereKey($this->timThay)->orderByDesc('id')->get(), 'dong' => [], 'xem' => null, 'chonCach' => false];
        if ($this->don === null) {
            return $data;
        }

        try {
            $goc = app(TraHang::class)->xem(self::nguoi(), $this->don);
            $data = ['dong' => $goc['dong'], 'chonCach' => $goc['chon_cach']] + $data;
        } catch (ValidationException|AuthorizationException $loi) {
            return ['xem' => $loi->getMessage()] + $data;
        }

        return ['xem' => $this->xemTruoc()] + $data;
    }

    /** @return array{hoan: int, khoan: list<array{string, int}>, chon_cach: bool}|string chuoi la cau bao loi */
    private function xemTruoc(): array|string
    {
        try {
            return app(TraHang::class)->xem(self::nguoi(), (int) $this->don, $this->so, $this->hoanBang);
        } catch (ValidationException|AuthorizationException $loi) {
            return $loi->getMessage();
        }
    }

    /** Chi tra don cua cua hang dang lam. */
    public function tienTe(): string
    {
        return OrgUnit::tienTeCua(self::nguoi()->activeUnit()?->id);
    }

    /** @param list<array{string, int}> $khoan */
    public static function cachHoan(array $khoan, string $tienTe): string
    {
        return $khoan === [] ? TienIch::tien(0, $tienTe) : implode(' · ', array_map(
            fn (array $k): string => (GhiThanhToan::TAI_QUAY[$k[0]] ?? $k[0]).' '.TienIch::tien($k[1], $tienTe), $khoan,
        ));
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
