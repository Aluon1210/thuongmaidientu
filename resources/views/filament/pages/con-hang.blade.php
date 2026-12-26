<x-filament-panels::page>
    {{-- Tim xong thi boi den chu trong o: lan quet ke ghi de. --}}
    <form wire:submit="tim" x-on:submit="$refs.o.select()" style="display: flex; gap: .5rem; flex-wrap: wrap; align-items: end">
        <div style="flex: 1 1 16rem">
            <label for="o-tim">Quét mã hoặc gõ tên rồi nhấn Enter</label>
            <x-filament::input.wrapper style="margin-top: .5rem">
                <x-filament::input id="o-tim" x-ref="o" type="search" wire:model="tuKhoa" maxlength="255" autocomplete="off" autofocus />
            </x-filament::input.wrapper>
        </div>
        <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">Tìm</x-filament::button>
    </form>

    <div role="status" aria-live="polite" style="font-weight: 600">{{ $thongBao }}</div>

    @if (count($matHang) > 1)
        <x-filament::section heading="Chọn mặt hàng" :description="count($matHang) >= \App\Support\TraCuuConHang::TOI_DA ? 'Chỉ hiện '.\App\Support\TraCuuConHang::TOI_DA.' mặt hàng đầu, gõ rõ hơn nếu chưa thấy.' : null">
            <div style="display: flex; flex-direction: column; align-items: flex-start; gap: .5rem">
                @foreach ($matHang as $hang)
                    <x-filament::button wire:key="hang-{{ $hang['bien_the_id'] }}" wire:click="xem({{ $hang['bien_the_id'] }})"
                        :color="($dangXem['bien_the_id'] ?? null) === $hang['bien_the_id'] ? 'primary' : 'gray'" style="text-align: left">
                        {{ $hang['ten'] }} · {{ $hang['ma_hang'] }}{{ $hang['ngung_ban'] ? ' · ngừng bán' : '' }}
                    </x-filament::button>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    @if ($dangXem)
        {{-- Chon trong danh sach dai thi ket qua nam ngoai man hinh: cuon toi. --}}
        <div wire:key="xem-{{ $dangXem['bien_the_id'] }}" x-data x-init="{{ count($matHang) > 1 ? '$el.scrollIntoView()' : '' }}" style="scroll-margin-top: 5rem">
            <h2 style="font-weight: 700; font-size: 1.125rem">{{ $dangXem['ten'] }} · {{ $dangXem['ma_hang'] }}</h2>
            <p>
                @if ($dangXem['cua_hang'] === [])
                    Không cửa hàng nào còn mặt hàng này.
                @elseif ($dangXem['xep_theo'] === 'ten')
                    Nơi đang làm chưa có tọa độ nên danh sách xếp theo tên.
                @else
                    Gần nhất đứng trước.
                @endif
            </p>
        </div>

        @foreach ($dangXem['cua_hang'] as $cuaHang)
            <x-filament::section :heading="$cuaHang['ten']">
                <div style="display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; align-items: center">
                    <strong>Còn {{ $cuaHang['so_con'] }}</strong>
                    @if ($cuaHang['la_noi_dang_lam'])
                        <x-filament::badge>Nơi bạn đang làm</x-filament::badge>
                    @endif
                    @if ($cuaHang['km'] !== null && ! $cuaHang['la_noi_dang_lam'])
                        <span>Cách {{ number_format($cuaHang['km'], 1, ',', '.') }} km</span>
                    @endif
                    @if ($cuaHang['dia_chi'])<span translate="no">{{ $cuaHang['dia_chi'] }}</span>@else<span>Chưa có địa chỉ</span>@endif
                    @if ($cuaHang['dien_thoai'])
                        <x-filament::link :href="'tel:'.$cuaHang['dien_thoai']" icon="heroicon-o-phone">{{ $cuaHang['dien_thoai'] }}</x-filament::link>
                    @else
                        <span>Chưa có điện thoại</span>
                    @endif
                </div>
            </x-filament::section>
        @endforeach
    @endif
</x-filament-panels::page>
