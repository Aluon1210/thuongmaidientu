<?php

namespace App\Filament\Resources\SanPham\Pages\Concerns;

use App\Models\SanPham;
use App\Support\MoTaSanPham;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Nut luu nam trong hop "Đăng" cua bieu mau, dung chung cho trang them va trang sua san pham.
 */
trait LuuSanPham
{
    /** Quyen do create() va save() kiem; trang thai la o "Trạng thái" cua bieu mau nen van qua kiem tra cua bieu mau. */
    public function luuVoiTrangThai(string $trangThai): void
    {
        $cu = $this->data['trang_thai'] ?? 'ban_nhap';
        $this->data['trang_thai'] = $trangThai;

        try {
            $this->luu();
        } catch (Throwable $loi) {
            // Bieu mau con loi thi tra lai trang thai cu, de lan luu sau khong vo tinh dang len web.
            $this->data['trang_thai'] = $cu;

            throw $loi;
        }
    }

    /** Nut luu da nam trong hop "Đăng". */
    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function kiemMoTa(array $data): array
    {
        if (strlen((string) ($data['mo_ta'] ?? '')) > MoTaSanPham::TOI_DA_BYTE) {
            throw ValidationException::withMessages(['data.mo_ta' => 'Mô tả quá dài. Hãy rút gọn nội dung.']);
        }

        return $data;
    }

    protected function thongBaoDaLuu(SanPham $sanPham): string
    {
        return match (true) {
            $sanPham->trang_thai === 'da_dang' && $sanPham->dang_luc?->isFuture() => 'Đã hẹn giờ đăng sản phẩm.',
            $sanPham->trang_thai === 'da_dang' => 'Đã đăng sản phẩm.',
            $sanPham->trang_thai === 'cho_duyet' => 'Đã lưu, chờ duyệt.',
            default => 'Đã lưu bản nháp.',
        };
    }
}
