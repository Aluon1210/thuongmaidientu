<x-filament-panels::page>
    <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end">
        <label style="flex: 1 1 200px; max-width: 260px">
            <span>Kỳ</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="ky">
                    @foreach (\App\Modules\BaoCao\Support\BaoCaoBanHang::KY as $gia => $nhan)
                        <option value="{{ $gia }}">{{ $nhan }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        @if ($ky === 'khac')
            <label style="flex: 1 1 160px; max-width: 200px">
                <span>Từ ngày</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live.blur="tu" />
                </x-filament::input.wrapper>
            </label>
            <label style="flex: 1 1 160px; max-width: 200px">
                <span>Đến ngày</span>
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live.blur="den" />
                </x-filament::input.wrapper>
            </label>
        @endif
    </div>

    @php($cuaToi = $this->cuaToi())
    <p role="status">
        Bạn đã bán <b>{{ $cuaToi['so_don'] }} đơn</b>, doanh số <b>{{ \App\Modules\Nen\Support\TienIch::tien($cuaToi['tien'], $this->tienTe()) }}</b> trong kỳ này
        (đã trừ hàng trả lại).
    </p>

    @php($chiTieuCaNhan = $this->chiTieuCaNhan())
    <p role="status">
        @if ($chiTieuCaNhan['chi_tieu'] === null)
            Chỉ tiêu tháng này: <b>chưa được chia</b>. Doanh số cá nhân tháng này: <b>{{ \App\Modules\Nen\Support\TienIch::tien($chiTieuCaNhan['doanh_so'], $this->tienTe()) }}</b>.
        @else
            Chỉ tiêu tháng này: <b>{{ \App\Modules\Nen\Support\TienIch::tien($chiTieuCaNhan['chi_tieu'], $this->tienTe()) }}</b>,
            đã đạt <b>{{ \App\Modules\Nen\Support\TienIch::tien($chiTieuCaNhan['doanh_so'], $this->tienTe()) }}</b>
            (<b>{{ $chiTieuCaNhan['phan_tram'] === null ? '—' : number_format($chiTieuCaNhan['phan_tram'], 1) }}%</b>).
        @endif
    </p>

    <p role="status">
        Hoa hồng tạm tính tháng này: <b>{{ \App\Modules\Nen\Support\TienIch::tien($this->hoaHongThangNay(), $this->tienTe()) }}</b>.
        Có thể giảm khi khách trả hàng.
    </p>

    @php($chiTieuCuaHang = $this->chiTieuCuaHangDangQuanLy())
    @if ($chiTieuCuaHang !== null)
        <p role="status">
            Cửa hàng {{ $chiTieuCuaHang['ten'] }} (bạn đang quản lý) —
            @if ($chiTieuCuaHang['chi_tieu'] === null)
                chưa đặt chỉ tiêu tháng này. Doanh thu tháng này: <b>{{ \App\Modules\Nen\Support\TienIch::tien($chiTieuCuaHang['doanh_thu'], $chiTieuCuaHang['tien_te']) }}</b>.
            @else
                chỉ tiêu <b>{{ \App\Modules\Nen\Support\TienIch::tien($chiTieuCuaHang['chi_tieu'], $chiTieuCuaHang['tien_te']) }}</b>,
                đã đạt <b>{{ \App\Modules\Nen\Support\TienIch::tien($chiTieuCuaHang['doanh_thu'], $chiTieuCuaHang['tien_te']) }}</b>
                (<b>{{ $chiTieuCuaHang['phan_tram'] === null ? '—' : number_format($chiTieuCuaHang['phan_tram'], 1) }}%</b>).
            @endif
        </p>
    @endif
</x-filament-panels::page>
