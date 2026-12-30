<?php

namespace App\Modules\BaoCao\Filament\Widgets;

use App\Modules\BaoCao\Filament\Widgets\Concerns\ThuocTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Support\TienIch;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Doanh thu tung ngay trong ky, co duong ky lien truoc de so sanh (thiet ke: bc-04). Gio Viet Nam.
 */
class DoanhThuTheoNgay extends ChartWidget
{
    use ThuocTongQuan;

    private const KHOI = 'doanh_thu';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Doanh thu theo ngày';

    protected ?string $maxHeight = '220px';

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        /** @var Builder<OrgUnit> $donVi */
        $donVi = $this->donViTinhSo();
        [$nhan, $kyNay, $kyTruoc] = BaoCaoBanHang::theoNgay($donVi, $this->loc());

        $ky = TienIch::kyHieu($this->tienTe());

        return [
            'labels' => $nhan,
            'datasets' => [
                [
                    'label' => "Kỳ này ({$ky})",
                    'data' => $kyNay,
                    'borderColor' => '#0071e3',
                    'backgroundColor' => 'transparent',
                    'borderWidth' => 2,
                    'tension' => 0.35,
                    'pointRadius' => 0,
                ],
                [
                    'label' => "Kỳ trước ({$ky})",
                    'data' => $kyTruoc,
                    'borderColor' => '#86868b',
                    'backgroundColor' => 'transparent',
                    'borderWidth' => 1.5,
                    'borderDash' => [4, 4],
                    'tension' => 0.35,
                    'pointRadius' => 0,
                ],
            ],
        ];
    }

    /** @return array<string, mixed>|RawJs|null */
    protected function getOptions(): array|RawJs|null
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'grid' => ['display' => false]],
                'x' => ['grid' => ['display' => false]],
            ],
            'plugins' => ['legend' => ['display' => true, 'position' => 'bottom']],
        ];
    }
}
