<?php

namespace App\Modules\Nen\Filament\Pages;

use App\Modules\Nen\Actions\ChanIp;
use App\Modules\Nen\Models\LenhChanIp;
use App\Modules\Nen\Models\LuotTruyCap;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Throwable;
use UnitEnum;

/**
 * Giam sat truy cap toan he thong (VH-11). Chi chu doanh nghiep, khong chia theo don vi.
 */
class GiamSatTruyCap extends Page
{
    use WithPagination;

    public const GIO = 'Asia/Ho_Chi_Minh';

    /** khoang => [nhan, giay moi cot, so cot, so ky tu cua thoi_diem de gom: 16 = phut, 13 = gio]. */
    public const KHOANG = [
        '1h' => ['1 giờ qua', 300, 12, 16],
        '24h' => ['24 giờ qua', 3600, 24, 13],
        '7d' => ['7 ngày qua', 21600, 28, 13],
    ];

    public const NHOM = ['2xx' => 'Thành công (2xx)', '3xx' => 'Chuyển hướng (3xx)', '4xx' => 'Lỗi phía khách (4xx)', '5xx' => 'Lỗi máy chủ (5xx)', 'chan' => 'Bị chặn'];

    public const XEP = ['luot' => 'Nhiều lượt nhất', 'loi' => 'Nhiều lỗi nhất', 'cham' => 'Chậm nhất'];

    public const TAB = ['duong_dan' => 'Đường dẫn', 'ip' => 'Địa chỉ IP', 'luot' => 'Yêu cầu gần nhất', 'lich_su' => 'Lịch sử chặn'];

    protected static ?string $slug = 'giam-sat-truy-cap';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static ?string $navigationLabel = 'Giám sát truy cập';

    protected static ?string $title = 'Giám sát truy cập';

    protected string $view = 'filament.pages.giam-sat-truy-cap';

    #[Url]
    public string $khoang = '24h';

    #[Url]
    public string $nhom = '';

    #[Url(as: 'phuong-thuc')]
    public string $phuongThuc = '';

    #[Url(as: 'duong-dan')]
    public string $duongDan = '';

    #[Url]
    public string $ip = '';

    #[Url]
    public string $xep = 'luot';

    #[Url]
    public string $tab = 'duong_dan';

    /** Thoi diem bat dau cua cot dang chon tren bieu do, 0 = ca khoang. */
    public int $cot = 0;

    /** Moc ket thuc chung cho moi khoi, chi doi khi bam Lam moi hoac doi khoang. */
    #[Locked]
    public int $moc = 0;

    public static function canAccess(): bool
    {
        $nguoi = Auth::user();

        return $nguoi instanceof User && $nguoi->isOwner();
    }

    /** Chay o moi yeu cau Livewire, ca luc doc lan luc bam nut. */
    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function mount(): void
    {
        $this->moc = now()->getTimestamp();
        $this->chuan();
    }

    public function updated(string $o): void
    {
        if ($o === 'khoang') {
            $this->moc = now()->getTimestamp();
            $this->cot = 0;
        }
        $this->chuan();
        $this->resetPage();
    }

    public function lamMoi(): void
    {
        $this->moc = now()->getTimestamp();
        $this->cot = 0;
        $this->resetPage();
    }

    public function datLai(): void
    {
        $this->reset('nhom', 'phuongThuc', 'duongDan', 'ip', 'cot');
        $this->resetPage();
    }

    public function chonCot(int $cot): void
    {
        $this->cot = $this->cot === $cot ? 0 : $cot;
        $this->resetPage();
    }

    public function chonDuongDan(string $phuongThuc, string $duongDan): void
    {
        [$this->phuongThuc, $this->duongDan, $this->tab] = [$phuongThuc, $duongDan, 'ip'];
        $this->resetPage();
    }

    public function chonIp(string $ip): void
    {
        [$this->ip, $this->tab] = [$ip, 'luot'];
        $this->resetPage();
    }

    public function capNhatLuc(): string
    {
        return CarbonImmutable::createFromTimestamp($this->moc, self::GIO)->format('H:i:s d/m/Y');
    }

    /**
     * Moi so lieu cua trang lay mot lan; loi thi tra null de trang bao va cho thu lai.
     *
     * @return array{mau: array<int, string>, the: array{tong: int, so_ip: int, loi: int, bi_chan: int}, cot: array<int, array{nhan: string, luot: int, loi: int}>, dangChan: array<int, string>, dong: mixed}|null
     */
    public function duLieu(): ?array
    {
        try {
            return [
                'mau' => $this->dsMau(),
                'the' => $this->the(),
                'cot' => $this->bieuDo(),
                'dangChan' => $this->dangChan(),
                'dong' => match ($this->tab) {
                    'ip' => $this->dsIp(),
                    'luot' => $this->dsLuot(),
                    'lich_su' => $this->lichSu(),
                    default => $this->dsDuongDan(),
                },
            ];
        } catch (Throwable $loi) {
            report($loi);

            return null;
        }
    }

