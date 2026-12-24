<x-filament-panels::page>
    {{-- Tim xong thi boi den chu trong o: lan quet ke ghi de. --}}
    <form wire:submit="tim" x-on:submit="$refs.o.select()" style="display: flex; gap: .5rem; flex-wrap: wrap; align-items: end">
        <div style="flex: 1 1 16rem">
            <label for="o-tim">Số điện thoại, mã hóa đơn hoặc số sê-ri, rồi nhấn Enter</label>
            <x-filament::input.wrapper style="margin-top: .5rem">
                <x-filament::input id="o-tim" x-ref="o" type="search" wire:model="tuKhoa" maxlength="100" autocomplete="off" autofocus />
            </x-filament::input.wrapper>
        </div>
        <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">Tìm</x-filament::button>
    </form>

    <div role="status" aria-live="polite" style="font-weight: 600">
        {{ $thongBao }}
        @if ($don !== [])
            Tìm thấy {{ count($don) }} hóa đơn.
        @endif
        @if ($conNua)
            Còn đơn cũ hơn, chỉ hiện {{ \App\Support\TraCuuHoaDon::TOI_DA }} đơn mới nhất.
        @endif
    </div>

    @foreach ($don as $hoaDon)
        <x-filament::section :heading="$hoaDon['ma'].' · '.$hoaDon['cua_hang']" :description="'Mua lúc '.$hoaDon['ngay_mua']" wire:key="don-{{ $hoaDon['ma'] }}">
            <ul style="display: flex; flex-direction: column; gap: 1rem">
                @foreach ($hoaDon['mon'] as $mon)
                    <li style="display: flex; flex-wrap: wrap; gap: .5rem 1rem; align-items: center">
                        <strong style="flex: 1 1 14rem">{{ $mon['ten'] }} × {{ $mon['so_luong'] }}</strong>
                        @if ($mon['so_seri'])
                            <span style="overflow-wrap: anywhere">Sê-ri: {{ $mon['so_seri'] }}</span>
                        @endif
                        @if ($mon['da_tra'] > 0)
                            <x-filament::badge color="warning">Đã trả {{ $mon['da_tra'] }}</x-filament::badge>
                        @endif
                        @if ($mon['con_bao_hanh'] === null)
                            <x-filament::badge color="gray">Không bảo hành</x-filament::badge>
                        @elseif ($mon['con_bao_hanh'])
                            <x-filament::badge color="success">Còn bảo hành đến {{ $mon['bao_hanh_den'] }}</x-filament::badge>
                        @else
                            <x-filament::badge color="danger">Hết hạn ngày {{ $mon['bao_hanh_den'] }}</x-filament::badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
