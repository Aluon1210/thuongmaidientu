<x-filament-panels::page>
    <div style="max-width: 48rem; width: 100%; display: flex; flex-direction: column; gap: 1rem">
        @if (! $cuaHang)
            <p role="status" style="font-weight: 600">{{ $lyDo }}</p>
        @else
            <p style="font-weight: 600">{{ $cuaHang->name }}</p>

            @forelse ($don as $d)
                <x-filament::section wire:key="don-{{ $d->id }}">
                    <div style="display: flex; flex-wrap: wrap; gap: .5rem 1rem; justify-content: space-between; align-items: baseline">
                        <strong>{{ $d->ma() }} · {{ $d->hoan_thanh_luc?->timezone('Asia/Ho_Chi_Minh')->format('H:i') }}</strong>
                        <strong>{{ \App\Modules\Nen\Support\TienIch::tien($d->tong_tien) }}</strong>
                    </div>
                    <p style="margin-top: .5rem">{{ $d->chiTiet->map(fn ($m) => $m->so_luong.' × '.$m->ten_hang)->implode(', ') }}</p>
                    @isset($cachTra[$d->id]) <p style="margin-top: .25rem">Đã thu: {{ $cachTra[$d->id] }}</p> @endisset
                    <div style="margin-top: .75rem">
                        @if ($d->trang_thai === 'hoan_thanh')
                            {{ ($this->huyDon)(['don' => $d->id]) }}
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
