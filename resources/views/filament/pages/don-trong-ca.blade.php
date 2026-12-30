<x-filament-panels::page>
    <div style="max-width: 48rem; width: 100%; display: flex; flex-direction: column; gap: 1rem">
        @if (! $cuaHang)
            <p role="status" style="font-weight: 600">{{ $lyDo }}</p>
        @else
            <p style="font-weight: 600" translate="no">{{ $cuaHang->name }}</p>
            @if ($ca->quaNgay())
                @include('filament.partials.ca-qua-ngay', ['cau' => $ca->nhacDongCa('trả hàng').' Đơn của ca này không hủy được, chỉ trả hàng.'])
            @endif

            @forelse ($don as $d)
                <x-filament::section wire:key="don-{{ $d->id }}">
                    <div style="display: flex; flex-wrap: wrap; gap: .5rem 1rem; justify-content: space-between; align-items: baseline">
                        <strong>{{ $d->ma() }} · {{ $d->hoan_thanh_luc?->timezone('Asia/Ho_Chi_Minh')->format('H:i') }}</strong>
                        <strong>{{ \App\Modules\Nen\Support\TienIch::tien($d->tong_tien, \App\Modules\Nen\Models\OrgUnit::tienTeCua($d->don_vi_id)) }}</strong>
                    </div>
                    <p style="margin-top: .5rem">{{ $d->chiTiet->map(fn ($m) => $m->so_luong.' × '.$m->ten_hang)->implode(', ') }}</p>
                    @php($goc = $d->getAttribute('don_goc_id'))
                    @if (($cachTra[$d->id] ?? '') !== '') <p style="margin-top: .25rem">{{ $goc ? 'Đã hoàn' : 'Đã thu' }}: {{ $cachTra[$d->id] }}</p> @endif
                    <div style="margin-top: .75rem">
                        @if ($goc)
                            <p style="font-weight: 600">Đơn trả của {{ \App\Modules\Nen\Support\TienIch::ma((int) $goc) }} · {{ $d->getAttribute('ghi_chu') }}</p>
                        @elseif (in_array($d->id, $daCoTra, true))
                            <p style="font-weight: 600">Đã có trả hàng, không hủy được.</p>
                        @elseif ($d->trang_thai === 'hoan_thanh')
                            @if (! $ca->quaNgay()) {{ ($this->huyDon)(['don' => $d->id]) }} @endif
                        @else
                            <p style="font-weight: 600; color: var(--danger-600)">Đã hủy · {{ $d->ly_do_huy }}</p>
                        @endif
                    </div>
                </x-filament::section>
            @empty
                <p>Ca này chưa có đơn nào.</p>
            @endforelse
        @endif
    </div>
</x-filament-panels::page>