    /** @return array{tong: int, so_ip: int, loi: int, bi_chan: int} */
    public function the(): array
    {
        $dong = $this->loc()->toBase()
            ->selectRaw('count(*) as tong, count(distinct dia_chi_ip) as so_ip')
            ->selectRaw('sum(case when ma_phan_hoi >= 500 then 1 else 0 end) as loi, sum(case when bi_chan = 1 then 1 else 0 end) as bi_chan')
            ->first();

        return ['tong' => (int) $dong?->tong, 'so_ip' => (int) $dong?->so_ip, 'loi' => (int) $dong?->loi, 'bi_chan' => (int) $dong?->bi_chan];
    }

    /** @return array<int, array{nhan: string, luot: int, loi: int}> khoa = thoi diem bat dau cot */
    public function bieuDo(): array
    {
        [, $giay, $so, $kyTu] = self::KHOANG[$this->khoang];
        [$tu] = $this->caKhoang();

        $cot = [];
        for ($i = 0; $i < $so; $i++) {
            $luc = CarbonImmutable::createFromTimestamp($tu + $i * $giay, self::GIO);
            $cot[$tu + $i * $giay] = ['nhan' => $luc->format($this->khoang === '7d' ? 'H:i d/m' : 'H:i'), 'luot' => 0, 'loi' => 0];
        }

        // substr chay duoc ca tren MariaDB lan SQLite; gom tiep thanh cot o PHP (toi da 168 dong).
        $dong = $this->loc(false)->toBase()
            ->selectRaw("substr(thoi_diem, 1, {$kyTu}) as luc, count(*) as luot, sum(case when ma_phan_hoi >= 500 then 1 else 0 end) as loi")
            ->groupByRaw("substr(thoi_diem, 1, {$kyTu})")->get();
        foreach ($dong as $d) {
            $t = (int) CarbonImmutable::createFromFormat($kyTu === 16 ? '!Y-m-d H:i' : '!Y-m-d H', $d->luc, 'UTC')?->getTimestamp();
            $khoa = $t - ($t % $giay);
            if (isset($cot[$khoa])) {
                $cot[$khoa]['luot'] += (int) $d->luot;
                $cot[$khoa]['loi'] += (int) $d->loi;
            }
        }

        return $cot;
    }

    /** @return Collection<int, \stdClass> */
    public function dsDuongDan(): Collection
    {
        return $this->loc()->toBase()
            ->selectRaw('phuong_thuc, mau_duong_dan, count(*) as luot, avg(thoi_gian_ms) as trung_binh')
            ->selectRaw('sum(case when ma_phan_hoi >= 500 then 1 else 0 end) as loi_may_chu, sum(case when ma_phan_hoi between 400 and 499 then 1 else 0 end) as loi_khach')
            ->groupBy('phuong_thuc', 'mau_duong_dan')
            ->orderByRaw(match ($this->xep) {
                'loi' => 'loi_may_chu desc, loi_khach desc, luot desc',
                'cham' => 'trung_binh desc, luot desc',
                default => 'luot desc',
            })
            ->limit(50)->get();
    }

    /** @return Collection<int, \stdClass> */
    public function dsIp(): Collection
    {
        return $this->loc()->toBase()
            ->selectRaw('dia_chi_ip, count(*) as luot, sum(case when ma_phan_hoi >= 500 then 1 else 0 end) as loi_may_chu, sum(case when bi_chan = 1 then 1 else 0 end) as bi_chan')
            ->groupBy('dia_chi_ip')->orderByDesc('luot')->limit(50)->get();
    }

    /** @return LengthAwarePaginator<int, LuotTruyCap> */
    public function dsLuot(): LengthAwarePaginator
    {
        return $this->loc()->orderByDesc('thoi_diem')->orderByDesc('id')->paginate(20);
    }

    /** @return LengthAwarePaginator<int, LenhChanIp> */
    public function lichSu(): LengthAwarePaginator
    {
        return LenhChanIp::query()->with(['nguoiChan', 'nguoiGo'])->orderByDesc('id')->paginate(10, pageName: 'trang-chan');
    }

    /** @return array<int, string> */
    public function dangChan(): array
    {
        return LenhChanIp::query()->whereNull('go_luc')->where('het_han', '>', now())->pluck('dia_chi_ip', 'id')->all();
    }

