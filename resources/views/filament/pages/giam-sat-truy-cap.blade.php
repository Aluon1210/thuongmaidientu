<x-filament-panels::page>
    @php
        $gio = \App\Modules\Nen\Filament\Pages\GiamSatTruyCap::GIO;
        $o = 'padding: 6px 8px; text-align: left; border-bottom: 1px solid rgba(128,128,128,.25); vertical-align: top';
        $so = $o.'; text-align: right; white-space: nowrap';
        $nut = 'text-align: left; text-decoration: underline; min-height: 32px';
        $duLieu = $this->duLieu();
    @endphp

    <p>Cập nhật lúc {{ $this->capNhatLuc() }}. <span wire:loading role="status">Đang tải…</span></p>

    @unless (config('giam-sat.bat_chan'))
        <p role="note"><b>Chặn IP đang tắt.</b> Trang vẫn ghi lượt truy cập. Người triển khai bật chặn sau khi kiểm tra máy chủ nhận đúng địa chỉ của khách (biến <code>GIAM_SAT_BAT_CHAN</code>).</p>
    @endunless

    @if ($duLieu === null)
        <div role="alert">
            <p>Không tải được số liệu. Bộ lọc vẫn được giữ.</p>
            <x-filament::button wire:click="$refresh">Thử lại</x-filament::button>
        </div>
    @else
    @php ['mau' => $mau, 'the' => $the, 'cot' => $cot, 'dangChan' => $dangChan, 'dong' => $dong] = $duLieu; $lonNhat = max(1, ...array_column($cot, 'luot')); @endphp

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px">
        @foreach (['khoang' => ['Khoảng thời gian', collect($this::KHOANG)->map(fn ($k) => $k[0])->all(), null], 'nhom' => ['Phản hồi', $this::NHOM, 'Tất cả'], 'phuongThuc' => ['Phương thức', array_combine($m = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD'], $m), 'Tất cả'], 'duongDan' => ['Đường dẫn', array_combine($mau, $mau), 'Tất cả']] as $ten => [$nhan, $chon, $tatCa])
            <label wire:key="loc-{{ $ten }}">
                <span>{{ $nhan }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="{{ $ten }}">
                        @if ($tatCa)<option value="">{{ $tatCa }}</option>@endif
                        @foreach ($chon as $giaTri => $chu)
                            <option value="{{ $giaTri }}">{{ $chu }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
        @endforeach
        <label>
            <span>Địa chỉ IP</span>
            <x-filament::input.wrapper>
                <x-filament::input type="text" wire:model.live.blur="ip" wire:keydown.enter="$refresh" />
            </x-filament::input.wrapper>
        </label>
    </div>
    <div><x-filament::button color="gray" size="sm" wire:click="datLai">Đặt lại bộ lọc</x-filament::button></div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px">
        @foreach (['Tổng yêu cầu' => $the['tong'], 'Địa chỉ IP khác nhau' => $the['so_ip'], 'Lỗi máy chủ' => $the['loi'], 'Lượt bị chặn' => $the['bi_chan']] as $nhan => $giaTri)
            <x-filament::section>
                <div>{{ $nhan }}</div>
                <div style="font-size: 1.75rem; font-weight: 600">{{ number_format($giaTri, 0, ',', '.') }}</div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="Lượt truy cập theo thời gian" description="Phần đỏ là lỗi máy chủ. Bấm một cột để chỉ xem khoảng đó, bấm lại để bỏ chọn.">
        <div style="overflow-x: auto">
            <div style="display: flex; gap: 2px; align-items: flex-end; height: 140px; min-width: {{ count($cot) * 10 }}px">
                @foreach ($cot as $luc => $c)
                    <button type="button" wire:key="cot-{{ $luc }}" wire:click="chonCot({{ $luc }})"
                        aria-pressed="{{ $this->cot === $luc ? 'true' : 'false' }}"
                        aria-label="{{ $c['nhan'] }}: {{ $c['luot'] }} lượt, {{ $c['loi'] }} lỗi máy chủ"
                        title="{{ $c['nhan'] }}: {{ $c['luot'] }} lượt, {{ $c['loi'] }} lỗi máy chủ"
                        style="flex: 1; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; border-bottom: 2px solid {{ $this->cot === $luc ? '#873d52' : 'rgba(128,128,128,.4)' }}; background: {{ $this->cot === $luc ? 'rgba(169,86,106,.15)' : 'transparent' }}">
                        <span style="display: block; background: #dc2626; height: {{ round($c['loi'] / $lonNhat * 100, 1) }}%"></span>
                        <span style="display: block; background: #a9566a; height: {{ round(($c['luot'] - $c['loi']) / $lonNhat * 100, 1) }}%"></span>
                    </button>
                @endforeach
            </div>
        </div>
        <div style="display: flex; justify-content: space-between"><span>{{ reset($cot)['nhan'] }}</span><span>Cao nhất {{ $lonNhat }} lượt</span><span>{{ end($cot)['nhan'] }}</span></div>
    </x-filament::section>

    <x-filament::tabs label="Chi tiết">
        @foreach ($this::TAB as $khoa => $nhan)
            <x-filament::tabs.item :active="$tab === $khoa" wire:click="$set('tab', '{{ $khoa }}')">{{ $nhan }}</x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    <x-filament::section>
        <div style="overflow-x: auto">
            @if ($tab === 'lich_su')
                <table style="width: 100%">
                    <tr><th style="{{ $o }}">Địa chỉ</th><th style="{{ $o }}">Lý do</th><th style="{{ $o }}">Chặn</th><th style="{{ $o }}">Kết thúc</th></tr>
                    @forelse ($dong as $lenh)
                        <tr wire:key="lenh-{{ $lenh->id }}">
                            <td style="{{ $o }}; white-space: nowrap">{{ $lenh->dia_chi_ip }}</td>
                            <td style="{{ $o }}">{{ $lenh->ly_do }}</td>
                            <td style="{{ $o }}">{{ $lenh->bat_dau->timezone($gio)->format('H:i d/m') }}<br>{{ $lenh->nguoiChan?->name ?? '—' }}</td>
                            <td style="{{ $o }}">
                                @if ($lenh->go_luc)
                                    Đã gỡ {{ $lenh->go_luc->timezone($gio)->format('H:i d/m') }}<br>{{ $lenh->nguoiGo?->name ?? '—' }}
                                @elseif ($lenh->dangChan())
                                    Đang chặn đến {{ $lenh->het_han->timezone($gio)->format('H:i d/m') }}<br>{{ ($this->goChanAction)(['id' => $lenh->id]) }}
                                @else
                                    Hết hạn {{ $lenh->het_han->timezone($gio)->format('H:i d/m') }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td style="{{ $o }}" colspan="4">Chưa chặn địa chỉ nào.</td></tr>
                    @endforelse
                </table>
                <x-filament::pagination :paginator="$dong" />
            @elseif ($the['tong'] === 0)
                <p>Chưa có dữ liệu trong khoảng và bộ lọc đang chọn. <button type="button" wire:click="datLai" style="text-decoration: underline">Đặt lại bộ lọc</button></p>
            @elseif ($tab === 'duong_dan')
                <label style="display: block; max-width: 240px">
                    <span>Xếp theo</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="xep">
                            @foreach ($this::XEP as $giaTri => $chu)<option value="{{ $giaTri }}">{{ $chu }}</option>@endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
                <table style="width: 100%">
                    <tr><th style="{{ $o }}">Đường dẫn (tối đa 50)</th><th style="{{ $so }}">Lượt</th><th style="{{ $so }}">5xx</th><th style="{{ $so }}">4xx</th><th style="{{ $so }}">Trung bình</th></tr>
                    @foreach ($dong as $d)
                        <tr wire:key="dd-{{ md5($d->phuong_thuc.$d->mau_duong_dan) }}">
                            <td style="{{ $o }}"><button type="button" style="{{ $nut }}" wire:click="chonDuongDan({{ \Illuminate\Support\Js::from($d->phuong_thuc) }}, {{ \Illuminate\Support\Js::from($d->mau_duong_dan) }})">{{ $d->phuong_thuc }} {{ $d->mau_duong_dan }}</button></td>
                            <td style="{{ $so }}">{{ $d->luot }}</td><td style="{{ $so }}">{{ $d->loi_may_chu }}</td><td style="{{ $so }}">{{ $d->loi_khach }}</td>
                            <td style="{{ $so }}">{{ round($d->trung_binh) }} ms</td>
                        </tr>
                    @endforeach
                </table>
            @elseif ($tab === 'ip')
                <table style="width: 100%">
                    <tr><th style="{{ $o }}">Địa chỉ IP (tối đa 50)</th><th style="{{ $so }}">Lượt</th><th style="{{ $so }}">5xx</th><th style="{{ $so }}">Bị chặn</th><th style="{{ $o }}"></th></tr>
                    @foreach ($dong as $d)
                        <tr wire:key="ip-{{ md5($d->dia_chi_ip) }}">
                            <td style="{{ $o }}"><button type="button" style="{{ $nut }}" wire:click="chonIp({{ \Illuminate\Support\Js::from($d->dia_chi_ip) }})">{{ $d->dia_chi_ip }}</button></td>
                            <td style="{{ $so }}">{{ $d->luot }}</td><td style="{{ $so }}">{{ $d->loi_may_chu }}</td><td style="{{ $so }}">{{ $d->bi_chan }}</td>
                            <td style="{{ $o }}">
                                @if ($id = array_search($d->dia_chi_ip, $dangChan, true))
                                    {{ ($this->goChanAction)(['id' => $id]) }}
                                @elseif (config('giam-sat.bat_chan'))
                                    <x-filament::button color="danger" size="sm" outlined wire:click="mountAction('chanIp', {{ \Illuminate\Support\Js::from(['ip' => $d->dia_chi_ip]) }})">Chặn</x-filament::button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            @else
                <table style="width: 100%">
                    <tr><th style="{{ $o }}">Lúc</th><th style="{{ $o }}">Địa chỉ IP</th><th style="{{ $o }}">Yêu cầu</th><th style="{{ $so }}">Phản hồi</th><th style="{{ $so }}">Thời gian</th></tr>
                    @foreach ($dong as $l)
                        <tr wire:key="luot-{{ $l->id }}">
                            <td style="{{ $o }}; white-space: nowrap">{{ $l->thoi_diem->timezone($gio)->format('H:i:s d/m') }}</td>
                            <td style="{{ $o }}; white-space: nowrap">{{ $l->dia_chi_ip }}</td>
                            <td style="{{ $o }}; word-break: break-all">{{ $l->phuong_thuc }} {{ $l->mau_duong_dan }}</td>
                            <td style="{{ $so }}">{{ $l->ma_phan_hoi }}{{ $l->bi_chan ? ' (chặn)' : '' }}</td>
                            <td style="{{ $so }}">{{ $l->thoi_gian_ms }} ms</td>
                        </tr>
                    @endforeach
                </table>
                <x-filament::pagination :paginator="$dong" />
            @endif
        </div>
    </x-filament::section>
    @endif
</x-filament-panels::page>
