<x-filament-panels::page>
    <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end">
        <label style="flex: 1 1 200px; max-width: 260px">
            <span>Kỳ</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="ky">
                    @foreach (\App\Modules\BaoCao\Support\BaoCaoBanHang::KY as $gia => $nhan)
                        <option value="{{ $gia }}">{{ $nhan }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        @if ($ky === 'khac')
            <label style="flex: 1 1 160px; max-width: 200px">
                <span>Từ ngày</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live.blur="tu" />
                </x-filament::input.wrapper>
            </label>
            <label style="flex: 1 1 160px; max-width: 200px">
                <span>Đến ngày</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live.blur="den" />
                </x-filament::input.wrapper>
            </label>
        @endif
    </div>

    @php($cuaToi = $this->cuaToi())
    <p role="status">
        Bạn đã bán <b>{{ $cuaToi['so_don'] }} đơn</b>, doanh số <b>{{ number_format($cuaToi['tien'], 0, ',', '.') }}đ</b> trong kỳ này
        (đã trừ hàng trả lại).
    </p>
</x-filament-panels::page>
