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

@if ($this->hopChon)
    @php(['chon' => $bt, 'nhom' => $cacNhom] = $this->hopChon)
    <dialog
        class="hop-chon" aria-labelledby="chon-ten" wire:key="chon-{{ $chon }}" wire:ignore.self
        x-data x-init="$el.showModal()" x-on:close="$wire.dongChon()"
    >
        <div class="hop-chon__dau">
            <div>
                <h2 id="chon-ten">Chọn phiên bản</h2>
                <p class="phu" translate="no">{{ $this->chiTietChon['ten'] }}</p>
            </div>
            <form method="dialog"><button class="nut-tron" aria-label="Đóng"><svg class="bt" aria-hidden="true"><use href="#i-dong"/></svg></button></form>
        </div>
        <div class="hop-chon__than">
            @foreach ($cacNhom as $nhom)
                <div class="ct-chon" role="group" aria-labelledby="chon-nhom-{{ $loop->index }}" wire:key="chon-nhom-{{ $loop->index }}">
                    <b id="chon-nhom-{{ $loop->index }}">{{ $nhom['ten'] }}</b>
                    @foreach ($nhom['luaChon'] as $l)
                        <button type="button" wire:key="chon-{{ $loop->parent->index }}-{{ $loop->index }}" wire:click="$set('chonBt', {{ $l['id'] }})" aria-pressed="{{ $l['chon'] ? 'true' : 'false' }}" @disabled(! $l['con'])>
                            <span>{{ $l['nhan'] }}</span>
                            @if (! $l['con'])
                                <small>Hết quanh bạn</small>
                            @elseif ($nhom['ghiGia'])
                                <small class="so">{{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($l['gia']) }}</small>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endforeach
        </div>
        <p class="hop-chon__gia so" aria-live="polite">{{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($bt['gia']) }}</p>
        <button type="button" class="nut nut-chinh" wire:key="them-{{ $bt['id'] }}" wire:click="themBienThe({{ $bt['id'] }})" x-on:click="$el.closest('dialog').close()" wire:loading.attr="disabled" @disabled(! $bt['con'])>
            {{ $bt['con'] ? 'Thêm vào giỏ' : 'Hết quanh bạn' }}
        </button>
    </dialog>
@endif
