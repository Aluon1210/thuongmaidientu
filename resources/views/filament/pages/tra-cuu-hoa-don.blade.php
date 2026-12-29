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
            Còn đơn cũ hơn, chỉ hiện {{ \App\Modules\DonTrucTuyen\Support\TraCuuHoaDon::TOI_DA }} đơn mới nhất.
        @endif
    </div>

    @foreach ($don as $hoaDon)
        <x-filament::section :heading="$hoaDon['ma'].' · '.$hoaDon['cua_hang']" :description="'Mua lúc '.$hoaDon['ngay_mua']" wire:key="don-{{ $hoaDon['ma'] }}">
            <ul style="display: flex; flex-direction: column; gap: 1rem">
                @foreach ($hoaDon['mon'] as $mon)
                    <li style="display: flex; flex-wrap: wrap; gap: .5rem 1rem; align-items: center">
                        <strong style="flex: 1 1 14rem">{{ $mon['ten'] }} × {{ $mon['so_luong'] }}</strong>
                        @if ($mon['so_seri'])
                            <span style="overflow-wrap: anywhere">Sê-ri: <span translate="no">{{ $mon['so_seri'] }}</span></span>
                        @endif
                        @if ($mon['da_tra'] > 0)
                            <x-filament::badge color="warning">Đã trả {{ $mon['da_tra'] }}</x-filament::badge>
                        @endif
                        @include('filament.partials.bao-hanh')
                        @if ($mon['con_bao_hanh'] && $mon['so_luong'] === 1 && $mon['da_tra'] === 0 && auth()->user()->can('Create:PhieuBaoHanh'))
                            <x-filament::button tag="a" size="sm" :href="\App\Modules\BaoHanh\Filament\Resources\PhieuBaoHanhResource::getUrl('create', ['hoa_don' => $hoaDon['ma']])">Tiếp nhận bảo hành</x-filament::button>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if (in_array($hoaDon['ma'], $inDuoc, true))
                <div style="margin-top: 1rem">
                    @include('filament.partials.in-hoa-don', ['ma' => $hoaDon['ma'], 'nhan' => 'In lại'])
                </div>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
