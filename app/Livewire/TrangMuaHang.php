<?php

namespace App\Livewire;

use App\Settings\BusinessSettings;
use App\Support\DanhMucWeb;
use App\Support\GioHang;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Phan chung cua trang chu va trang cua hang: khu vuc giao, them vao gio va hop chon bien the.
 * Giao dien di kem: partials/chon-khu-vuc, partials/the-san-pham, partials/hop-chon.
 *
 * @property-read array{nhom: array<string, array<string, mixed>>, sanPham: list<array<string, mixed>>, cuaHang: array<int, \stdClass>} $danhMuc
 * @property-read list<array{id: int, ten: string, gia: int, con: bool}> $bienTheDeChon
 */
abstract class TrangMuaHang extends Component
{
    #[Url(as: 'kv', except: 'cau-giay')]
    public string $khuVuc = 'cau-giay';

    /** Duong dan san pham dang cho khach chon bien the. */
    #[Locked]
    public string $chon = '';

    #[Locked]
    public string $thongBao = '';

    /** Duong dan khong chi khu vuc thi dung lua chon lan truoc, de cac trang khop nhau. */
    protected function docKhuVuc(): void
    {
        if (! request()->has('kv')) {
            $this->khuVuc = (string) session('khu_vuc', 'cau-giay');
        }
    }

    protected function nhoKhuVuc(): void
    {
        $this->khuVuc = isset(DanhMucWeb::KHU_VUC[$this->khuVuc]) ? $this->khuVuc : 'cau-giay';
        session(['khu_vuc' => $this->khuVuc]);
    }

    public function themVaoGio(string $ma): void
    {
        if (! BusinessSettings::dangNhanDon()) {
            $this->thongBao = BusinessSettings::TAM_NGUNG;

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
            $this->thongBao = BusinessSettings::TAM_NGUNG;

            return;
        }

        if ($bienThe === null || ! GioHang::them($id)) {
            $this->thongBao = 'Không thêm được: món đã đạt số lượng tối đa, giỏ đã đầy hoặc món không còn bán.';

            return;
        }
        $this->thongBao = 'Đã thêm '.DanhMucWeb::tenBienThe($bienThe).' vào giỏ.';
        $this->dispatch('da-them', ma: $bienThe->duong_dan);
    }

    public function dongChon(): void
    {
        $this->chon = '';
    }

    /**
     * Cac bien the cua san pham dang chon, kem tinh trang con hang.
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
        $conHang = DB::table('ton_kho')
            ->whereIn('bien_the_id', $bienThe->pluck('id'))
            ->whereIn('don_vi_id', array_keys($this->danhMuc['cuaHang']))
            ->where('so_luong', '>', 0)
            ->pluck('bien_the_id')
            ->flip();

        return array_values($bienThe->map(fn (\stdClass $b) => [
            'id' => (int) $b->id,
            'ten' => DanhMucWeb::tenBienThe($b),
            'gia' => (int) $b->gia_ban,
            'con' => $conHang->has($b->id),
        ])->all());
    }

    /**
     * Menu, san pham dang ban va cua hang; doc mot lan cho moi yeu cau.
     *
     * @return array{nhom: array<string, array<string, mixed>>, sanPham: list<array<string, mixed>>, cuaHang: array<int, \stdClass>}
     */
    #[Computed]
    public function danhMuc(): array
    {
        return DanhMucWeb::doc();
    }

    /**
     * Cua hang con hang gan khu vuc giao nhat; null khi het o moi cua hang.
     *
     * @param  array<string, mixed>  $sp
     * @return array{ma: string, ten: string, km: float|null}|null
     */
    protected function ganNhat(array $sp): ?array
    {
        return DanhMucWeb::ganNhat($this->khuVuc, $sp['kho'], $this->danhMuc['cuaHang']);
    }
}
