{{-- Lich su mua cua khach ($lichSu tu LichSuMua::cua). Don ngoai pham vi khong co tien va trang thai: hien gach. --}}
@php($tien = fn (?int $so, string $tienTe): string => $so === null ? '—' : \App\Modules\Nen\Support\TienIch::tien($so, $tienTe))
<div style="display: flex; flex-direction: column; gap: 1rem">
    <h2 style="font-weight: 700; font-size: 1.125rem">Lịch sử mua</h2>

    @if ($lichSu['don'] === [])
        <p>Chưa có đơn nào xem được.</p>
    @endif
    @if ($lichSu['con_nua'])
        <p>Còn đơn cũ hơn, chỉ hiện {{ \App\Modules\KhachHang\Support\LichSuMua::TOI_DA }} đơn mới nhất.</p>
    @endif

    @foreach ($lichSu['don'] as $don)
        <x-filament::section :heading="$don['ma'].' · '.$don['cua_hang']" :description="$don['ngay']" wire:key="don-{{ $don['ma'] }}">
            <p style="margin-bottom: 1rem">Trạng thái: <strong>{{ $don['trang_thai'] ?? '—' }}</strong> · Tổng tiền: <strong>{{ $tien($don['tong_tien'], $don['tien_te']) }}</strong></p>
            <ul style="display: flex; flex-direction: column; gap: 1rem">
                @foreach ($don['mon'] as $mon)
                    <li style="display: flex; flex-wrap: wrap; gap: .5rem 1rem; align-items: center">
                        <strong style="flex: 1 1 14rem">{{ $mon['ten'] }} × {{ $mon['so_luong'] }}</strong>
                        <span>Đơn giá: {{ $tien($mon['don_gia'] ?? null, $don['tien_te']) }}</span>
                        @if ($mon['so_seri'])
                            <span style="overflow-wrap: anywhere">Sê-ri: <span translate="no">{{ $mon['so_seri'] }}</span></span>
                        @endif
                        @if ($mon['da_tra'] > 0)
                            <x-filament::badge color="warning">Đã trả {{ $mon['da_tra'] }}</x-filament::badge>
                        @endif
                        {{-- Don chua hoan thanh khong co bao hanh: ghi "Khong bao hanh" se sai. --}}
                        @if ($don['trang_thai'] === null || $don['trang_thai'] === \App\Modules\DonTrucTuyen\Support\DonCuaKhach::TRANG_THAI['hoan_thanh'])
                            @include('filament.partials.bao-hanh')
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endforeach
</div>
