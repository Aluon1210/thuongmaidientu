<?php

namespace App\Modules\KhachHang\Filament\Resources\KhachHang\Pages;

use App\Modules\KhachHang\Filament\Resources\KhachHang\KhachHangResource;
use Filament\Resources\Pages\ListRecords;

class ListKhachHang extends ListRecords
{
    protected static string $resource = KhachHangResource::class;

    /**
     * Khai lai de bo #[Url] cua lop cha: tu khoa la so dien thoai khach, khong len dia chi trang.
     *
     * @var ?string
     */
    public $tableSearch = '';
}
