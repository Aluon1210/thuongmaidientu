<?php

namespace App\Modules\DonTrucTuyen\Livewire;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\DonTrucTuyen\Support\QuaNamMoi;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Support\Facades\Auth;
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
 * @property-read array{ten: string, tenThuocTinh: list<string>, bienThe: list<array{id: int, tt: list<string|null>, gia: int, kho: list<int>}>}|null $chiTietChon
 * @property-read list<array{id: int, tt: list<string|null>, gia: int, con: bool}> $bienTheDeChon
 * @property-read array{chon: array<string, mixed>, nhom: list<array<string, mixed>>}|null $hopChon
 */
abstract class TrangMuaHang extends Component
{
    /** Duong dan san pham dang cho khach chon bien the. */
    #[Locked]
    public string $chon = '';

    /** Phien ban dang bam trong hop chon; 0 hoac ma la thi lay phien ban giao duoc dau tien. */
    public int $chonBt = 0;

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

    /**
     * Mon qua chua dung cua khach dang dang nhap, theo duong dan san pham (the va trang san pham).
     *
     * @return array<string, array{id: int, ten: string, gia: int}>
     */
    #[Computed]
    public function quaCuaToi(): array
    {
        return QuaNamMoi::theoSanPham(Auth::user());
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
            $this->chonBt = 0;
        } else {
            $this->bao(GioHang::NGUNG_BAN);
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

        $loi = $bienThe === null ? GioHang::NGUNG_BAN : GioHang::them($id);
        if ($loi !== null) {
            $this->bao($loi);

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
     * Du lieu cua san pham dang chon, cung nguon voi trang chi tiet.
     *
     * @return array{ten: string, tenThuocTinh: list<string>, bienThe: list<array{id: int, tt: list<string|null>, gia: int, kho: list<int>}>}|null
     */
    #[Computed]
    public function chiTietChon(): ?array
    {
        return $this->chon === '' ? null : DanhMucWeb::chiTiet($this->chon, array_keys($this->danhMuc['cuaHang']));
    }

    /**
     * Cac bien the cua san pham dang chon; "con" = giao duoc toi noi giao, nhu trang chi tiet.
     *
     * @return list<array{id: int, tt: list<string|null>, gia: int, con: bool}>
     */
    #[Computed]
    public function bienTheDeChon(): array
    {
        return array_map(fn (array $b) => [
            'id' => $b['id'],
            'tt' => $b['tt'],
            'gia' => $b['gia'],
            'con' => DanhMucWeb::giaoDuoc($this->ganNhat($b)),
        ], $this->chiTietChon['bienThe'] ?? []);
    }

    /**
     * Phien ban dang chon va mot hang nut cho moi thuoc tinh. Hang cuoi khoa dung phien ban ngoai vung giao;
     * hang dau chi khoa khi gia tri do khong con phien ban nao giao duoc.
     * shortcut: gom nhom gan giong nhomChon cua trang chi tiet; gop lai khi hai noi can cung mot luat khoa.
     *
     * @return array{chon: array<string, mixed>, nhom: list<array<string, mixed>>}|null
     */
    #[Computed]
    public function hopChon(): ?array
    {
        $bienThe = collect($this->bienTheDeChon);
        $chon = $bienThe->firstWhere('id', $this->chonBt) ?? $bienThe->firstWhere('con', true) ?? $bienThe->first();
        if ($chon === null) {
            return null;
        }
        $cuoi = $bienThe->pluck('tt.1')->filter()->isNotEmpty() ? 1 : 0;
        $nhom = [];

        foreach ([0, 1] as $i) {
            $giaTri = $bienThe->pluck("tt.$i")->filter()->unique();
            if ($giaTri->isEmpty()) {
                continue;
            }
            $luaChon = $giaTri->map(function (string $v) use ($bienThe, $chon, $i, $cuoi) {
                $cungGiaTri = $bienThe->where("tt.$i", $v);
                $khop = $cungGiaTri->firstWhere('tt.'.(1 - $i), $chon['tt'][1 - $i]);
                $dich = ($i === $cuoi || ($khop['con'] ?? false) ? $khop : null)
                    ?? $cungGiaTri->firstWhere('con', true) ?? $khop ?? $cungGiaTri->first();

                return ['nhan' => $v, 'id' => $dich['id'], 'gia' => $dich['gia'], 'con' => $dich['con'], 'chon' => $chon['tt'][$i] === $v];
            })->values();
            $nhom[] = [
                'ten' => $this->chiTietChon['tenThuocTinh'][$i],
                // Gia chi ghi o hang co gia khac nhau.
                'ghiGia' => $luaChon->pluck('gia')->unique()->count() > 1,
                'luaChon' => $luaChon->all(),
            ];
        }

        return ['chon' => $chon, 'nhom' => $nhom];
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
