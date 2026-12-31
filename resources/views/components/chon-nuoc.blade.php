{{-- Bo chon nuoc mua hang (OpenSpec da-quoc-gia, trang-web-theo-nuoc). Chi hien khi co tu hai nuoc nhan don; chay khong can JavaScript. --}}
@php
    $dsNuoc = \App\Modules\DonTrucTuyen\Support\NuocWeb::danhSach();
    $dangChon = \App\Modules\DonTrucTuyen\Support\NuocWeb::ma();
@endphp
@if (count($dsNuoc) > 1)
    <details class="chon-nuoc">
        <summary aria-label="Nước mua hàng: {{ $dsNuoc[$dangChon] ?? $dangChon }}" title="Nước mua hàng">
            <svg class="bt" aria-hidden="true"><use href="#i-ghim"/></svg><span class="chon-nuoc__ma" translate="no">{{ $dangChon }}</span>
        </summary>
        <form method="post" action="{{ route('quoc-gia.chon') }}" class="chon-nuoc__bang" aria-label="Nước mua hàng">
            @csrf
            <p class="chon-nuoc__tieu-de">Nước mua hàng</p>
            @foreach ($dsNuoc as $ma => $ten)
                <button type="submit" name="ma" value="{{ $ma }}" aria-pressed="{{ $ma === $dangChon ? 'true' : 'false' }}">{{ $ten }}</button>
            @endforeach
            <p class="chon-nuoc__goi-y">Giá, cửa hàng và hàng còn theo nước bạn chọn.</p>
        </form>
    </details>
@endif
