<x-filament-panels::page>
    @php
        $ketQua = $this->ketQua;
        $vuong = $this->vuong();
        $nhapDuoc = $ketQua !== null && $ketQua['loi'] === [] && $vuong === null;
        $cot = \App\Modules\SanPham\Actions\NhapTuTep::COT;
    @endphp

    <x-filament::section heading="Chọn tệp" description="Tải mẫu, điền mỗi dòng một biến thể, rồi tải lên. Chưa bấm Nhập thì chưa ghi gì.">
        <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; justify-items: start;">
            <x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" wire:click="taiMau">Tải tệp mẫu</x-filament::button>

            @if ($this->duocNhapTon())
                <div style="width: 100%; max-width: 24rem;">
                    <label for="noi-nhap">Nơi nhập tồn</label>
                    <x-filament::input.wrapper>
                        <x-filament::input.select id="noi-nhap" wire:model.live="donViId">
                            <option value="">Chọn cửa hàng hoặc kho</option>
                            @foreach ($this->noiNhap() as $id => $ten)
                                <option value="{{ $id }}">{{ $ten }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            @endif

            <div>
                <label for="tep-nhap">Tệp .xlsx (tối đa 5 MB)</label>
                <input id="tep-nhap" type="file" accept=".xlsx" wire:model="tep" style="display: block; max-width: 100%;">
                <div wire:loading wire:target="tep" role="status">Đang đọc tệp…</div>
                @error('tep')
                    <div role="alert" style="color: #dc2626;">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </x-filament::section>

    @if ($ketQua !== null)
        <x-filament::section heading="Xem trước">
            <div aria-live="polite" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.75rem;">
                @if ($ketQua['loi'] !== [])
                    <div role="alert" style="color: #dc2626;">
                        {{ isset($ketQua['loi'][0]) ? $ketQua['loi'][0][0] : 'Có '.count($ketQua['loi']).' dòng sai. Sửa trong tệp rồi tải lên lại.' }}
                    </div>
                @else
                    <div>{{ count($ketQua['dong']) }} biến thể, {{ count(array_unique(array_column($ketQua['dong'], 'khoa_sp'))) }} sản phẩm, không có lỗi.</div>
                @endif

                @if ($vuong !== null)
                    <div role="alert" style="color: #b45309;">{{ $vuong }}</div>
                @endif

                @if ($ketQua['dong'] !== [])
                    <div style="overflow: auto; max-height: 30rem;">
                        <table style="border-collapse: collapse; white-space: nowrap; font-size: 0.875rem;">
                            <thead>
                                <tr>
                                    <th style="padding: 0.25rem 0.5rem; text-align: left;">Dòng</th>
                                    <th style="padding: 0.25rem 0.5rem; text-align: left;">Lỗi</th>
                                    @foreach ($cot as $ten)
                                        <th style="padding: 0.25rem 0.5rem; text-align: left;">{{ $ten }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Dong sai len truoc de khong phai cuon tim. --}}
                                @foreach (array_intersect_key($ketQua['dong'], $ketQua['loi']) + $ketQua['dong'] as $so => $d)
                                    <tr wire:key="dong-{{ $so }}" style="border-top: 1px solid rgb(148 163 184 / .35);">
                                        <td style="padding: 0.25rem 0.5rem;">{{ $so }}</td>
                                        <td style="padding: 0.25rem 0.5rem; color: #dc2626; white-space: normal; {{ $ketQua['loi'] !== [] ? 'min-width: 12rem;' : '' }}">{{ implode(' ', $ketQua['loi'][$so] ?? []) }}</td>
                                        @foreach (array_keys($cot) as $khoa)
                                            <td style="padding: 0.25rem 0.5rem;">{{ $d[$khoa] }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </x-filament::section>
    @endif

    <div>
        <x-filament::button wire:click="nhap" wire:loading.attr="disabled" wire:target="nhap, tep" :disabled="! $nhapDuoc">Nhập</x-filament::button>
    </div>
</x-filament-panels::page>
