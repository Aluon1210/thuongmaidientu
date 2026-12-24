{{-- Khong dung wire:model va xoa o ngay tren trinh duyet: quet lien tiep khong bi phan hoi cu xoa mat ma dang go. --}}
{{-- ++luot: Livewire gop cac loi goi giong het nhau dang cho gui, quet trung ma se mat luot. --}}
<div wire:ignore x-data="{ luot: 0 }">
    <label for="o-quet" class="fi-fo-field-label">
        <span class="fi-fo-field-label-content">Quét mã hoặc gõ tên rồi nhấn Enter</span>
    </label>
    <x-filament::input.wrapper prefix-icon="heroicon-o-qr-code" style="margin-top: .5rem">
        <x-filament::input
            id="o-quet"
            type="text"
            autocomplete="off"
            x-on:keydown.enter.prevent="const ma = $el.value.trim(); $el.value = ''; if (ma) $wire.quetMa(ma, ++luot)"
        />
    </x-filament::input.wrapper>
</div>
