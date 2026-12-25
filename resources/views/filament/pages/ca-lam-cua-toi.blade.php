<x-filament-panels::page>
    <div style="max-width: 32rem; width: 100%; display: flex; flex-direction: column; gap: 1rem">
        @error('ca')
            <p role="alert" style="color: var(--danger-600); font-weight: 600">{{ $message }}</p>
        @enderror

        @if ($ca)
            <x-filament::section heading="Đang trong ca">
                <dl style="display: grid; grid-template-columns: auto 1fr; gap: .5rem 1rem; margin-bottom: 1.5rem">
                    <dt>Cửa hàng</dt>
                    <dd style="font-weight: 600">{{ $ca->donVi->name }}</dd>
                    <dt>Mở lúc</dt>
                    <dd style="font-weight: 600">{{ $ca->mo_luc->timezone(\App\Filament\Resources\SanPham\Schemas\SanPhamForm::MUI_GIO)->format('H:i d/m/Y') }}</dd>
                    <dt>Tiền đầu ca</dt>
                    <dd style="font-weight: 600">{{ \App\Modules\DonTrucTuyen\Support\DonCuaKhach::tien($ca->tien_dau_ca) }}</dd>
                </dl>

                @if ($ca->don_vi_id !== $cuaHang?->id)
                    <p role="status" style="margin-bottom: 1rem; font-weight: 600">
                        Ca này mở ở {{ $ca->donVi->name }}, không phải nơi bạn đang làm. Muốn mở ca ở nơi khác thì đóng ca này trước.
                    </p>
                @endif

                {{ ($this->dongCa)(['ca' => $ca->id]) }}
            </x-filament::section>
        @elseif ($cuaHang)
            <x-filament::section :heading="'Mở ca ở '.$cuaHang->name">
                <form wire:submit="mo" style="display: flex; flex-direction: column; gap: 1rem">
                    <div>
                        <label for="tien-dau-ca">Tiền đầu ca (đồng)</label>
                        <x-filament::input.wrapper :valid="! $errors->has('tienDauCa') && ! $errors->has('tien_dau_ca')" style="margin-top: .5rem">
                            <x-filament::input id="tien-dau-ca" type="text" inputmode="numeric" wire:model="tienDauCa" autocomplete="off" placeholder="0" style="font-size: 1.25rem" />
                        </x-filament::input.wrapper>
                        @error('tien_dau_ca')
                            <p role="alert" style="color: var(--danger-600); margin-top: .5rem">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-filament::button type="submit" size="xl">Mở ca</x-filament::button>
                </form>
            </x-filament::section>
        @else
            <p role="status" style="font-weight: 600">{{ $lyDo }}</p>
        @endif
    </div>
</x-filament-panels::page>
