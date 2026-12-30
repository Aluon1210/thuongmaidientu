<?php

namespace App\Filament\Resources\SanPham\Pages;

use App\Filament\Resources\SanPham\SanPhamResource;
use App\Models\BienThe;
use App\Models\GiaBanTheoNuoc;
use App\Models\SanPham;
use App\Modules\Nen\Support\TienIch;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;

/**
 * In tem ma vach cuon 50x30 mm, moi hang mot tem. Ban in nam trong iframe de khong dinh giao dien quan tri.
 */
class InTem extends Page
{
    use InteractsWithRecord;

    public const TOI_DA_MOI_BIEN_THE = 100;

    public const TOI_DA_MOI_LAN = 500;

    protected static string $resource = SanPhamResource::class;

    protected string $view = 'filament.resources.san-pham.in-tem';

    /** @var array<int, int|string|null> So tem theo id bien the. */
    public array $soTem = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(SanPhamResource::canView($this->getRecord()), 403);

        foreach ($this->getRecord()->bienThe as $bienThe) {
            $this->soTem[$bienThe->id] = $bienThe->dang_hoat_dong ? 1 : 0;
        }
    }

    public function getRecord(): SanPham
    {
        abort_unless($this->record instanceof SanPham, 404);

        return $this->record;
    }

    public function getTitle(): string
    {
        return 'In tem: '.$this->getRecord()->ten;
    }

    public function getBreadcrumb(): string
    {
        return 'In tem';
    }

    /**
     * @return list<array{id: int, nhan: string, thuoc_tinh: string, gia: string, ma: string, loi: string|null, svg: string, rong: float, so: int}>
     */
    public function dong(): array
    {
        $bienThe = $this->getRecord()->bienThe()->orderBy('id')->get();

        // Tem mang ma hang ma ma do la ma vach cua bien the khac thi quet ra nham hang.
        $maVach = BienThe::query()
            ->whereIn('ma_vach', $bienThe->filter(fn (BienThe $b): bool => blank($b->ma_vach))->pluck('ma_hang'))
            ->pluck('ma_vach')
            ->map(fn (string $ma): string => mb_strtolower($ma))
            ->all();

        // Tem ghi gia cua nuoc noi dang lam.
        [$nuoc, $tienTe] = GiaBanTheoNuoc::nuocDangXem();
        $gia = GiaBanTheoNuoc::query()->where('quoc_gia_id', $nuoc)->whereIn('bien_the_id', $bienThe->modelKeys())->pluck('gia_ban', 'bien_the_id');

        return array_values($bienThe->map(function (BienThe $b) use ($maVach, $gia, $tienTe): array {
            $ma = $b->maTem();
            $vach = $this->veVach($ma);

            if (blank($b->ma_vach) && in_array(mb_strtolower($ma), $maVach, true)) {
                $vach['loi'] = 'Mã hàng này trùng mã vạch của biến thể khác.';
            }

            return [
                'id' => $b->id,
                'nhan' => $b->nhan(),
                'thuoc_tinh' => implode(' / ', array_filter([$b->thuoc_tinh_1, $b->thuoc_tinh_2])),
                'gia' => $gia->has($b->id) ? TienIch::tien($gia[$b->id], $tienTe) : '',
                'ma' => $ma,
                ...$vach,
                'so' => $vach['loi'] === null ? min(max((int) ($this->soTem[$b->id] ?? 0), 0), self::TOI_DA_MOI_BIEN_THE) : 0,
            ];
        })->all());
    }

    /**
     * Trang HTML dem in. Rong neu khong co tem hoac qua so tem cho phep.
     * Khong nhan tham so: ham cong khai cua Livewire goi duoc tu trinh duyet.
     */
    public function taiLieu(): string
    {
        $dong = $this->dong();
        $tong = array_sum(array_column($dong, 'so'));

        return view('filament.resources.san-pham.tem-tai-lieu', [
            'ten' => $this->getRecord()->ten,
            'dong' => $tong > self::TOI_DA_MOI_LAN ? [] : $dong,
        ])->render();
    }

    /**
     * @return array{loi: string|null, svg: string, rong: float}
     */
    private function veVach(string $ma): array
    {
        $loi = fn (string $lyDo): array => ['loi' => $lyDo, 'svg' => '', 'rong' => 0.0];

        // May quet go lai ma nhu ban phim nen chi dung ky tu ASCII in duoc.
        if (preg_match('/^[\x20-\x7E]+$/D', $ma) !== 1) {
            return $loi('Mã có chữ có dấu hoặc ký tự lạ, máy quét không gõ lại được.');
        }

        $maVach = (new TypeCode128)->getBarcode($ma);

        // Vach hep nhat theo cham may in 203 dpi (0,125 mm), tu 0,25 den 0,375 mm; 48 mm in duoc, le trang 10 vach moi ben.
        $vach = min(0.375, floor(48 / ($maVach->getWidth() + 20) / 0.125) * 0.125);

        if ($vach < 0.25) {
            return $loi('Mã quá dài so với tem 50×30 mm.');
        }

        return [
            'loi' => null,
            // Cao 11 mm; ti le viewBox khop voi kich thuoc in.
            'svg' => (new SvgRenderer)->setSvgType(SvgRenderer::TYPE_SVG_INLINE)->render($maVach, $maVach->getWidth(), 11 / $vach),
            'rong' => $maVach->getWidth() * $vach,
        ];
    }
}
