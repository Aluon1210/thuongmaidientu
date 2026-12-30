<x-filament-panels::page>
    {{-- Man ban dung tren may tinh bang: moi nut va o nhap cao, rong it nhat 44px (QUAY-02). --}}
    <style>
        .fi-main .fi-btn, .fi-modal .fi-btn { min-height: 2.75rem; min-width: 2.75rem; }
        .fi-main .fi-input, .fi-main .fi-select-input { min-height: 2.75rem; }
    </style>
    @if (! $cuaHang)
        <p role="status" style="font-weight: 600">{{ $lyDo }}</p>
    @else
        {{-- Moi thay doi gio di qua mot hang doi: gui tung cai, vi Livewire gop cac loi goi giong het nhau dang cho. --}}
        <div
            x-data="{
                hang: [],
                dang: false,
                loiMang: '',
                async xep(viec, nhan = '') {
                    this.hang.push([viec, nhan])
                    if (this.dang) return
                    this.dang = true
                    while (this.hang.length) {
                        const [chay, ten] = this.hang[0]
                        try {
                            await chay()
                            this.loiMang = ''
                        } catch (e) {
                            this.loiMang = 'Chưa làm được' + (ten ? ' mã ' + ten : '') + '. Kiểm tra mạng rồi thử lại.'
                        }
                        this.hang.shift()
                    }
                    this.dang = false
                },
                nhan() {
                    const o = this.$refs.o
                    const ma = o.value.trim()
                    o.value = ''
                    if (ma) this.xep(() => this.$wire.quet(ma), ma)
                },
                dangGo(el) {
                    return el && el.closest('input, textarea, select, [contenteditable=true]')
                },
                giuConTro(el) {
                    if (this.dangGo(el) || el?.closest('[role=dialog]')) return
                    setTimeout(() => { if (! this.dangGo(document.activeElement)) this.$refs.o.focus({ preventScroll: true }) }, 50)
                },
                phim(e) {
                    if (e.ctrlKey || e.metaKey || e.altKey || this.dangGo(e.target)) return
                    const o = this.$refs.o
                    if (e.key === 'Enter' && o.value) {
                        e.preventDefault()
                        this.nhan()
                    } else if (e.key.length === 1 && (e.key !== ' ' || o.value)) {
                        e.preventDefault()
                        o.value += e.key
                    }
                },
            }"
            x-init="$refs.o.focus({ preventScroll: true })"
            x-on:keydown.window.capture="phim($event)"
            x-on:pointerup.window="giuConTro($event.target)"
            style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(18rem, 100%), 1fr)); gap: 1.5rem; align-items: start"
        >
            <div style="display: flex; flex-direction: column; gap: 1rem; min-width: 0">
                <p style="font-weight: 600" translate="no">{{ $cuaHang->name }}</p>

                @if ($ca?->quaNgay())
                    @include('filament.partials.ca-qua-ngay', ['cau' => $ca->nhacDongCa()])
                @elseif (! $ca || $ca->don_vi_id !== $cuaHang->id)
                    <p role="status" style="font-weight: 600; color: var(--warning-600)">
                        @if ($ca) Ca đang mở ở <span translate="no">{{ $ca->donVi->name }}</span>, không phải nơi bạn đang làm. @else Bạn chưa mở ca. @endif
                        <x-filament::link :href="\App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi::getUrl()">Sang Ca làm</x-filament::link>
                    </p>
                @endif

                <div wire:ignore>
                    <label for="o-quet">Quét mã</label>
                    <x-filament::input.wrapper style="margin-top: .5rem">
                        <x-filament::input id="o-quet" x-ref="o" type="text" inputmode="none" autocomplete="off" autocapitalize="off"
                            x-on:keydown.enter.prevent="nhan()" style="font-size: 1.25rem" />
                    </x-filament::input.wrapper>
                </div>

                <div role="status" aria-live="polite" style="min-height: 1.75rem; font-size: 1.125rem; font-weight: 700">
                    <p x-show="loiMang" x-cloak x-text="loiMang" style="color: var(--danger-600)"></p>
                    @if ($donVuaBan)
                        <p x-show="! loiMang" style="color: var(--success-600)">
                            ✓ Đã bán {{ $donVuaBan['ma'] }} · Thu {{ \App\Modules\Nen\Support\TienIch::tien($donVuaBan['tong'], $tienTe) }}
                            @if ($donVuaBan['khac'] > 0) · Thẻ, ví, chuyển khoản {{ \App\Modules\Nen\Support\TienIch::tien($donVuaBan['khac'], $tienTe) }} @endif
                            · Khách đưa {{ \App\Modules\Nen\Support\TienIch::tien($donVuaBan['dua'], $tienTe) }}
                            · Tiền thối {{ \App\Modules\Nen\Support\TienIch::tien($donVuaBan['dua'] + $donVuaBan['khac'] - $donVuaBan['tong'], $tienTe) }}
                        </p>
                    @endif
                    @if ($ketQua)
                        <p x-show="! loiMang" style="color: var(--{{ $ketQua['ok'] ? 'success' : 'danger' }}-600)">
                            {{ $ketQua['ok'] ? '✓' : '✕' }} {{ $ketQua['cau'] }}
                        </p>
                    @endif
                    <p x-show="hang.length > 1" x-cloak x-text="'Đang chờ ' + hang.length + ' mã…'" style="font-weight: 400"></p>
                </div>

                @includeWhen($donVuaBan, 'filament.partials.in-hoa-don', ['ma' => $donVuaBan['ma'] ?? '', 'nhan' => 'In hóa đơn', 'dua' => $donVuaBan['dua'] ?? null])

                <div>
                    <label for="o-ten">Tìm theo tên (khi mã vạch hỏng)</label>
                    <x-filament::input.wrapper style="margin-top: .5rem">
                        <x-filament::input id="o-ten" type="search" wire:model.live.debounce.400ms="tuKhoa" maxlength="255" autocomplete="off" />
                    </x-filament::input.wrapper>
                </div>

                <div style="display: flex; flex-direction: column; align-items: stretch; gap: .5rem">
                    @foreach ($timThay as $h)
                        <x-filament::button wire:key="tim-{{ $h['bien_the_id'] }}" color="gray" size="lg" :disabled="$h['so_con'] < 1"
                            x-on:click="xep(() => $wire.chon({{ $h['bien_the_id'] }}))" style="justify-content: start; text-align: left">
                            {{ $h['ten'] }} · {{ $h['gia'] === null ? 'chưa có giá' : \App\Modules\Nen\Support\TienIch::tien($h['gia'], $tienTe) }} · {{ $h['so_con'] > 0 ? 'còn '.$h['so_con'] : ($h['dang_giu'] > 0 ? 'đang giữ cho đơn trực tuyến' : 'hết hàng') }}
                        </x-filament::button>
                    @endforeach
                    @if (trim($tuKhoa) !== '' && $timThay === [])
                        <p>Không có mặt hàng nào khớp "{{ trim($tuKhoa) }}".</p>
                    @endif
                </div>

                {{-- Quet ho bang dien thoai (quay-quet-bang-dien-thoai): giu man nay tu lam moi de thay mon dien thoai vua them. --}}
                @if ($ghep)
                    <div wire:poll.2s style="display: flex; flex-direction: column; align-items: start; gap: .5rem">
                        <p style="font-weight: 600">Quét mã này bằng điện thoại đã đăng nhập của nhân viên cùng cửa hàng</p>
                        <img src="{{ $ghep['qr'] }}" alt="Mã QR để quét hộ bằng điện thoại" width="200" height="200" style="background: #fff; padding: .5rem; border-radius: .5rem" />
                        <x-filament::link :href="$ghep['url']" target="_blank" style="font-size: .875rem">Mở trang quét hộ</x-filament::link>
                        <x-filament::button color="gray" x-on:click="xep(() => $wire.ngungGhep())">Ngừng quét bằng điện thoại</x-filament::button>
                    </div>
                @elseif ($ca && ! $ca->quaNgay() && $ca->don_vi_id === $cuaHang->id)
                    <div>
                        <x-filament::button color="gray" icon="heroicon-o-device-phone-mobile" x-on:click="xep(() => $wire.batGhep())">Quét bằng điện thoại</x-filament::button>
                    </div>
                @endif
            </div>

            <x-filament::section heading="Giỏ hàng" style="min-width: 0">
                @if ($daBo !== [])
                    <p role="alert" style="margin-bottom: 1rem; font-weight: 600; color: var(--warning-600)">
                        Đã bỏ khỏi giỏ vì không còn bán: {{ implode(', ', $daBo) }}.
                    </p>
                @endif

                <ul style="display: flex; flex-direction: column; gap: 1rem">
                    @forelse ($gio['dong'] as $d)
                        <li wire:key="dong-{{ $d['bien_the_id'] }}" style="display: flex; flex-direction: column; gap: .5rem; border-bottom: 1px solid rgb(128 128 128 / .25); padding-bottom: 1rem">
                            <div style="display: flex; justify-content: space-between; gap: 1rem">
                                <span style="font-weight: 600">{{ $d['ten'] }}</span>
                                <strong style="white-space: nowrap">{{ \App\Modules\Nen\Support\TienIch::tien($d['thanh_tien'], $tienTe) }}</strong>
                            </div>
                            <div style="font-size: .875rem">{{ $d['ma_hang'] }} · {{ \App\Modules\Nen\Support\TienIch::tien((int) $d['gia'], $tienTe) }}@isset($nguoiQuet[$d['bien_the_id']]) · <span translate="no">{{ $nguoiQuet[$d['bien_the_id']] }}</span> quét bằng điện thoại @endisset</div>
                            <div style="display: flex; align-items: center; gap: .5rem; flex-wrap: wrap">
                                <x-filament::button color="gray" size="lg" :disabled="$d['so_luong'] <= 1" aria-label="Bớt một {{ $d['ten'] }}"
                                    x-on:click="xep(() => $wire.giam({{ $d['bien_the_id'] }}))">−</x-filament::button>
                                <x-filament::input.wrapper style="width: 6rem">
                                    <x-filament::input type="number" inputmode="numeric" min="1" max="10000" aria-label="Số lượng {{ $d['ten'] }}" value="{{ $d['so_luong'] }}"
                                        x-on:keydown.enter.prevent="$el.blur(); $refs.o.focus({ preventScroll: true })"
                                        x-on:change="xep(async () => $el.value = await $wire.doiSoLuong({{ $d['bien_the_id'] }}, $el.value))" />
                                </x-filament::input.wrapper>
                                <x-filament::button color="gray" size="lg" aria-label="Thêm một {{ $d['ten'] }}"
                                    x-on:click="xep(() => $wire.tang({{ $d['bien_the_id'] }}))">+</x-filament::button>
                                <x-filament::button color="danger" size="lg" outlined icon="heroicon-o-trash" aria-label="Xóa {{ $d['ten'] }}" style="margin-inline-start: auto"
                                    x-on:click="xep(() => $wire.xoa({{ $d['bien_the_id'] }}))">Xóa</x-filament::button>
                            </div>
                            @if ($d['loi'])
                                <p role="alert" style="font-weight: 600; color: var(--danger-600)">{{ $d['loi'] }}</p>
                            @endif
                        </li>
                    @empty
                        <li>Giỏ đang trống. Quét mã hoặc tìm theo tên.</li>
                    @endforelse
                </ul>

                <div style="display: flex; flex-wrap: wrap; gap: .25rem 1rem; justify-content: space-between; align-items: baseline; margin-top: 1.5rem; font-size: 1.5rem; font-weight: 700">
                    <span style="white-space: nowrap">Tổng tiền</span>
                    <span>{{ \App\Modules\Nen\Support\TienIch::tien($gio['tong'], $tienTe) }}</span>
                </div>

                @if ($gio['dong'] !== [])
                    @if ($ca?->quaNgay())
                        <div style="margin-top: 1rem">@include('filament.partials.ca-qua-ngay', ['cau' => $ca->nhacDongCa()])</div>
                    @else
                        @include('filament.partials.thu-tien')
                    @endif
                    <div style="margin-top: 1rem">{{ $this->xoaGio }}</div>
                @endif
            </x-filament::section>
        </div>
    @endif

</x-filament-panels::page>
