<?php

use App\Modules\DonTrucTuyen\Actions\MoQuaNamMoi;
use App\Modules\DonTrucTuyen\Livewire\TrangMuaHang;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\QuaNamMoi;
use App\Modules\DonTrucTuyen\Support\TongKetNam;
use App\Modules\Nen\Settings\BusinessSettings;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/** Ba hop qua o trang Recap (OpenSpec tong-ket-nam-2026). Hieu ung o resources/js/tong-ket-nam/qua.js. */
new class extends TrangMuaHang
{
    /** Hop vua mo trong yeu cau nay: chi hop do moi chay hieu ung. */
    #[Locked]
    public int $vua = 0;

    public function moHop(MoQuaNamMoi $mo, int $hop): void
    {
        $this->vua = 0;
        $khach = Auth::user();
        abort_unless($khach !== null, 403);
        $mo->handle($khach, $hop);
        $this->vua = $hop;
        unset($this->hop);
        $this->dispatch('qua-mo', hop: $hop);
    }

    /** Hop duoc hien: da mo thi luon hien; chua mo thi can cong tac va du dieu kien. */
    #[Computed]
    public function hop(): array
    {
        $khach = Auth::user();
        if ($khach === null || ! QuaNamMoi::hien()) {
            return [];
        }
        $hop = QuaNamMoi::hop($khach);
        $moThem = app(BusinessSettings::class)->qua_nam_moi && QuaNamMoi::duDieuKien($khach);

        return $moThem ? $hop : array_filter($hop);
    }
};
?>

<div>
    @if ($this->hop)
        <section class="rx rx-qua" aria-labelledby="rx-qua-ten">
            <div class="rx-khung">
                <h2 id="rx-qua-ten">Ba món quà đầu năm</h2>
                <p class="rx-mo">Mỗi hộp giấu một món giảm nửa giá cho một chiếc, bốc ngẫu nhiên cho riêng bạn, dùng đến hết {{ TongKetNam::ngayCuoi() }}. Chạm vào hộp để mở.</p>
                @error('qua') <p class="qua__bao" role="alert">{{ $message }}</p> @enderror
                <ul class="qua-ds">
                    @foreach ($this->hop as $so => $q)
                        <li wire:key="qua-{{ $so }}" data-hop="{{ $so }}" @class(['qua', 'mo' => $q, 'dang-mo' => $q && $vua === $so])>
                            <div class="qua__tia tia-sang" aria-hidden="true"></div>
                            <div class="qua__cot" aria-hidden="true"></div>
                            <button class="qua__hop" type="button" wire:click="moHop({{ $so }})" wire:loading.attr="disabled" @disabled($q) aria-label="Mở hộp quà {{ $so }}">
                                <span wire:ignore data-ve="hop-{{ $so }}"></span>
                            </button>
                            <div class="qua__the" aria-live="polite">
                                @if ($q)
                                    <div @class(['sp', 'sp--tet', 'no-san' => $vua !== $so])>
                                        <span class="sp-tet__mai" wire:ignore data-ve="mai"></span><span class="sp-tet__dao" wire:ignore data-ve="dao"></span><span class="sp-tet__chum" wire:ignore data-ve="chum"></span>
                                        <div class="sp__anh">
                                            @if ($q['anh'])
                                                <img src="{{ $q['anh'] }}" alt="" width="440" height="440">
                                            @endif
                                            <span class="sp-tet__dau" wire:ignore data-ve="dau"></span>
                                        </div>
                                        <div class="sp__than">
                                            <h3>{{ $q['ten'] }}</h3>
                                            <p class="sp__bien-the">{{ $q['bienThe'] }}</p>
                                            @if ($q['gia'])
                                                <p class="sp__gia"><span class="an-chu">Giá quà </span><span class="gia-moi">{{ NuocWeb::tien($q['giaQua']) }}</span> <s><span class="an-chu">Giá cũ </span>{{ NuocWeb::tien($q['gia']) }}</s></p>
                                                <p class="sp-tet__bot">Bớt {{ NuocWeb::tien($q['gia'] - $q['giaQua']) }} · đến {{ TongKetNam::ngayCuoi() }}</p>
                                            @endif
                                            @if ($q['trangThai'] === 'dung')
                                                <p class="qua__trang-thai">Đã dùng ở <a href="{{ route('don-hang.xem', $q['don']) }}">đơn {{ \App\Modules\Nen\Support\TienIch::ma($q['don']) }}</a></p>
                                            @else
                                                <button type="button" class="nut-xuan qua__them" wire:click="themBienThe({{ $q['id'] }})" wire:loading.attr="disabled" @disabled($q['trangThai'] === 'het')>{{ $q['trangThai'] === 'het' ? 'Tạm hết hàng' : 'Thêm vào giỏ' }}</button>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($thongBao)
                    <p class="qua__bao" role="status">{{ $thongBao }} <a href="{{ route('gio-hang') }}">Xem giỏ hàng</a></p>
                @endif
            </div>
        </section>
    @endif
</div>
