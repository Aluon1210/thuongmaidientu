<x-filament-panels::page>
    @php($tien = fn (int $so) => \App\Modules\Nen\Support\TienIch::tien($so, $tienTe))

    @if ($so === null)
        <p role="status" style="font-weight: 600">Phạm vi đang làm việc không có cửa hàng nào.</p>
    @else
        <div style="display: flex; flex-wrap: wrap; gap: 1rem">
            <label style="flex: 1 1 14rem">Cửa hàng
                <x-filament::input.wrapper style="margin-top: .25rem">
                    <x-filament::input.select wire:model.live="donVi">
                        @foreach ($cacCuaHang as $id => $ten)
                            <option value="{{ $id }}">{{ $ten }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <label style="flex: 1 1 9rem">Từ ngày
                <x-filament::input.wrapper style="margin-top: .25rem"><x-filament::input type="date" wire:model.live="tu" /></x-filament::input.wrapper>
            </label>
            <label style="flex: 1 1 9rem">Đến ngày
                <x-filament::input.wrapper style="margin-top: .25rem"><x-filament::input type="date" wire:model.live="den" /></x-filament::input.wrapper>
            </label>
        </div>

        <x-filament::section>
            <dl style="display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: 1rem">
                @foreach (['Tồn đầu' => $so['ton_dau'], 'Thu' => $so['thu'], 'Chi' => $so['chi'], 'Tồn cuối' => $so['ton_cuoi']] as $nhan => $so_tien)
                    <div>
                        <dt>{{ $nhan }}</dt>
                        <dd style="font-size: 1.25rem; font-weight: 700">{{ $tien($so_tien) }}</dd>
                    </div>
                @endforeach
            </dl>
            <p style="margin-top: 1rem">Chuyển khoản, thẻ, QR: <strong>{{ $tien($so['khong_tien_mat']) }}</strong> (không nằm trong quỹ). Tổng dòng tiền: <strong>{{ $tien($so['thu'] - $so['chi'] + $so['khong_tien_mat']) }}</strong>.</p>
            <p style="margin-top: .25rem; color: var(--gray-500)">Tồn đầu là tiền trong két lúc bắt đầu kỳ, tính theo tiền đầu ca của các ca trong kỳ.</p>
        </x-filament::section>

        {{ $this->table }}

        @if ($so['ca'] !== [])
            <x-filament::section heading="Két theo ca">
                <ul style="display: flex; flex-direction: column; gap: .75rem">
                    @foreach ($so['ca'] as $ca)
                        <li>
                            <strong>{{ $ca['thu_ngan'] }}</strong> · mở {{ \Illuminate\Support\Carbon::parse($ca['mo_luc'], 'UTC')->timezone(\App\Modules\BanTaiQuay\Support\SoQuy::GIO)->format('H:i d/m') }}
                            <span style="display: block">Đầu ca {{ $tien($ca['dau_ca']) }} · phải có {{ $tien($ca['phai_co']) }} · đếm được {{ $ca['dem_duoc'] === null ? 'chưa đếm' : $tien($ca['dem_duoc']) }} · {{ $ca['chenh_lech'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
