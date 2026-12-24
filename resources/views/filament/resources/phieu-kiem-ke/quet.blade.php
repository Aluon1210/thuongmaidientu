<x-filament::section>
    {{-- Khong dung wire:model va xoa o ngay tren trinh duyet: quet lien tiep khong bi phan hoi cu de len. --}}
    {{-- ++luot: Livewire gop cac loi goi giong het nhau dang cho gui, quet trung ma se mat luot. --}}
    <div wire:ignore x-data="{ luot: 0 }">
        <label for="o-quet">Quét mã vạch hoặc gõ mã hàng rồi nhấn Enter</label>
        <x-filament::input.wrapper style="margin-top: .5rem">
            <x-filament::input
                id="o-quet"
                type="text"
                autocomplete="off"
                autofocus
                x-on:keydown.enter.prevent="const ma = $el.value.trim(); $el.value = ''; if (ma) $wire.quet(ma, ++luot)"
            />
        </x-filament::input.wrapper>
    </div>
    <p role="status" aria-live="polite" style="margin-top: .5rem; font-weight: 600">{{ $vuaQuet }}</p>
</x-filament::section>
