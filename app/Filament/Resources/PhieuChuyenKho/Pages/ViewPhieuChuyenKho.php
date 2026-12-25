<?php

namespace App\Filament\Resources\PhieuChuyenKho\Pages;

use App\Actions\ChuyenKho;
use App\Filament\Resources\PhieuChuyenKho\PhieuChuyenKhoResource;
use App\Models\PhieuChuyenKho;
use App\Modules\Nen\Models\User;
use App\Support\ChoDuyet;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class ViewPhieuChuyenKho extends ViewRecord
{
    protected static string $resource = PhieuChuyenKhoResource::class;

    /**
     * Nut hien theo luc mo trang, de nguoi bam sau duoc bao thay vi bam ma khong co gi xay ra.
     *
     * @var list<string>
     */
    #[Locked]
    public array $nut = [];

    /** Ban phieu dang xem: khong ai duyet so chua nhin thay. */
    #[Locked]
    public string $banDaXem = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->nhoBanDangXem();
    }

    public function getTitle(): string
    {
        return 'Phiếu chuyển #'.$this->getRecord()->getKey();
    }

    public function getSubheading(): ?string
    {
        $phieu = $this->phieu();

        return match ($phieu->trang_thai) {
            'cho_duyet' => 'Chờ người có quyền duyệt. Hàng chưa rời nơi gửi.',
            'dang_chuyen' => 'Hàng đang trên đường, chưa tính vào tồn của nơi nào.',
            'ban_nhap' => $phieu->nguoi_duyet_id === null ? null
                : 'Bị từ chối bởi '.$phieu->nguoiDuyet?->name.' lúc '.$phieu->duyet_luc?->timezone(PhieuChuyenKhoResource::GIO)->format('d/m/Y H:i').'.',
            default => null,
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->nutLam('gui', 'gui', 'Đã gửi, chờ duyệt.')
                ->label('Gửi duyệt')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->modalDescription('Gửi rồi thì không sửa được, trừ khi bị từ chối.'),
            $this->nutLam('duyet', 'duyet', 'Đã duyệt, hàng đã xuất khỏi nơi gửi.', soBan: true)
                ->label('Duyệt')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modalDescription('Hàng trừ khỏi tồn nơi gửi ngay.'),
            $this->nutLam('tuChoi', 'tuChoi', 'Đã từ chối, phiếu trở về bản nháp.', soBan: true)
                ->label('Từ chối')
                ->color('danger')
                ->modalDescription('Phiếu trở về bản nháp để người lập sửa và gửi lại.'),
            $this->nutLam('nhan', 'nhan', 'Đã nhận, hàng đã vào kho.')
                ->label('Nhận hàng')
                ->icon(Heroicon::OutlinedInboxArrowDown)
                ->modalDescription(PhieuChuyenKhoResource::CAU_NHAN_THIEU),
            EditAction::make()->visible(fn (PhieuChuyenKho $record): bool => PhieuChuyenKhoResource::suaDuoc($record)),
            $this->nutLam('huy', 'huy', 'Đã hủy phiếu.')
                ->label('Hủy phiếu')
                ->color('gray')
                ->modalDescription('Phiếu hủy rồi không dùng lại được.'),
        ];
    }

    /** @param 'gui'|'duyet'|'tuChoi'|'nhan'|'huy' $ham */
    private function nutLam(string $ten, string $ham, string $thanhCong, bool $soBan = false): Action
    {
        return Action::make($ten)
            ->requiresConfirmation()
            // ChuyenKho tu mo giao dich; nam trong giao dich cua Filament thi khong thu lai duoc.
            ->databaseTransaction(false)
            ->visible(fn (): bool => in_array($ten, $this->nut, true))
            ->action(function () use ($ham, $thanhCong, $soBan): void {
                $phieu = $this->phieu();

                try {
                    if ($soBan && (string) $phieu->updated_at !== $this->banDaXem) {
                        throw ValidationException::withMessages(['phieu' => 'Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.']);
                    }

                    ChoDuyet::bao(app(ChuyenKho::class)->{$ham}($this->nguoi(), $phieu->id));
                    Notification::make()->success()->title($thanhCong)->send();
                } catch (ValidationException|AuthorizationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->persistent()->send();
                }

                $phieu->refresh();
                $this->nhoBanDangXem();
            });
    }

    private function nhoBanDangXem(): void
    {
        $phieu = $this->phieu();
        $nguoi = $this->nguoi();
        $lam = $nguoi->can('Update:PhieuChuyenKho');
        $oNoiGui = $lam && $nguoi->canAccessUnit($phieu->tuDonVi);
        $duocDuyet = app(ChuyenKho::class)->duocDuyet($nguoi, $phieu);

        $this->nut = array_keys(array_filter([
            'gui' => $phieu->trang_thai === 'ban_nhap' && $phieu->nguoi_tao_id === $nguoi->id && $oNoiGui,
            'duyet' => $duocDuyet,
            'tuChoi' => $duocDuyet,
            'nhan' => $phieu->trang_thai === 'dang_chuyen' && $lam && $nguoi->canAccessUnit($phieu->denDonVi),
            'huy' => in_array($phieu->trang_thai, ['ban_nhap', 'cho_duyet'], true) && $oNoiGui,
        ]));
        $this->banDaXem = (string) $phieu->updated_at;
    }

    private function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function phieu(): PhieuChuyenKho
    {
        /** @var PhieuChuyenKho $phieu */
        $phieu = $this->getRecord();

        return $phieu;
    }
}
