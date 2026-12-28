<x-filament-panels::page>
    @php
        $ketQua = $this->ketQua;
        $noiNhap = $this->noiNhap();
        $tenNoi = $noiNhap[(int) $donViId] ?? null;
        $nhapDuoc = $ketQua !== null && $ketQua['loi'] === [] && $tenNoi !== null;
        $so = fn (string $chu): string => ctype_digit($chu) ? number_format((float) $chu, 0, ',', '.') : $chu;
        $tongSoLuong = $nhapDuoc ? array_sum(array_map(fn (array $d): int => (int) $d['so_luong'], $ketQua['dong'])) : 0;
        $tongGiaTri = $nhapDuoc ? array_sum(array_map(fn (array $d): int => (int) $d['so_luong'] * (int) $d['gia_von'], $ketQua['dong'])) : 0;
    @endphp

    <x-filament::section heading="Chọn tệp" description="Dùng cho mặt hàng đã có trên hệ thống và chưa từng nhập xuất ở nơi nhận. Chưa bấm Ghi tồn thì chưa ghi gì.">
        <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; justify-items: start;">
            <x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" wire:click="taiMau">Tải tệp mẫu</x-filament::button>

            <div style="width: 100%; max-width: 24rem;">
                <label for="noi-nhap">Nơi nhập tồn</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="noi-nhap" wire:model.live="donViId">
                        <option value="">Chọn cửa hàng hoặc kho</option>
                        @foreach ($noiNhap as $id => $ten)
                            <option value="{{ $id }}">{{ $ten }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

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
                @elseif ($tenNoi === null)
                    <div role="alert" style="color: #b45309;">Chọn nơi nhập tồn.</div>
                @else
                    <div>{{ count($ketQua['dong']) }} dòng, tổng số lượng {{ $so((string) $tongSoLuong) }}, tổng giá trị {{ $so((string) $tongGiaTri) }} đ, không có lỗi.</div>
                @endif

                @if ($ketQua['dong'] !== [])
                    <div style="overflow: auto; max-height: 30rem;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr>
                                    <th style="padding: 0.25rem 0.5rem; text-align: left;">Dòng</th>
                                    <th style="padding: 0.25rem 0.5rem; text-align: left;">Mặt hàng</th>
                                    <th style="padding: 0.25rem 0.5rem; text-align: right;">Số lượng</th>
                                    <th style="padding: 0.25rem 0.5rem; text-align: right;">Giá vốn</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- Dong sai len truoc de khong phai cuon tim. --}}
                                @foreach (array_intersect_key($ketQua['dong'], $ketQua['loi']) + $ketQua['dong'] as $soDong => $d)
                                    <tr wire:key="dong-{{ $soDong }}" style="border-top: 1px solid rgb(148 163 184 / .35); vertical-align: top;">
                                        <td style="padding: 0.25rem 0.5rem;">{{ $soDong }}</td>
                                        <td style="padding: 0.25rem 0.5rem; overflow-wrap: anywhere;">
                                            {{ $d['ten'] !== '' ? $d['ten'] : $d['ma'] }}
                                            @if (isset($ketQua['loi'][$soDong]))
                                                <div style="color: #dc2626;">{{ implode(' ', $ketQua['loi'][$soDong]) }}</div>
                                            @endif
                                        </td>
                                        <td style="padding: 0.25rem 0.5rem; text-align: right;">{{ $so($d['so_luong']) }}</td>
                                        <td style="padding: 0.25rem 0.5rem; text-align: right;">{{ $so($d['gia_von']) }}</td>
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
        <x-filament::button wire:click="nhap" wire:loading.attr="disabled" wire:target="nhap, tep, donViId" :disabled="! $nhapDuoc"
            wire:confirm="Ghi tồn đầu kỳ vào {{ $tenNoi }}? Ghi rồi không nhập lại được.">Ghi tồn</x-filament::button>
    </div>
</x-filament-panels::page>
