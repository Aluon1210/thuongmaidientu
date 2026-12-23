<x-filament-panels::page>
    @php
        $dong = $this->dong();
        $tong = array_sum(array_column($dong, 'so'));
        $inDuoc = $tong > 0 && $tong <= \App\Filament\Resources\SanPham\Pages\InTem::TOI_DA_MOI_LAN;
    @endphp

    <x-filament::section heading="Số tem mỗi biến thể">
        @forelse ($dong as $d)
            <div wire:key="bien-the-{{ $d['id'] }}" style="display: flex; gap: 1rem; align-items: center; justify-content: space-between; padding: 0.5rem 0;">
                <div style="min-width: 0; overflow-wrap: anywhere;">
                    <label for="so-tem-{{ $d['id'] }}">{{ $d['nhan'] }} · {{ $d['gia'] }}</label>
                    @if ($d['loi'])
                        <div role="alert" style="color: #dc2626; font-size: 0.875rem;">{{ $d['loi'] }}</div>
                    @endif
                </div>
                <x-filament::input.wrapper style="width: 6rem; flex-shrink: 0;" :disabled="(bool) $d['loi']">
                    <x-filament::input id="so-tem-{{ $d['id'] }}" type="number" inputmode="numeric" min="0"
                        :max="\App\Filament\Resources\SanPham\Pages\InTem::TOI_DA_MOI_BIEN_THE"
                        :disabled="(bool) $d['loi']" wire:model.live.debounce.500ms="soTem.{{ $d['id'] }}" />
                </x-filament::input.wrapper>
            </div>
        @empty
            <p>Sản phẩm chưa có biến thể nào.</p>
        @endforelse
    </x-filament::section>

    <x-filament::section heading="Xem trước" description="Tem cuộn 50×30 mm, mỗi hàng một tem. Trong hộp in, chọn máy in tem, để lề 'Không' và tỷ lệ 100%.">
        <div x-data style="display: grid; gap: 0.75rem; justify-items: start;">
            <div aria-live="polite">
                <span wire:loading.remove>
                    @if ($tong === 0)
                        Chọn ít nhất một tem để in.
                    @elseif (! $inDuoc)
                        Đang chọn {{ $tong }} tem. Tối đa {{ \App\Filament\Resources\SanPham\Pages\InTem::TOI_DA_MOI_LAN }} tem mỗi lần in.
                    @else
                        {{ $tong }} tem.
                    @endif
                </span>
                <span wire:loading>Đang cập nhật bản xem trước...</span>
            </div>

            <x-filament::button icon="heroicon-o-printer" :disabled="! $inDuoc" wire:loading.attr="disabled" x-on:click="$refs.banIn.contentWindow.print()">
                In tem
            </x-filament::button>

            @if ($inDuoc)
                <iframe x-ref="banIn" title="Bản xem trước tem" srcdoc="{{ $this->taiLieu() }}"
                    style="width: 100%; max-width: 62mm; height: 24rem; border: 1px solid #9ca3af; border-radius: 0.5rem;"></iframe>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
