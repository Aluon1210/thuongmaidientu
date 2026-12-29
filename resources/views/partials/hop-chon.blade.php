{{-- Vung role="status" o lai de trinh doc man hinh nghe duoc; dong ben trong thay moi moi lan bao. --}}
<div role="status">
    @if ($thongBao !== '')
        {{-- Tu tat sau 4 giay; dung chuot hay ban phim vao thi cho. --}}
        <div
            class="thong-bao" wire:key="bao-{{ $lanBao }}"
            x-data="{ hien: true, hen: null, dem() { this.hen = setTimeout(() => this.hien = false, 4000) } }"
            x-init="dem()" x-show="hien"
            x-on:mouseenter="clearTimeout(hen)" x-on:mouseleave="clearTimeout(hen); dem()"
            x-on:focusin="clearTimeout(hen)" x-on:focusout="clearTimeout(hen); dem()"
        >
            <span>{{ $thongBao }}</span>
            @if (\App\Modules\Nen\Settings\BusinessSettings::dangNhanDon())
                <a href="{{ route('gio-hang') }}">Xem giỏ hàng</a>
            @endif
            <button type="button" aria-label="Đóng thông báo" x-on:click="hien = false"><svg class="bt" aria-hidden="true"><use href="#i-dong"/></svg></button>
        </div>
    @endif
</div>

@if ($this->bienTheDeChon)
    <dialog
        class="hop-chon" aria-labelledby="chon-ten" wire:key="chon-{{ $chon }}" wire:ignore.self
        x-data x-init="$el.showModal()" x-on:close="$wire.dongChon()"
    >
        <div class="hop-chon__dau">
            <h2 id="chon-ten">Chọn phiên bản</h2>
            <form method="dialog"><button class="nut-tron" aria-label="Đóng"><svg class="bt" aria-hidden="true"><use href="#i-dong"/></svg></button></form>
        </div>
        <ul>
            @foreach ($this->bienTheDeChon as $bt)
                <li wire:key="bt-{{ $bt['id'] }}">
                    <button type="button" wire:click="themBienThe({{ $bt['id'] }})" x-on:click="$el.closest('dialog').close()" @disabled(! $bt['con'])>
                        <span>{{ $bt['ten'] }}</span>
                        <b class="so">{{ $bt['con'] ? number_format($bt['gia'], 0, ',', '.').'đ' : 'Hết quanh bạn' }}</b>
                    </button>
                </li>
            @endforeach
        </ul>
    </dialog>
@endif
