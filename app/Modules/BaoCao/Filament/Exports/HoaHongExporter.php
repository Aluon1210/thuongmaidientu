<?php

namespace App\Modules\BaoCao\Filament\Exports;

use App\Modules\BaoCao\Models\HoaHong;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Facades\Auth;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Tep Excel hoa hong thang (BC-09). Cot co dinh theo thu tu duoi day, nguoi dung khong chon lai.
 */
class HoaHongExporter extends Exporter
{
    protected static ?string $model = HoaHong::class;

    private int $tongDoanhSo = 0;

    private int $tongHoaHong = 0;

    public static function getColumns(): array
    {
        /** @var User $user */
        $user = Auth::user();
        $ky = TienIch::kyHieu(PhamViTien::tienTe($user));

        return [
            ExportColumn::make('nhan_vien')->label('Nhân viên'),
            ExportColumn::make('cua_hang')->label('Cửa hàng'),
            ExportColumn::make('doanh_so')->label("Doanh số ({$ky})"),
            ExportColumn::make('tien_hoa_hong')->label("Hoa hồng ({$ky})"),
        ];
    }

    /** Chay ngay trong yeu cau, khong cho tien trinh hang doi. */
    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public function makeXlsxHeaderRow(array $values, ?Style $style = null): Row
    {
        return Row::fromValues(array_values($values), $style);
    }

    /**
     * Ten ghi la o chu (bat dau bang "=" khong thanh cong thuc), tien ghi la o so de ke toan cong duoc.
     */
    public function makeXlsxRow(array $values, ?Style $style = null): Row
    {
        [$nhanVien, $cuaHang, $doanhSo, $hoaHong] = array_values($values);
        $this->tongDoanhSo += (int) $doanhSo;
        $this->tongHoaHong += (int) $hoaHong;

        return $this->dong((string) $nhanVien, (string) $cuaHang, (int) $doanhSo, (int) $hoaHong, $style);
    }

    public function configureXlsxWriterBeforeClose(Writer $writer): Writer
    {
        $writer->addRow($this->dong('Tổng', '', $this->tongDoanhSo, $this->tongHoaHong));

        return $writer;
    }

    public static function getCompletedNotificationTitle(Export $export): string
    {
        return 'Đã xuất bảng hoa hồng';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return number_format($export->successful_rows, 0, ',', '.').' dòng nhân viên, có dòng tổng ở cuối tệp.';
    }

    private function dong(string $nhanVien, string $cuaHang, int $doanhSo, int $hoaHong, ?Style $style = null): Row
    {
        return new Row([
            new StringCell($nhanVien, $style),
            new StringCell($cuaHang, $style),
            new NumericCell($doanhSo, $style),
            new NumericCell($hoaHong, $style),
        ], $style);
    }
}
