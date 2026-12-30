<x-filament-panels::page>
    <div style="max-width: 48rem; width: 100%; display: flex; flex-direction: column; gap: 1rem">
        @if ($daTra !== '')
            <x-filament::section>
                <p role="status" style="font-weight: 600">{{ $daTra }}</p>
                <div style="margin-top: .75rem">
                    <x-filament::button tag="a" size="lg" :href="\App\Modules\BanTaiQuay\Filament\Pages\BanHang::getUrl()">Đổi hàng: mở giỏ mới</x-filament::button>
                </div>
            </x-filament::section>
        @endif

        <form wire:submit="tim" style="display: flex; flex-wrap: wrap; gap: .5rem; align-items: end">
            <label for="tu-khoa" style="flex: 1 1 14rem">
                <span style="display: block; font-weight: 600; margin-bottom: .25rem">Mã hóa đơn hoặc số điện thoại</span>
                <x-filament::input.wrapper>
                    <x-filament::input id="tu-khoa" wire:model="tuKhoa" autocomplete="off" maxlength="100" />
                </x-filament::input.wrapper>
            </label>
            <x-filament::button type="submit" size="lg">Tìm đơn</x-filament::button>
        </form>

        @if ($thongBao !== '')
            <p role="status">{{ $thongBao }}</p>
        @endif

        @foreach ($danhSach as $d)
            <x-filament::section wire:key="don-{{ $d->id }}">
                <div style="display: flex; flex-wrap: wrap; gap: .5rem 1rem; justify-content: space-between; align-items: baseline">
                    <strong>{{ $d->ma() }} · {{ $d->hoan_thanh_luc?->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m') }}</strong>
                    <strong>{{ \App\Modules\Nen\Support\TienIch::tien($d->tong_tien, $this->tienTe()) }}</strong>
                </div>
                @if ($d->kenh === 'truc_tuyen')
                    <p style="margin-top: .5rem">Đặt trên trang web · {{ $d->daTraTruoc() ? 'đã chuyển khoản trước' : 'trả khi nhận hàng' }}</p>
                @endif
                <p style="margin-top: .5rem">{{ $d->chiTiet->map(fn ($m) => $m->so_luong.' × '.$m->ten_hang)->implode(', ') }}</p>

                @if ($don !== $d->id)
                    <div style="margin-top: .75rem">
                        <x-filament::button color="gray" size="lg" wire:click="chon({{ $d->id }})">Chọn đơn này</x-filament::button>
                    </div>
                @elseif ($dong === [])
                    <p role="alert" style="margin-top: .75rem; font-weight: 600; color: var(--danger-600)">{{ $xem }}</p>
                @else
                    <div style="margin-top: .75rem; display: flex; flex-direction: column; gap: .75rem">
                        @foreach ($dong as $m)
                            <label wire:key="dong-{{ $m['id'] }}" style="display: flex; flex-wrap: wrap; gap: .25rem 1rem; justify-content: space-between; align-items: center">
                                <span style="flex: 1 1 12rem">
                                    {{ $m['ten'] }}@if ($m['so_seri']) · <span translate="no">{{ $m['so_seri'] }}</span> @endif
                                    <span style="display: block">{{ \App\Modules\Nen\Support\TienIch::tien($m['don_gia'], $this->tienTe()) }} · còn trả được {{ $m['con'] }}</span>
                                </span>
                                @if ($m['con'] > 0)
                                    <span style="width: 7rem">
                                        <x-filament::input.wrapper>
                                            <x-filament::input type="number" min="0" max="{{ $m['con'] }}" inputmode="numeric" placeholder="0"
                                                aria-label="Số lượng trả {{ $m['ten'] }} {{ $m['so_seri'] }}" wire:model.live.debounce.400ms="so.{{ $m['id'] }}" />
                                        </x-filament::input.wrapper>
                                    </span>
                                @endif
                            </label>
                        @endforeach

                        @if ($chonCach)
                            <fieldset style="display: flex; flex-wrap: wrap; gap: .25rem 1.5rem">
                                <legend style="font-weight: 600; margin-bottom: .25rem">Hoàn tiền bằng</legend>
                                <label style="display: flex; gap: .5rem; align-items: center; min-height: 2.75rem">
                                    <x-filament::input.radio wire:model.live="hoanBang" name="hoan_bang" value="chuyen_khoan" />
                                    Chuyển khoản lại (chờ duyệt)
                                </label>
                                <label style="display: flex; gap: .5rem; align-items: center; min-height: 2.75rem">
                                    <x-filament::input.radio wire:model.live="hoanBang" name="hoan_bang" value="tien_mat" />
                                    Tiền mặt tại cửa hàng (chờ duyệt)
                                </label>
                            </fieldset>
                        @endif

                        <p role="status" style="font-weight: 600">
                            @if (is_string($xem))
                                <span style="color: var(--danger-600)">{{ $xem }}</span>
                            @else
                                Tiền hoàn: {{ \App\Modules\Nen\Support\TienIch::tien($xem['hoan'], $this->tienTe()) }}
                                @if ($xem['hoan'] > 0) ({{ \App\Modules\BanTaiQuay\Filament\Pages\DoiTraHang::cachHoan($xem['khoan'], $this->tienTe()) }}) @endif
                            @endif
                        </p>

                        <label>
                            <span style="display: block; font-weight: 600; margin-bottom: .25rem">Lý do trả</span>
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="lyDo" maxlength="255" />
                            </x-filament::input.wrapper>
                        </label>

                        <div>{{ $this->traHangAction }}</div>
                    </div>
                @endif
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
