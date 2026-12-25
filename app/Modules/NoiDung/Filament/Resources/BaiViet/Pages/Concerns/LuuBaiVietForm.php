<?php

namespace App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\Concerns;

use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\LuuBaiViet;
use App\Modules\NoiDung\Models\BaiViet;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

trait LuuBaiVietForm
{
    public function luuVoiTrangThai(string $trangThai): void
    {
        $cu = $this->data['trang_thai'] ?? 'ban_nhap';
        $this->data['trang_thai'] = $trangThai;
        try {
            $this->luuBai();
        } catch (Throwable $loi) {
            $this->data['trang_thai'] = $cu;
            throw $loi;
        }
    }

    /** @param array<string, mixed> $data */
    protected function ghiBai(?BaiViet $bai, array $data): BaiViet
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();
        try {
            return app(LuuBaiViet::class)->handle($bai, $data, $nguoi);
        } catch (ValidationException $loi) {
            throw ValidationException::withMessages(collect($loi->errors())->mapWithKeys(fn ($tin, $o): array => ['data.'.$o => $tin])->all());
        }
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function thongBaoBai(): string
    {
        $bai = $this->getRecord();
        if (! $bai instanceof BaiViet) {
            return 'Đã lưu bài viết.';
        }

        return match (true) {
            $bai->trang_thai === 'da_dang' && $bai->dang_luc?->isFuture() => 'Đã hẹn giờ đăng bài.',
            $bai->trang_thai === 'da_dang' => 'Đã đăng bài.',
            $bai->trang_thai === 'cho_duyet' => 'Đã lưu, chờ duyệt.',
            default => 'Đã lưu bản nháp.',
        };
    }
}
