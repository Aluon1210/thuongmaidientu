<?php

namespace App\Modules\NoiDung\Filament\Resources\BaiViet\Pages;

use App\Modules\NoiDung\Filament\Resources\BaiViet\BaiVietResource;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\Concerns\LuuBaiVietForm;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Support\TheSeo;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditBaiViet extends EditRecord
{
    use LuuBaiVietForm;

    protected static string $resource = BaiVietResource::class;

    protected ?bool $hasUnsavedDataChangesAlert = true;

    public function getRecord(): BaiViet
    {
        $record = parent::getRecord();
        if (! $record instanceof BaiViet) {
            throw new \LogicException('Ban ghi khong phai bai viet.');
        }

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('xemTruoc')->label('Xem trước bản đã lưu')
                ->visible(fn (): bool => $this->getRecord()->loai === 'bai_viet' && ! $this->getRecord()->trashed())
                ->url(fn (): string => route('bai-viet.xem-truoc', $this->getRecord()), shouldOpenInNewTab: true)
                ->extraAttributes(['x-on:click' => 'if (window.jsMd5(JSON.stringify($wire.data).replace(/\\\\/g, "")) !== $wire.savedDataHash && ! confirm("Có thay đổi chưa lưu. Xem trước chỉ hiển thị bản đã lưu. Tiếp tục?")) $event.preventDefault()']),
            Action::make('xemWeb')->label('Xem trên trang web')
                ->visible(fn (): bool => BaiViet::query()->dangHien()->where('loai', 'bai_viet')->whereKey($this->getRecord()->id)->exists())
                ->url(fn (): string => TheSeo::diaChi('tin-tuc.bai', $this->getRecord()->duong_dan), shouldOpenInNewTab: true),
            DeleteAction::make()->label('Bỏ vào thùng rác'),
            RestoreAction::make()->label('Khôi phục'),
        ];
    }

    /** @param array<string, mixed> $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['chuyenMuc'] = $this->getRecord()->chuyenMuc()->pluck('chuyen_muc.id')->all();
        $data['seo'] = $this->getRecord()->seo?->only(['title', 'description']) ?? [];

        return $data;
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var BaiViet $record */
        $this->ghiBai($record, $data);

        return $record->refresh();
    }

    private function luuBai(): void
    {
        $this->save();
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->thongBaoBai();
    }
}