    /** @return array<int, string> */
    public function dsMau(): array
    {
        [$tu, $den] = $this->caKhoang();

        return LuotTruyCap::query()->whereBetween('thoi_diem', [CarbonImmutable::createFromTimestampUTC($tu), CarbonImmutable::createFromTimestampUTC($den - 1)])
            ->distinct()->orderBy('mau_duong_dan')->limit(200)->pluck('mau_duong_dan')->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lamMoi')->label('Làm mới')->color('gray')->icon(Heroicon::OutlinedArrowPath)->action(fn () => $this->lamMoi()),
            $this->chanIpAction(),
        ];
    }

    public function chanIpAction(): Action
    {
        return Action::make('chanIp')->label('Chặn IP')->icon(Heroicon::OutlinedNoSymbol)->color('danger')
            ->disabled(fn (): bool => ! config('giam-sat.bat_chan'))
            ->modalHeading('Chặn một địa chỉ IP')
            ->modalDescription('Mọi người dùng chung địa chỉ này (cùng mạng cửa hàng, cùng nhà mạng) sẽ không vào được trang web và trang quản trị.')
            ->modalSubmitActionLabel('Chặn')
            ->fillForm(fn (array $arguments): array => ['ip' => $arguments['ip'] ?? '', 'phut' => 60])
            ->schema([
                TextInput::make('ip')->label('Địa chỉ IP')->required()->maxLength(45),
                Textarea::make('ly_do')->label('Lý do')->required()->maxLength(255)->rows(2),
                Radio::make('phut')->label('Thời hạn')->options(ChanIp::THOI_HAN)->required(),
            ])
            ->action(function (array $data, Action $action): void {
                try {
                    $lenh = app(ChanIp::class)->chan(self::nguoi(), $data['ip'], $data['ly_do'], (int) $data['phut'], (string) request()->ip());
                } catch (ValidationException $loi) {
                    $dau = 'mountedActions.'.$action->getNestingIndex().'.data.';
                    throw ValidationException::withMessages(collect($loi->errors())->mapWithKeys(fn (array $tb, string $o): array => [$dau.$o => $tb])->all());
                }
                Notification::make()->success()->title('Đã chặn '.$lenh->dia_chi_ip.' đến '.$lenh->het_han->timezone(self::GIO)->format('H:i d/m'))->send();
            });
    }

    public function goChanAction(): Action
    {
        return Action::make('goChan')->label('Gỡ chặn')->color('gray')->size('sm')
            ->requiresConfirmation()->modalHeading('Gỡ lệnh chặn này?')->modalSubmitActionLabel('Gỡ chặn')
            ->action(function (array $arguments): void {
                app(ChanIp::class)->go(self::nguoi(), (int) ($arguments['id'] ?? 0))
                    ? Notification::make()->success()->title('Đã gỡ chặn')->send()
                    : Notification::make()->warning()->title('Lệnh này đã hết hạn hoặc đã được gỡ trước đó')->send();
            });
    }

    /** @return array{0: int, 1: int} [dau, cuoi) theo giay, can theo do rong cot */
    private function caKhoang(): array
    {
        [, $giay, $so] = self::KHOANG[$this->khoang];
        $den = $this->moc - ($this->moc % $giay) + $giay;

        return [$den - $giay * $so, $den];
    }

    /** @return Builder<LuotTruyCap> */
    private function loc(bool $theoCot = true): Builder
    {
        [$tu, $den] = $this->caKhoang();
        if ($theoCot && $this->cot >= $tu && $this->cot < $den) {
            [$tu, $den] = [$this->cot, $this->cot + self::KHOANG[$this->khoang][1]];
        }

        return LuotTruyCap::query()
            ->where('thoi_diem', '>=', CarbonImmutable::createFromTimestampUTC($tu))
            ->where('thoi_diem', '<', CarbonImmutable::createFromTimestampUTC($den))
            ->when($this->phuongThuc !== '', fn (Builder $q) => $q->where('phuong_thuc', $this->phuongThuc))
            ->when($this->duongDan !== '', fn (Builder $q) => $q->where('mau_duong_dan', $this->duongDan))
            ->when($this->ip !== '', fn (Builder $q) => $q->where('dia_chi_ip', ChanIp::chuanHoa(trim($this->ip)) ?? trim($this->ip)))
            ->when($this->nhom === 'chan', fn (Builder $q) => $q->where('bi_chan', true))
            // Bi chan tach khoi loi phan quyen.
            ->when(in_array($this->nhom, ['2xx', '3xx', '4xx', '5xx'], true), fn (Builder $q) => $q->where('bi_chan', false)
                ->whereBetween('ma_phan_hoi', [(int) $this->nhom[0] * 100, (int) $this->nhom[0] * 100 + 99]));
    }

    /** Gia tri tren duong dan do nguoi dung go: la thi ve mac dinh. */
    private function chuan(): void
    {
        $this->khoang = isset(self::KHOANG[$this->khoang]) ? $this->khoang : '24h';
        $this->xep = isset(self::XEP[$this->xep]) ? $this->xep : 'luot';
        $this->tab = isset(self::TAB[$this->tab]) ? $this->tab : 'duong_dan';
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
