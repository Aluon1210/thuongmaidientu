<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\PhieuThuChi;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\BanTaiQuay\Support\SoQuy;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * So quy tien mat (QUAY-17). Tinh toan o SoQuy, luat lap va duyet o PhieuThuChi.
 */
class SoQuyTienMat extends Page implements HasTable
{
    use InteractsWithTable;

    public const QUYEN = 'View:SoQuy';

    protected static ?string $slug = 'so-quy';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Sổ quỹ';

    protected static ?string $title = 'Sổ quỹ tiền mặt';

    protected string $view = 'filament.pages.so-quy';

    #[Url]
    public ?string $donVi = null;

    #[Url]
    public ?string $tu = null;

    #[Url]
    public ?string $den = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->can(self::QUYEN) === true;
    }

    public function mount(): void
    {
        $cuaHang = $this->cuaHang();
        $this->donVi ??= (string) (isset($cuaHang[(int) self::nguoi()->activeUnit()?->id]) ? self::nguoi()->activeUnit()?->id : array_key_first($cuaHang));
        $this->tu ??= now(SoQuy::GIO)->toDateString();
        $this->den ??= $this->tu;
    }

    /** @return array<int, string> cua hang trong pham vi dang lam viec */
    private function cuaHang(): array
    {
        return OrgUnit::queryVisibleTo(self::nguoi())->where('type', OrgUnitType::Store)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Cua hang dang xem; ngoai pham vi thi 403 (gia tri den tu trinh duyet). Null khi khong co cua hang nao. */
    private function dangXem(): ?int
    {
        $cuaHang = $this->cuaHang();
        if ($cuaHang === []) {
            return null;
        }
        abort_unless(isset($cuaHang[(int) $this->donVi]), 403);

        return (int) $this->donVi;
    }

    private function tienTe(): string
    {
        return OrgUnit::tienTeCua((int) $this->donVi);
    }

    /** @return array{string, string} ngay go sai thi lay hom nay; den truoc tu thi lay tu */
    private function ky(): array
    {
        $ngay = fn (?string $n): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $n) === 1 && strtotime((string) $n) !== false ? $n : null;
        $tu = $ngay($this->tu) ?? now(SoQuy::GIO)->toDateString();

        return [$tu, max($tu, $ngay($this->den) ?? $tu)];
    }

    /** @return array<string, mixed>|null */
    private function so(): ?array
    {
        $donVi = $this->dangXem();

        return $donVi === null ? null : app(SoQuy::class)->khoang($donVi, ...$this->ky());
    }

    protected function getViewData(): array
    {
        return ['cacCuaHang' => $this->cuaHang(), 'so' => $this->so(), 'tienTe' => $this->tienTe()];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->cacDong())
            ->stackedOnMobile()
            // Con phieu cho thi hoi lai may chu, de nguoi lap thay ket qua duyet.
            ->poll(fn (): ?string => DB::table('phieu_thu_chi')->where(['don_vi_id' => (int) $this->donVi, 'trang_thai' => 'cho_duyet'])->exists() ? '10s' : null)
            ->paginated(false)
            ->emptyStateHeading('Chưa có khoản thu chi tiền mặt nào trong kỳ')
            ->columns([
                TextColumn::make('luc')->label('Lúc')->dateTime('d/m H:i', SoQuy::GIO),
                TextColumn::make('noi_dung')->label('Nội dung')->wrap()->description(fn (array $record): ?string => $record['trang_thai'] ?? null),
                TextColumn::make('nguoi')->label('Két của'),
                TextColumn::make('thu')->label('Thu')->alignEnd()->placeholder('—')->color('success'),
                TextColumn::make('chi')->label('Chi')->alignEnd()->placeholder('—')->color('danger'),
            ])
            ->recordActions([
                $this->duyetAction('duyet', 'Duyệt', true),
                $this->duyetAction('tuChoi', 'Từ chối', false),
            ]);
    }

    /**
     * Phieu cho duyet (moi ngay) len dau, roi cac dong cua so trong ky.
     *
     * @return array<string, array<string, mixed>>
     */
    private function cacDong(): array
    {
        $so = $this->so();
        if ($so === null) {
            return [];
        }

        $ra = [];
        $cho = DB::table('phieu_thu_chi')->join('ca_lam', 'ca_lam.id', '=', 'phieu_thu_chi.ca_lam_id')->join('users', 'users.id', '=', 'ca_lam.thu_ngan_id')
            ->where(['phieu_thu_chi.don_vi_id' => (int) $this->donVi, 'phieu_thu_chi.trang_thai' => 'cho_duyet'])->orderBy('phieu_thu_chi.id')
            ->get(['phieu_thu_chi.*', 'users.name as nguoi', 'ca_lam.dong_luc']);
        $donVi = OrgUnit::query()->findOrFail((int) $this->donVi);
        $tienTe = OrgUnit::tienTeCua($donVi->id);
        foreach ($cho as $p) {
            $ra['phieu-'.$p->id] = [
                'phieu' => (int) $p->id, 'luc' => $p->created_at, 'noi_dung' => PhieuThuChi::LOAI[$p->loai].' '.TienIch::tien((int) $p->so_tien, $tienTe).' · '.$p->ly_do,
                'nguoi' => $p->nguoi, 'thu' => null, 'chi' => null, 'trang_thai' => $p->dong_luc === null ? 'Chờ duyệt' : 'Chờ duyệt, ca đã đóng',
                'duyet_duoc' => app(QuyTacDuyet::class)->duocDuyet(self::nguoi(), $donVi, (int) $p->nguoi_lap_id),
                'ca_mo' => $p->dong_luc === null,
            ];
        }
        // Phieu bi tu choi trong ky: hien trang thai, khong tinh tien.
        [$tu, $den] = $this->ky();
        $tuChoi = DB::table('phieu_thu_chi')->join('users', 'users.id', '=', 'phieu_thu_chi.nguoi_duyet_id')
            ->where(['phieu_thu_chi.don_vi_id' => (int) $this->donVi, 'phieu_thu_chi.trang_thai' => 'tu_choi'])
            ->whereBetween('phieu_thu_chi.duyet_luc', [
                CarbonImmutable::parse($tu, SoQuy::GIO)->startOfDay()->utc(), CarbonImmutable::parse($den, SoQuy::GIO)->endOfDay()->utc(),
            ])
            ->orderBy('phieu_thu_chi.id')->get(['phieu_thu_chi.*', 'users.name as nguoi_tu_choi']);
        foreach ($tuChoi as $p) {
            $ra['tu-choi-'.$p->id] = [
                'luc' => $p->duyet_luc, 'noi_dung' => PhieuThuChi::LOAI[$p->loai].' '.TienIch::tien((int) $p->so_tien, $tienTe).' · '.$p->ly_do,
                'nguoi' => null, 'thu' => null, 'chi' => null, 'trang_thai' => 'Bị từ chối bởi '.$p->nguoi_tu_choi,
            ];
        }
        foreach ($so['dong'] as $i => $d) {
            $ra['so-'.$i] = [...$d, 'thu' => $d['thu'] ? TienIch::tien($d['thu'], $tienTe) : null, 'chi' => $d['chi'] ? TienIch::tien($d['chi'], $tienTe) : null];
        }

        return $ra;
    }

    private function duyetAction(string $ten, string $nhan, bool $dongY): Action
    {
        return Action::make($ten)->label($nhan)->button()->color($dongY ? 'success' : 'gray')
            // Ca da dong thi chi con tu choi duoc.
            ->visible(fn (array $record): bool => ($record['duyet_duoc'] ?? false) && (! $dongY || $record['ca_mo']))
            ->requiresConfirmation()
            ->modalHeading($nhan.' phiếu?')
            ->modalDescription(fn (array $record): string => $record['noi_dung'])
            ->databaseTransaction(false)
            ->action(fn (array $record) => $this->thuHien(
                fn () => app(PhieuThuChi::class)->duyet(self::nguoi(), (int) $record['phieu'], $dongY),
                $dongY ? 'Đã duyệt phiếu.' : 'Đã từ chối phiếu.',
            ));
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->lapAction('lapThu', 'thu', 'Lập phiếu thu'),
            $this->lapAction('lapChi', 'chi', 'Lập phiếu chi'),
            $this->lapAction('nopTien', 'nop_ve_cong_ty', 'Nộp tiền về công ty'),
            Action::make('xuat')->label('Xuất Excel')->color('gray')->icon(Heroicon::OutlinedArrowDownTray)->action(fn () => $this->xuat()),
        ];
    }

    private function lapAction(string $ten, string $loai, string $nhan): Action
    {
        return Action::make($ten)->label($nhan)
            ->visible(fn (): bool => self::nguoi()->can(PhieuThuChi::QUYEN_LAP))
            ->modalHeading($nhan)
            ->modalSubmitActionLabel('Lập phiếu')
            ->fillForm(fn (): array => ['ma_lap' => (string) Str::uuid(), 'ca' => count($ca = $this->caMo()) === 1 ? array_key_first($ca) : null])
            ->schema([
                Hidden::make('ma_lap'),
                Select::make('ca')->label('Két của ca đang mở')->options(fn (): array => $this->caMo())->required()
                    ->helperText(fn (): ?string => $this->caMo() === [] ? 'Cửa hàng chưa có ca nào đang mở. Mở ca trước.' : null),
                TextInput::make('so_tien')->label('Số tiền')->numeric()->integer()->minValue(1)->suffix(fn (): string => TienIch::kyHieu($this->tienTe()))->required(),
                TextInput::make('ly_do')->label($loai === 'nop_ve_cong_ty' ? 'Nộp cho ai, nội dung' : 'Lý do')->maxLength(255)->required(),
            ])
            ->databaseTransaction(false)
            ->action(fn (array $data, Action $action) => $this->thuHien(
                function () use ($data, $loai): void {
                    // Chi nhan ca cua cua hang dang xem.
                    if (! isset($this->caMo()[(int) $data['ca']])) {
                        throw ValidationException::withMessages(['ca' => 'Ca không còn mở. Mở lại biểu mẫu.']);
                    }
                    app(PhieuThuChi::class)->lap(self::nguoi(), (int) $data['ca'], $loai, $data['so_tien'], (string) $data['ly_do'], (string) $data['ma_lap']);
                },
                'Đã lập phiếu.',
                $action,
            ));
    }

    /** @return array<int, string> */
    private function caMo(): array
    {
        return CaLam::query()->with('thuNgan')->where('don_vi_id', $this->dangXem())->whereNull('dong_luc')->orderBy('mo_luc')->get()
            ->mapWithKeys(fn (CaLam $ca): array => [$ca->id => $ca->thuNgan->name.' · trong két '.TienIch::tien(app(CaLamViec::class)->duKien($ca), $this->tienTe())])
            ->all();
    }

    /** Loi nghiep vu thanh thong bao; bieu mau giu nguyen de sua. */
    private function thuHien(\Closure $viec, string $xong, ?Action $action = null): void
    {
        try {
            $viec();
            Notification::make()->success()->title($xong)->send();
        } catch (ValidationException|AuthorizationException $loi) {
            Notification::make()->danger()->title($loi->getMessage())->send();
            $action?->halt();
        }
    }

    public function xuat(): StreamedResponse
    {
        abort_unless(self::canAccess(), 403);
        $so = $this->so() ?? abort(404);
        [$tu, $den] = $this->ky();
        $ten = $this->cuaHang()[(int) $this->donVi];

        $ky = TienIch::kyHieu($this->tienTe());

        return response()->streamDownload(function () use ($so, $tu, $den, $ten, $ky): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $hang = fn (array $o) => $writer->addRow(Row::fromValues(array_values($o)));
            $hang(['Sổ quỹ tiền mặt', $ten, "Từ {$tu} đến {$den}"]);
            $hang(['Lúc', 'Nội dung', 'Két của', "Thu ({$ky})", "Chi ({$ky})"]);
            $hang(['', 'Tồn đầu kỳ', '', $so['ton_dau'], '']);
            foreach ($so['dong'] as $d) {
                $hang([Carbon::parse($d['luc'], 'UTC')->timezone(SoQuy::GIO)->format('d/m/Y H:i'), $d['noi_dung'], $d['nguoi'], $d['thu'] ?: '', $d['chi'] ?: '']);
            }
            $hang(['', 'Tổng thu, chi', '', $so['thu'], $so['chi']]);
            $hang(['', 'Tồn cuối kỳ', '', $so['ton_cuoi'], '']);
            $hang(['', 'Chuyển khoản, thẻ, QR (không nằm trong quỹ)', '', $so['khong_tien_mat'], '']);
            $writer->close();
        }, "so-quy-{$tu}-{$den}.xlsx");
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
