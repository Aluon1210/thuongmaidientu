<x-filament-panels::page>
    <label style="display: block; max-width: 320px">
        <span>Cửa hàng</span>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="donVi">
                @foreach ($this->dsCuaHang() as $donVi)
                    <option value="{{ $donVi->id }}" translate="no">{{ $donVi->name }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </label>

    @php($tongHop = $this->tongHop())
    <p role="status">
        @if ($tongHop['chi_tieu'] === null)
            Cửa hàng này chưa được đặt chỉ tiêu tháng này.
        @else
            Chỉ tiêu cửa hàng tháng này: <b>{{ \App\Modules\Nen\Support\TienIch::tien($tongHop['chi_tieu'], $this->tienTe()) }}</b>,
            đã chia cho nhân viên: <b>{{ \App\Modules\Nen\Support\TienIch::tien($tongHop['da_chia'], $this->tienTe()) }}</b>.
        @endif
    </p>

    {{ $this->table }}
</x-filament-panels::page>
