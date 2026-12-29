<?php

namespace App\Modules\DonTrucTuyen\Livewire;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\GiuHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Phan chung cua trang chu va trang cua hang: noi giao, them vao gio va hop chon bien the.
 * Giao dien di kem: components/noi-giao, partials/the-san-pham, partials/hop-chon.
 *
 * @property-read array{nhom: array<string, array<string, mixed>>, cuaHang: array<int, \stdClass>} $danhMuc
 * @property-read array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float} $noiGiao
 * @property-read list<array{id: int, ten: string, gia: int, con: bool}> $bienTheDeChon
 */
abstract class TrangMuaHang extends Component
{
    /** Duong dan san pham dang cho khach chon bien the. */
    #[Locked]
    public string $chon = '';

    #[Locked]
    public string $thongBao = '';

    /** Doi moi lan bao, de thong bao trung chu van hien lai va dem gio lai. */
    #[Locked]
    public int $lanBao = 0;

    /**
     * Phuong khach chon; chua chon thi phuong mac dinh.
     *
     * @return array{ma: int, ten: string, ma_tinh: int, tinh: string, vi_do: float, kinh_do: float}
     */
    #[Computed]
    public function noiGiao(): array
    {
        return NoiGiao::lay();
    }

    /** O chon noi giao da ghi vao phien; ve lai trang la theo noi moi. */
    #[On('doi-noi-giao')]
    public function doiNoiGiao(): void {}

    public function themVaoGio(string $ma): void
    {
        if (! BusinessSettings::dangNhanDon()) {
            $this->bao(BusinessSettings::TAM_NGUNG);

            return;
        }

        $bienThe = DanhMucWeb::bienTheDangBan()->where('san_pham.duong_dan', $ma)->pluck('bien_the.id');

        if ($bienThe->count() === 1) {
            $this->themBienThe((int) $bienThe->first());
        } elseif ($bienThe->isNotEmpty()) {
            $this->chon = $ma;
        }
    }

    public function themBienThe(int $id): void
    {
        $bienThe = DanhMucWeb::bienTheDangBan()->where('bien_the.id', $id)->first();
        $this->chon = '';

        // Trang mo tu truoc khi tat van goi duoc ham nay.
        if (! BusinessSettings::dangNhanDon()) {
            $this->bao(BusinessSettings::TAM_NGUNG);

            return;
        }

        if ($bienThe === null || ! GioHang::them($id)) {
            $this->bao('Không thêm được: món đã đạt số lượng tối đa, giỏ đã đầy hoặc món không còn bán.');

            return;
        }
        $this->bao('Đã thêm '.TienIch::tenBienThe($bienThe).' vào giỏ.');
        $this->dispatch('da-them', ma: $bienThe->duong_dan);
    }

    private function bao(string $cau): void
    {
        $this->thongBao = $cau;
        $this->lanBao++;
    }

    public function dongChon(): void
    {
        $this->chon = '';
    }

    /**
     * Cac bien the cua san pham dang chon; "con" = giao duoc toi noi giao, nhu trang chi tiet.
     *
     * @return list<array{id: int, ten: string, gia: int, con: bool}>
     */
    #[Computed]
    public function bienTheDeChon(): array
    {
        if ($this->chon === '') {
            return [];
        }
        $bienThe = DanhMucWeb::bienTheDangBan()->where('san_pham.duong_dan', $this->chon)->orderBy('bien_the.id')->get();
        $cuaHang = array_keys($this->danhMuc['cuaHang']);
        $conHang = GiuHang::conHang(DB::table('ton_kho'), $cuaHang)
            ->whereIn('ton_kho.bien_the_id', $bienThe->pluck('id'))
            ->whereIn('ton_kho.don_vi_id', $cuaHang)
            ->get(['ton_kho.bien_the_id', 'ton_kho.don_vi_id'])
            ->groupBy('bien_the_id');

        return array_values($bienThe->map(fn (\stdClass $b) => [
            'id' => (int) $b->id,
            'ten' => TienIch::tenBienThe($b),
            'gia' => (int) $b->gia_ban,
            'con' => DanhMucWeb::giaoDuoc($this->ganNhat(['kho' => $conHang->get($b->id)?->pluck('don_vi_id')->all() ?? []])),
        ])->all());
    }

    /**
     * Menu va cua hang; doc mot lan cho moi yeu cau.
     *
     * @return array{nhom: array<string, array<string, mixed>>, cuaHang: array<int, \stdClass>}
     */
    #[Computed]
    public function danhMuc(): array
    {
        return DanhMucWeb::khung();
    }

    /**
     * Cua hang con hang gan noi giao nhat; null khi het o moi cua hang.
     *
     * @param  array<string, mixed>  $sp
     * @return array{ma: string, ten: string, km: float|null}|null
     */
    protected function ganNhat(array $sp): ?array
    {
        return DanhMucWeb::ganNhat($this->noiGiao['vi_do'], $this->noiGiao['kinh_do'], $sp['kho'], $this->danhMuc['cuaHang']);
    }
}
