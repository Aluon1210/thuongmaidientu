<label class="vi-tri">
    <svg class="bt" aria-hidden="true"><use href="#i-ghim"/></svg>
    <span class="vi-tri__chu">
        <small>Giao đến</small>
        <select wire:model.live="khuVuc" aria-label="Khu vực giao hàng">
            @foreach (\App\Modules\DonTrucTuyen\Support\DanhMucWeb::KHU_VUC as $maKhu => [$tenKhu])
                <option value="{{ $maKhu }}">{{ $tenKhu }}</option>
            @endforeach
        </select>
    </span>
</label>
