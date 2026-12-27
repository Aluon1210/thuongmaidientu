<x-filament-panels::page>
    <div style="display: flex; flex-wrap: wrap; gap: 12px">
        <label style="flex: 1 1 160px; max-width: 220px">
            <span>Tháng</span>
            <x-filament::input.wrapper>
                <x-filament::input type="month" wire:model.live.blur="thang" />
            </x-filament::input.wrapper>
        </label>
        @if ($nhanVien === '' && count($dsCuaHang = $this->dsCuaHang()) > 1)
            <label style="flex: 1 1 220px; max-width: 360px">
                <span>Cửa hàng</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="cuaHang">
                        @foreach ($dsCuaHang as $id => $ten)
                            <option value="{{ $id }}">{{ $ten }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
        @endif
        <label style="flex: 1 1 220px; max-width: 360px">
            <span>Nhân viên</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="nhanVien">
                    <option value="">Cả cửa hàng</option>
                    @foreach ($this->dsNhanVien() as $id => $ten)
                        <option value="{{ $id }}">{{ $ten }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
    </div>

    @if ($tong = $this->tong())
        <p role="status">Tổng tháng: <b>{{ $tong['so_ngay'] }} ngày</b>, <b>{{ \App\Modules\Nen\Support\BangCong::gio($tong['so_phut']) }}</b>, chưa tính lượt chưa tan.</p>
    @else
        <p>Tổng tháng của từng người có phân công ở cửa hàng, chưa tính lượt chưa tan. Bấm một dòng để xem từng lượt.</p>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
