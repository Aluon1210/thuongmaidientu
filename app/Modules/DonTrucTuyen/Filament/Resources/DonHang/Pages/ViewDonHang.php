<?php

namespace App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages;

use App\Modules\DonTrucTuyen\Actions\KhoCuaDon;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Models\ChiTietDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * @property DonHang $record
 */
class ViewDonHang extends ViewRecord
{
    protected static string $resource = DonHangResource::class;

    /**
     * Trang thai nguoi dung dang thay. Nut hien theo gia tri nay, khong theo co so du lieu,
     * de nguoi bam sau van duoc bao "don da duoc xu ly" thay vi bam ma khong co gi xay ra.
     */
    public string $trangThaiDangXem = '';

    /** Cua hang giu don luc nguoi dung dang xem: de biet don vua bi nguoi khac chuyen di (the WEB-04). */
    #[Locked]
    public int $donViDangXem = 0;

    private bool $vuaBiChuyen = false;

    /** @var list<array{id: int, ten: string, km: float}>|null Doc mot lan moi yeu cau, chi khi mo hop chuyen. */
    private ?array $noiNhan = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->trangThaiDangXem = $this->record->trang_thai;
        $this->donViDangXem = (int) $this->record->don_vi_id;
    }

    /**
     * Filament tra 404 ngay khi don ra ngoai pham vi. Rieng don vua bi chuyen thi cho qua,
     * de hydrate() bao cho nguoi dang mo roi dua ve danh sach; moi thao tac deu bi chan.
     */
    public function resolveScopedModelProperties(): void
    {
        if ($this->vuaBiChuyen || $this->daBiChuyen()) {
            return;
        }

        parent::resolveScopedModelProperties();
    }

    /**
     * Livewire doc lai don o moi yeu cau nen XuLyDonHang khong tu nhan ra man hinh da cu: so o day.
     */
    public function hydrate(): void
    {
        if (! $this->daBiChuyen()) {
            return;
        }

        $this->vuaBiChuyen = true;
        Notification::make()->danger()->title('Đơn đã được chuyển sang cửa hàng khác.')->persistent()->send();
        $this->capNhat();
    }

    public function mountAction(string $name, array $arguments = [], array $context = []): mixed
    {
        return $this->vuaBiChuyen ? null : parent::mountAction($name, $arguments, $context);
    }

    public function callMountedAction(array $arguments = []): mixed
    {
        if ($this->vuaBiChuyen) {
            $this->unmountAction(true);

            return null;
        }

        return parent::callMountedAction($arguments);
    }

    public function getTitle(): string
    {
        return 'Đơn '.$this->record->ma();
    }

    /**
     * So dang giu cho don khac tai cua hang cua don; doc mot lan cho ca don.
     *
     * @return array<int, int> [bien_the_id => so]
     */
    public function giuChoDonKhac(): array
    {
        $donVi = $this->record->don_vi_id;

        return once(function () use ($donVi): array {
            $can = app(KhoCuaDon::class)->soLuongCanDung($this->record);
            $giu = GiuHang::theo([$donVi], $can->keys())[$donVi] ?? [];
            // So dang giu gom ca don dang xem.
            foreach ($giu as $bienThe => $so) {
                $giu[$bienThe] = $so - $can[$bienThe];
            }

            return $giu;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->thaoTac('xacNhan', 'cho_xac_nhan')
                ->label('Xác nhận và giao')
                ->modalSubmitActionLabel('Xác nhận và giao')
                ->icon(Heroicon::OutlinedTruck)
                ->modalDescription('Hàng được trừ khỏi tồn kho của cửa hàng.')
                ->schema(fn (DonHang $record): array => [
                    Select::make('nguoi_giao_id')
                        ->label('Người giao')
                        ->options(fn (): array => XuLyDonHang::nguoiGiao($record->don_vi_id)->pluck('name', 'id')->all())
                        ->default(fn (): ?int => XuLyDonHang::nguoiGiao($record->don_vi_id)->whereKey(Auth::id())->exists() ? (int) Auth::id() : null)
                        ->required(),
                    ...$this->oSeri($record),
                ])
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->xacNhan($don, $nguoi, (int) $data['nguoi_giao_id'], $data['seri'] ?? []), 'Đã chuyển sang đang giao.')),
            $this->thaoTac('hoanThanh', 'dang_giao')
                ->label(fn (DonHang $record): string => $record->daTraTruoc() > 0 ? 'Đã giao (đã trả trước)' : 'Đã giao, đã thu tiền')
                ->modalSubmitActionLabel(fn (DonHang $record): string => $record->daTraTruoc() > 0 ? 'Đã giao' : 'Đã giao, đã thu tiền')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modalDescription(fn (DonHang $record): string => $record->daTraTruoc() > 0
                    ? 'Xác nhận đã giao hàng. Khách đã trả trước, không thu thêm.'
                    : 'Xác nhận đã giao hàng và thu đủ '.TienIch::tien($record->tong_tien, OrgUnit::tienTeCua($record->don_vi_id)).' từ khách.')
                ->fillForm(fn (DonHang $record): array => ['seri' => $record->chiTiet->pluck('so_seri', 'id')->all()])
                ->schema(fn (DonHang $record): array => $this->oSeri($record))
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->hoanThanh($don, $nguoi, $data['seri'] ?? []), 'Đơn đã hoàn thành.')),
            $this->thaoTac('giaoThatBai', 'dang_giao')
                ->label('Giao không thành')
                ->modalSubmitActionLabel('Giao không thành')
                ->color('danger')
                ->modalDescription('Chỉ bấm khi hàng đã mang về cửa hàng: số lượng được cộng lại vào tồn kho.')
                ->schema([$this->oLyDo()])
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->giaoThatBai($don, $nguoi, $data['ly_do']), 'Đã ghi giao không thành và nhập hàng về.')),
            $this->thaoTac('chuyen', 'cho_xac_nhan')
                ->label('Chuyển cửa hàng khác')
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->modalDescription(fn (): string => $this->noiNhan() === []
                    ? 'Không cửa hàng nào khác còn đủ hàng trong vùng giao.'
                    : 'Cửa hàng nhận sẽ được báo và xử lý tiếp đơn này.')
                ->modalSubmitActionLabel('Chuyển đơn')
                ->modalSubmitAction(fn (Action $action): Action => $action->visible($this->noiNhan() !== []))
                ->schema([
                    Select::make('don_vi_id')
                        ->label('Cửa hàng nhận')
                        ->options(fn (): array => collect($this->noiNhan())
                            ->mapWithKeys(fn (array $c): array => [$c['id'] => $c['ten'].' · '.number_format($c['km'], 1, ',', '.').' km'])
                            ->all())
                        ->required()
                        ->visible(fn (): bool => $this->noiNhan() !== [])
                        // Cua hang vua het hang hoac gia tri bi sua tay tu trinh duyet.
                        ->validationMessages(['in' => fn (): string => $this->record->trang_thai === 'cho_xac_nhan'
                            ? 'Cửa hàng này không còn nhận được đơn. Chọn cửa hàng khác.'
                            : 'Đơn đã được xử lý. Xem lại trạng thái mới của đơn.']),
                ])
                ->action($this->chay(
                    fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->chuyen($don, $nguoi, (int) ($data['don_vi_id'] ?? 0)),
                    fn (DonHang $don): string => 'Đã chuyển đơn cho '.$don->donVi->name.'.',
                )),
            DonHangResource::hopTuChoi($this->thaoTac('tuChoi', 'cho_xac_nhan'))
                ->action($this->chay(
                    fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->tuChoiNhan($don, $nguoi, $data['ly_do']),
                    fn (DonHang $don): string => DonHangResource::daTuChoi($don),
                )),
            $this->thaoTac('huy', 'cho_xac_nhan')
                ->label('Hủy đơn')
                ->modalSubmitActionLabel('Hủy đơn')
                ->color('danger')
                ->schema([$this->oLyDo()])
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->huy($don, $nguoi, $data['ly_do']), 'Đã hủy đơn.')),
        ];
    }

    private function thaoTac(string $ten, string $trangThai): Action
    {
        return Action::make($ten)
            // XuLyDonHang tu mo giao dich; nam trong giao dich cua Filament thi Laravel khong thu lai duoc.
            ->databaseTransaction(false)
            ->authorize(fn (): bool => Gate::allows('xuLy', $this->record))
            ->visible(fn (): bool => $this->trangThaiDangXem === $trangThai);
    }

    private function daBiChuyen(): bool
    {
        return (int) DonHang::query()->whereKey($this->record->getKey())->value('don_vi_id') !== $this->donViDangXem;
    }

    /**
     * @return list<array{id: int, ten: string, km: float}>
     */
    private function noiNhan(): array
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        return $this->noiNhan ??= app(XuLyDonHang::class)->cuaHangNhanDuoc($this->record, $nguoi);
    }

    private function chay(Closure $goi, string|Closure $thanhCong): Closure
    {
        return function (array $data, DonHang $record, Action $action) use ($goi, $thanhCong): void {
            /** @var User $nguoi */
            $nguoi = Auth::user();

            try {
                $goi(app(XuLyDonHang::class), $record, $nguoi, $data);
            } catch (ValidationException $loi) {
                // Loi cua o chon cua hang: bao ngay o o do, giu hop mo, doc lai danh sach.
                if ($thongBao = $loi->errors()['don_vi_id'] ?? null) {
                    $this->noiNhan = null;
                    throw ValidationException::withMessages(['mountedActions.'.$action->getNestingIndex().'.data.don_vi_id' => $thongBao]);
                }
                $this->capNhat();
                Notification::make()->danger()->title($loi->getMessage())->persistent()->send();
                $action->halt();
            }

            $this->capNhat();
            Notification::make()->success()->title($thanhCong instanceof Closure ? $thanhCong($record) : $thanhCong)->send();
        };
    }

    private function capNhat(): void
    {
        $this->record->refresh();
        $this->trangThaiDangXem = $this->record->trang_thai;
        $this->donViDangXem = (int) $this->record->don_vi_id;
        // So don cho tren thanh ben doi ngay, khong doi chuyen trang.
        $this->dispatch('refresh-sidebar');
        // Don da sang cua hang ngoai pham vi: ve danh sach, khong ve lai trang chi tiet.
        if (! Gate::allows('view', $this->record)) {
            $this->redirect(DonHangResource::getUrl('index'));
        }
    }

    /**
     * @return list<TextInput>
     */
    private function oSeri(DonHang $don): array
    {
        return array_values($don->dongNhapSeri()
            ->map(fn (ChiTietDonHang $dong): TextInput => TextInput::make("seri.{$dong->id}")
                ->label('Sê-ri / IMEI: '.$dong->ten_hang)
                ->maxLength(100)
                // May quet go Enter sau ma: chuyen sang o ke tiep thay vi gui bieu mau.
                ->extraInputAttributes(['x-on:keydown.enter.prevent' => '$focus.next()']))
            ->all());
    }

    private function oLyDo(): Textarea
    {
        return Textarea::make('ly_do')->label('Lý do')->required()->maxLength(255);
    }
}
