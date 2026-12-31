{{-- The san pham cua trang chu va trang cua hang. $sp phai co khoa 'gan'; nut them goi themVaoGio cua TrangMuaHang. --}}
@php
    [, $than, $man, $phu] = $sp['mau'];
    $gan = $sp['gan'];
    $giaoDuoc = \App\Modules\DonTrucTuyen\Support\DanhMucWeb::giaoDuoc($gan);
    // Chua chon noi giao thi khong noi "quanh ban" (WEB-14).
    $noi = \App\Modules\DonTrucTuyen\Support\NoiGiao::daChon();
    $quanh = $noi ? 'bạn' : \Illuminate\Support\Str::lcfirst(\App\Modules\DonTrucTuyen\Support\NoiGiao::lay()['ten']);
    $tomTat = collect($sp['tt'])->map(fn ($v, $ten) => $ten === 'Màu' ? count($v).' màu' : implode(' · ', $v))->implode(' · ');
    $qua = $this->quaCuaToi[$sp['ma']] ?? null;
@endphp
<li @class(['sp', 'sp--qua' => $qua]) wire:key="sp-{{ $sp['ma'] }}">
    <div class="sp__anh">
        {{-- Bam anh cung mo trang san pham; ban phim va trinh doc man hinh dung lien ket o ten. --}}
        <a href="{{ route('san-pham', $sp['ma']) }}" tabindex="-1" aria-hidden="true">
            @if ($sp['anh'])
                <img src="{{ $sp['anh']['url'] }}" alt="{{ $sp['anh']['mo_ta'] }}" loading="lazy">
            @else
                <svg style="--than: {{ $than }}; --man: {{ $man }}; --phu: {{ $phu }}"><use href="#{{ $sp['hinh'] }}"/></svg>
            @endif
        </a>
    </div>
    <div class="sp__than">
        <h3><a href="{{ route('san-pham', $sp['ma']) }}">{{ $sp['ten'] }}</a></h3>
        <p class="sp__bien-the">{{ $tomTat }}</p>
        <p class="sp__gia so">{{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($sp['gia']) }}</p>
        @if ($qua)
            <p class="sp__qua"><b>Quà -50%</b> {{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($qua['gia']) }} cho 1 chiếc{{ $qua['ten'] ? ' '.$qua['ten'] : '' }}</p>
        @endif
        @if ($sp['dg'])
            <p class="sp__sao">
                <span aria-hidden="true">★</span>{{ number_format($sp['sao'], 1, ',', '') }}<span class="sp__dg so">({{ $sp['dg'] }})</span>
                <span class="an-chu">điểm trên 5, {{ $sp['dg'] }} đánh giá</span>
            </p>
        @endif
        <p @class(['sp__con', 'con-xanh' => $giaoDuoc, 'con-xam' => ! $giaoDuoc])>
            <i @class(['cham', 'cham-xanh' => $giaoDuoc, 'cham-xam' => ! $giaoDuoc])></i>
            {{-- Mot the span de chu va ten cua hang khong thanh cac cot flex rieng. --}}
            <span>
                @if (! $gan)
                    Tạm hết hàng ở mọi cửa hàng
                @elseif ($giaoDuoc)
                    Còn ở <span translate="no">{{ $gan['ten'] }}</span> · {{ number_format($gan['km'], 1, ',', '') }} km
                @elseif ($gan['km'] === null)
                    Còn ở <span translate="no">{{ $gan['ten'] }}</span>
                @else
                    Hết quanh {{ $quanh }} · còn ở {{ $gan['ten'] }}
                @endif
            </span>
        </p>
        <p class="sp__bh">{{ $sp['bh'] ? 'Bảo hành '.$sp['bh'].' tháng' : 'Không bảo hành' }}</p>
    </div>
    @if (! \App\Modules\Nen\Settings\BusinessSettings::dangNhanDon())
    @elseif ($giaoDuoc)
        <button
            class="sp__them" type="button" aria-label="Thêm {{ $sp['ten'] }} vào giỏ"
            wire:click="themVaoGio('{{ $sp['ma'] }}')"
            x-data="{ them: false }"
            x-on:da-them.window="if ($event.detail.ma === @js($sp['ma'])) { them = true; setTimeout(() => them = false, 1200) }"
            x-bind:class="{ 'da-them': them }"
        ><svg class="bt" aria-hidden="true"><use href="#i-cong" x-bind:href="them ? '#i-dung' : '#i-cong'"/></svg></button>
    @else
        <button class="sp__them" type="button" disabled aria-label="{{ $sp['ten'] }} tạm hết quanh {{ $quanh }}"><svg class="bt" aria-hidden="true"><use href="#i-cong"/></svg></button>
    @endif
</li>
