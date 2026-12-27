<?php

namespace App\Modules\Nen\Filament\Exports;

use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\BangCong;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;

/**
 * Tep Excel bang cong thang cua mot cua hang (VH-12). Tuy chon bat buoc: donVi, thang.
 */
class BangCongExporter extends Exporter
{
    protected static ?string $model = User::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')->label('Nhân viên'),
            ExportColumn::make('ma_nhan_vien')->label('Mã nhân viên'),
            ExportColumn::make('so_ngay')->label('Số ngày công')->state(fn (User $record, array $options): int => self::cong($record, $options)['so_ngay']),
            ExportColumn::make('so_gio')->label('Tổng giờ')->state(fn (User $record, array $options): string => BangCong::gio(self::cong($record, $options)['so_phut'])),
            ExportColumn::make('so_phut')->label('Tổng số phút')->state(fn (User $record, array $options): int => self::cong($record, $options)['so_phut']),
            ExportColumn::make('chua_tan')->label('Lượt chưa tan')->state(fn (User $record, array $options): int => self::cong($record, $options)['chua_tan']),
            ExportColumn::make('da_sua')->label('Lượt đã sửa')->state(fn (User $record, array $options): int => self::cong($record, $options)['da_sua']),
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

    /** Ten, ma ghi la o chu (bat dau bang "=" khong thanh cong thuc), so lieu ghi la o so. */
    public function makeXlsxRow(array $values, ?Style $style = null): Row
    {
        $o = [];
        foreach (array_values($values) as $i => $giaTri) {
            $o[] = in_array($i, [2, 4, 5, 6], true) ? new NumericCell((int) $giaTri, $style) : new StringCell((string) $giaTri, $style);
        }

        return new Row($o, $style);
    }

    public static function getCompletedNotificationTitle(Export $export): string
    {
        return 'Đã xuất bảng công';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return $export->successful_rows.' dòng nhân viên.';
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{so_ngay: int, so_phut: int, chua_tan: int, da_sua: int}
     */
    private static function cong(User $nguoi, array $options): array
    {
        $donVi = (int) $options['donVi'];
        $thang = (string) $options['thang'];

        return once(fn (): array => BangCong::cuaHang($donVi, $thang))[$nguoi->id];
    }
}
