<x-filament-panels::page>
    <div style="max-width: 32rem; width: 100%; display: flex; flex-direction: column; gap: 1rem">
        @error('ca')
            <p role="alert" style="color: var(--danger-600); font-weight: 600">{{ $message }}</p>
        @enderror

        @if ($ketQua !== '')
            <p role="status" style="font-weight: 600">{{ $ketQua }}</p>
        @endif

        @if ($ca)
            <x-filament::section heading="Đang trong ca">
                <dl style="display: grid; grid-template-columns: auto 1fr; gap: .5rem 1rem; margin-bottom: 1.5rem">
                    <dt>Cửa hàng</dt>
                    <dd style="font-weight: 600" translate="no">{{ $ca->donVi->name }}</dd>
                    <dt>Mở lúc</dt>
                    <dd style="font-weight: 600">{{ $ca->mo_luc->timezone(\App\Filament\Resources\SanPham\Schemas\SanPhamForm::MUI_GIO)->format('H:i d/m/Y') }}</dd>
                    <dt>Tiền đầu ca</dt>
                    <dd style="font-weight: 600">{{ \App\Modules\Nen\Support\TienIch::tien($ca->tien_dau_ca, \App\Modules\Nen\Models\OrgUnit::tienTeCua($ca->don_vi_id)) }}</dd>
                </dl>

                @if ($ca->quaNgay())
                    <p role="alert" style="margin-bottom: 1rem; font-weight: 600; color: var(--warning-600)">{{ $ca->nhacDongCa() }}</p>
                @endif

                @if ($ca->don_vi_id !== $cuaHang?->id)
                    <p role="status" style="margin-bottom: 1rem; font-weight: 600">
                        Ca này mở ở <span translate="no">{{ $ca->donVi->name }}</span>, không phải nơi bạn đang làm. Muốn mở ca ở nơi khác thì đóng ca này trước.
                    </p>
                @endif

                <div style="display: flex; flex-direction: column; gap: 1rem">
                    <p>Tiền phải có trong két: <strong>{{ \App\Modules\Nen\Support\TienIch::tien($duKien, \App\Modules\Nen\Models\OrgUnit::tienTeCua($ca->don_vi_id)) }}</strong></p>
                    <div>
                        <label for="dem-duoc">Tiền đếm được ({{ \App\Modules\Nen\Support\TienIch::kyHieu(\App\Modules\Nen\Models\OrgUnit::tienTeCua($ca->don_vi_id)) }})</label>
                        <x-filament::input.wrapper style="margin-top: .5rem">
                            <x-filament::input id="dem-duoc" type="text" inputmode="numeric" wire:model.live.debounce.400ms="demDuoc" autocomplete="off" style="font-size: 1.25rem" />
                        </x-filament::input.wrapper>
                        @if ($chenh !== null)
                            <p role="status" style="margin-top: .5rem; font-weight: 600">{{ $chenh }}</p>
                        @endif
                    </div>
                    <div>
                        <label for="ghi-chu">Ghi chú (nếu thừa hay thiếu)</label>
                        <x-filament::input.wrapper style="margin-top: .5rem">
                            <x-filament::input id="ghi-chu" type="text" wire:model="ghiChu" maxlength="255" autocomplete="off" />
                        </x-filament::input.wrapper>
                    </div>
                    <div>{{ ($this->dongCa)(['ca' => $ca->id]) }}</div>
                </div>
            </x-filament::section>
        @elseif ($cuaHang)
            @php($tieuDeMoCa = new \Illuminate\Support\HtmlString('Mở ca ở <span translate="no">'.e($cuaHang->name).'</span>'))
            <x-filament::section :heading="$tieuDeMoCa">
                <form wire:submit="mo" style="display: flex; flex-direction: column; gap: 1rem">
                    <div>
                        <label for="tien-dau-ca">Tiền đầu ca ({{ \App\Modules\Nen\Support\TienIch::kyHieu(\App\Modules\Nen\Models\OrgUnit::tienTeCua($cuaHang->id)) }})</label>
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

        @if ($thuHo->isNotEmpty())
            <x-filament::section heading="Tiền thu hộ chưa vào ca">
                @if ($ca?->don_vi_id !== $cuaHang->id)
                    <p role="status" style="margin-bottom: .75rem">Mở ca ở <span translate="no">{{ $cuaHang->name }}</span> rồi mới nhận được.</p>
                @endif
                <ul style="display: flex; flex-direction: column; gap: 1rem">
                    @foreach ($thuHo as $k)
                        <li wire:key="thu-ho-{{ $k->id }}" style="display: flex; flex-wrap: wrap; gap: .5rem 1rem; justify-content: space-between; align-items: center">
                            <span>
                                <strong>{{ \App\Modules\Nen\Support\TienIch::ma($k->don_hang_id) }} · {{ \App\Modules\Nen\Support\TienIch::tien($k->so_tien, \App\Modules\Nen\Models\OrgUnit::tienTeCua($cuaHang->id)) }}</strong>
                                <span style="display: block">{{ $k->nguoi_giao ?? 'Không rõ người giao' }} · {{ \Illuminate\Support\Carbon::parse($k->thanh_toan_luc)->timezone(\App\Filament\Resources\SanPham\Schemas\SanPhamForm::MUI_GIO)->format('H:i d/m') }}</span>
                            </span>
                            @if ($ca?->don_vi_id === $cuaHang->id)
                                <x-filament::button wire:click="nhanThuHo({{ $k->id }})" wire:confirm="Đã cầm đủ tiền? Nhận vào ca rồi thì không trả ra được." wire:loading.attr="disabled" size="lg">Nhận vào ca</x-filament::button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
