<?php

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\TinhPhuong;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Chon noi giao: tinh roi phuong, hoac vi tri cua khach (the WEB-08). Ghi vao phien roi bao trang ve lai. */
new class extends Component {
    /** Tren dau trang: mot nut mo hop. Trong gio hang: hien thang cac o. */
    #[Locked]
    public bool $gon = false;

    public string $tinh = '';

    public string $phuong = '';

    #[Locked]
    public string $thongBao = '';

    public function mount(): void
    {
        $this->docLai();
    }

    /** Doi tinh thi phuong cu khong con dung, phai chon lai. */
    public function updatedTinh(): void
    {
        $this->phuong = '';
        $this->ghi();
    }

    public function updatedPhuong(): void
    {
        $this->ghi();
    }

    /** Chi giu phuong gan nhat; toa do that khong luu o dau. */
    public function dungViTri(float $viDo, float $kinhDo): void
    {
        $gan = TinhPhuong::ganNhat($viDo, $kinhDo);
        if ($gan === null) {
            $this->thongBao = 'Vị trí của bạn nằm ngoài '.NuocWeb::ten().'. Chọn '.TinhPhuong::cauHinh()['goi_tat'].' nhận hàng.';

            return;
        }
        $this->phuong = (string) $gan['ma'];
        $this->ghi();
        $this->docLai();
        $this->thongBao = 'Đã chọn nơi gần bạn nhất: '.$gan['ten'].', '.$gan['tinh'].'. Chưa đúng thì chọn lại.';
    }

    private function ghi(): void
    {
        $this->thongBao = '';
        NoiGiao::chon((int) $this->phuong);
        $this->dispatch('doi-noi-giao');
    }

    private function docLai(): void
    {
        // Trong gio hang dien san phuong dang xem; tren dau trang de trong cho toi khi khach chon.
        $noi = $this->gon ? NoiGiao::daChon() : NoiGiao::choGio();
        $this->tinh = (string) ($noi['ma_tinh'] ?? '');
        $this->phuong = (string) ($noi['ma'] ?? '');
    }

    /** @return array{string, string, string} nhan cap 1, cap 2 va goi tat cua nuoc dang chon */
    private function cap(): array
    {
        $cauHinh = TinhPhuong::cauHinh();

        return [$cauHinh['cap_1'], $cauHinh['cap_2'], $cauHinh['goi_tat']];
    }

    public function with(): array
    {
        return [
            'noi' => NoiGiao::daChon(),
            'dangXem' => NoiGiao::lay(),
            'hoiLai' => ! $this->gon && ! session()->exists(NoiGiao::khoa()),
            'cap' => $this->cap(),
            'ngoaiVung' => NoiGiao::ngoaiVung(),
        ];
    }
}; ?>

<div @class(['noi-giao', 'noi-giao--gon' => $gon])>
    @if ($gon)
        <button type="button" class="vi-tri" x-data x-on:click="$root.nextElementSibling.showModal()" x-on:mo-noi-giao.window="$root.nextElementSibling.showModal()" aria-haspopup="dialog">
            <svg class="bt" aria-hidden="true"><use href="#i-ghim"/></svg>
            <span class="vi-tri__chu"><small>{{ $noi ? 'Giao đến' : 'Đang xem quanh' }}</small><b>{{ preg_replace('/^(Phường|Xã|Đặc khu) /u', '', $dangXem['ten']) }}{{ $noi ? '' : ' · Đổi' }}</b></span>
        </button>
        <dialog class="hop-chon" aria-labelledby="noi-giao-ten" wire:ignore.self>
            <div class="hop-chon__dau">
                <h2 id="noi-giao-ten">Giao đến đâu?</h2>
                <form method="dialog"><button class="nut-tron" aria-label="Đóng"><svg class="bt" aria-hidden="true"><use href="#i-dong"/></svg></button></form>
            </div>
    @endif

    <div
        class="bieu-mau noi-giao__o"
        x-data="{
            loi: '', cho: false,
            tim() {
                this.loi = '';
                if (! navigator.geolocation) { this.loi = 'Trình duyệt không lấy được vị trí. Chọn {{ $cap[2] }} là đủ.'; return; }
                this.cho = true;
                navigator.geolocation.getCurrentPosition(
                    (p) => $wire.dungViTri(p.coords.latitude, p.coords.longitude).finally(() => this.cho = false),
                    (e) => {
                        this.cho = false;
                        this.loi = e.code === 1 ? 'Trình duyệt không cho biết vị trí. Chọn {{ $cap[2] }} là đủ.' : 'Chưa lấy được vị trí. Thử lại, hoặc chọn {{ $cap[2] }}.';
                    },
                    { timeout: 10000, maximumAge: 600000 },
                );
            },
        }"
    >
        @if ($hoiLai)
            <p>Giao đến {{ Str::lcfirst($dangXem['ten']) }}? <button type="button" class="chu-lien-ket" style="border: 0; background: none; padding: 10px 4px" x-on:click="$root.querySelector('select').focus()">Đổi</button></p>
        @endif
        <button type="button" class="nut nut-vien" x-on:click="tim()" x-bind:disabled="cho">
            <svg class="bt" aria-hidden="true"><use href="#i-ghim"/></svg><span x-text="cho ? 'Đang tìm vị trí…' : 'Dùng vị trí của tôi'">Dùng vị trí của tôi</span>
        </button>
        <label class="o">
            <span>{{ $cap[0] }}</span>
            <select wire:model.live="tinh">
                <option value="">Chọn {{ Str::lcfirst($cap[0]) }}</option>
                @foreach (TinhPhuong::tinh() as $ma => $ten)
                    <option value="{{ $ma }}">{{ $ten }}</option>
                @endforeach
            </select>
        </label>
        <label class="o">
            <span>{{ $cap[1] }}</span>
            <select wire:model.live="phuong" wire:key="phuong-{{ $tinh }}" @disabled($tinh === '')>
                <option value="">Chọn {{ Str::lcfirst($cap[1]) }}</option>
                {{-- Ten truoc, loai sau, de go chu dau la nhay toi dung cho. --}}
                @foreach (TinhPhuong::phuong((int) $tinh) as $ma => $ten)
                    <option value="{{ $ma }}">{{ preg_replace('/^(Phường|Xã|Đặc khu) (.+)$/u', '$2 ($1)', $ten) }}</option>
                @endforeach
            </select>
        </label>
        <p class="phu" role="status">{{ $thongBao }}</p>
        <p class="loi" role="alert" x-text="loi" wire:ignore></p>
        <p class="loi" role="alert">{{ $ngoaiVung ? 'Nơi này cách mọi cửa hàng từ '.DanhMucWeb::banKinhGiao().' km trở lên nên chưa giao được.' : '' }}</p>
    </div>

    @if ($gon)
            <form method="dialog"><button class="nut nut-chinh">Xong</button></form>
        </dialog>
    @endif
</div>
