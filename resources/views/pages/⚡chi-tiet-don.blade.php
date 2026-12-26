<?php

use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Modules\Nen\Support\TienIch;

new #[Layout('layouts::cua-hang')] #[Title('Đơn hàng')] class extends Component {
    #[Locked]
    public int $maDon = 0;

    /** Ly do huy khach chon; bo trong duoc. */
    public string $lyDo = '';

    #[Locked]
    public bool $vuaHuy = false;

    public function mount(int $don): void
    {
        $this->maDon = $don;
    }

    /** Don cua nguoi khac hoac khong ton tai deu la 404, va duoc kiem tra lai o moi yeu cau. */
    #[Computed]
    public function don(): object
    {
        return DonCuaKhach::truyVan(Auth::user())->where('don_hang.id', $this->maDon)->first() ?? abort(404);
    }

    #[Computed]
    public function dong()
    {
        return DB::table('chi_tiet_don_hang')->where('don_hang_id', $this->don->id)->orderBy('id')
            ->get(['id', 'ten_hang', 'so_luong', 'don_gia', 'bao_hanh_den', 'so_seri']);
    }

    public function huy(XuLyDonHang $xuLy): void
    {
        // $this->don tra 404 voi don cua nguoi khac.
        $don = DonHang::query()->findOrFail($this->don->id);
        $lyDo = in_array($this->lyDo, XuLyDonHang::LY_DO_KHACH, true) ? $this->lyDo : '';

        try {
            $xuLy->khachHuy($don, Auth::user(), $lyDo);
            $this->vuaHuy = true;
        } catch (ValidationException) {
            $this->addError('huy', 'Cửa hàng đã xử lý đơn này nên không hủy được nữa.');
        }

        // Doc lai trang thai moi truoc khi ve.
        unset($this->don);
    }
}; ?>

@php $don = $this->don; @endphp

<div>
    <x-dau-trang />

    <main class="khung trang tk">
        <x-cot-tai-khoan muc="don-hang" />

        <div class="tk-than">
        <nav class="duong-dan" aria-label="Vị trí trang">
            <ol>
                <li><a href="{{ route('don-hang') }}">Đơn hàng đã mua</a></li>
                <li aria-current="page">{{ TienIch::ma($don->id) }}</li>
            </ol>
        </nav>
        <div class="dau-nhom">
            <h1>Đơn {{ TienIch::ma($don->id) }}</h1>
            <span class="dau-nhom__so">{{ $don->don_goc_id ? 'Trả hàng' : DonCuaKhach::TRANG_THAI[$don->trang_thai] ?? $don->trang_thai }}</span>
        </div>

            @if (session('da_dat'))
                <p class="hop-bao" role="status">Đã đặt hàng. {{ $don->cua_hang }} sẽ giao đơn này; bạn trả {{ TienIch::tien($don->tong_tien) }} khi nhận.</p>
            @endif

            @if ($vuaHuy)
                <p class="hop-bao" role="status" x-data x-init="$el.scrollIntoView({ block: 'center' })">Đã hủy đơn. {{ $don->cua_hang }} đã được báo.</p>
            @endif
            @error('huy') <p class="hop-bao" role="alert" x-data x-init="$el.scrollIntoView({ block: 'center' })">{{ $message }}</p> @enderror

            <section class="the" aria-label="Món hàng">
                <p class="phu">{{ TienIch::ngay($don->created_at) }} · {{ DonCuaKhach::KENH[$don->kenh] ?? $don->kenh }} · {{ $don->cua_hang }}</p>
                <ul class="ds-dong">
                    @foreach ($this->dong as $d)
                        <li wire:key="dong-{{ $d->id }}">
                            <div>
                                <b>{{ $d->ten_hang }}</b>
                                @if ($d->so_seri) <span class="phu">Số sê-ri: <span translate="no">{{ $d->so_seri }}</span></span> @endif
                                @if ($d->bao_hanh_den) <span class="phu">Bảo hành đến {{ Carbon::parse($d->bao_hanh_den)->format('d/m/Y') }}</span> @endif
                            </div>
                            <span class="so">{{ $d->so_luong }} × {{ TienIch::tien($d->don_gia) }}</span>
                            <b class="so thanh-tien">{{ TienIch::tien($d->so_luong * $d->don_gia) }}</b>
                        </li>
                    @endforeach
                </ul>
                @if ($don->tien_giam_gia)
                    <p class="tong"><span>Giảm giá</span><span class="so">-{{ TienIch::tien($don->tien_giam_gia) }}</span></p>
                @endif
                @if ($don->tien_tru_diem)
                    <p class="tong"><span>Trừ bằng điểm</span><span class="so">-{{ TienIch::tien($don->tien_tru_diem) }}</span></p>
                @endif
                <p class="tong"><span>Tổng tiền</span><b class="so">{{ TienIch::tien($don->tong_tien) }}</b></p>
            </section>

            @if ($don->kenh === 'truc_tuyen' && (int) $don->nguoi_tao_id === auth()->id())
                <section class="the" aria-label="Người nhận">
                    <h2>Người nhận</h2>
                    <p><span translate="no">{{ $don->ten_nguoi_nhan }}</span> · <span class="so">{{ $don->so_dien_thoai_nhan }}</span></p>
                    <p translate="no">{{ $don->dia_chi_giao }}</p>
                    @if ($don->ghi_chu) <p class="phu">Ghi chú: {{ $don->ghi_chu }}</p> @endif
                </section>
            @endif

            @if ($don->trang_thai === 'cho_xac_nhan' && $don->kenh === 'truc_tuyen' && (int) $don->nguoi_tao_id === auth()->id())
                {{-- Hai lan bam: mo khung roi moi xac nhan. --}}
                <details class="the bieu-mau huy-don" wire:ignore.self>
                    <summary>Hủy đơn</summary>
                    <form wire:submit="huy">
                        <p class="phu">Cửa hàng chưa xác nhận nên bạn hủy được. Hủy rồi thì không khôi phục được đơn.</p>
                        <label class="o">
                            <span>Lý do (không bắt buộc)</span>
                            <select wire:model="lyDo">
                                <option value="">Không nêu lý do</option>
                                @foreach (\App\Modules\DonTrucTuyen\Actions\XuLyDonHang::LY_DO_KHACH as $l)
                                    <option value="{{ $l }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="nut nut-vien" wire:loading.attr="disabled">Xác nhận hủy đơn</button>
                    </form>
                </details>
            @endif
        </div>
    </main>
</div>
