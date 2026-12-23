<p class="thong-bao" role="status">{{ $thongBao }}</p>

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
                        <b class="so">{{ $bt['con'] ? number_format($bt['gia'], 0, ',', '.').'đ' : 'Hết hàng' }}</b>
                    </button>
                </li>
            @endforeach
        </ul>
    </dialog>
@endif
