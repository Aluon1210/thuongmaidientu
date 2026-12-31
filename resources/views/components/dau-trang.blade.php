{{-- Dau trang chung cua cac trang cua hang. Slot mac dinh nam giua logo va gio hang; slot "duoi" la thanh danh muc. --}}
@props(['duoi' => null])

<header class="dau-trang">
    <div class="khung dau-trang__hang">
        <a class="logo" href="{{ route('home') }}" aria-label="{{ config('app.name') }} — về trang chủ">{{ config('app.name') }}<span>.</span></a>

        {{ $slot }}

        @if (\App\Modules\DonTrucTuyen\Support\TongKetNam::dangMo())
            <a class="menu-recap" href="{{ route('tong-ket-nam') }}"><svg aria-hidden="true"><use href="#i-mai"/></svg><span>Recap 2026</span></a>
        @endif

        @php $soMon = \App\Modules\DonTrucTuyen\Support\GioHang::tongSoLuong(); @endphp
        <nav class="dau-trang__lien-ket" aria-label="Tiện ích">
            <x-chon-ngon-ngu />
            <x-chon-nuoc />
            <div class="giao-dien" wire:ignore>
                <svg class="bt" aria-hidden="true"><use href="#i-giao-dien"/></svg>
                <select data-giao-dien aria-label="Giao diện sáng tối" title="Giao diện sáng tối">
                    <option value="system">Theo máy</option>
                    <option value="light">Sáng</option>
                    <option value="dark">Tối</option>
                </select>
            </div>
            <a href="{{ route('tin-tuc') }}" aria-label="Tin tức" class="lien-ket-tin" @if (request()->routeIs('tin-tuc*')) aria-current="page" @endif>
                <svg class="bt" aria-hidden="true"><use href="#i-tin"/></svg><span>Tin tức</span>
            </a>
            @if (\App\Modules\Nen\Settings\BusinessSettings::dangNhanDon())
                <a href="{{ route('gio-hang') }}" class="gio" aria-label="Giỏ hàng, {{ $soMon }} món">
                    <svg class="bt" aria-hidden="true"><use href="#i-tui"/></svg><span>Giỏ hàng</span>
                    <b class="gio__so so">{{ $soMon }}</b>
                </a>
            @endif
            @auth
                <a href="{{ route('tai-khoan') }}" class="dang-nhap" aria-label="Tài khoản"><svg class="bt" aria-hidden="true"><use href="#i-nguoi"/></svg><span>Tài khoản</span></a>
            @else
                <a href="{{ route('login') }}" class="dang-nhap" aria-label="Đăng nhập"><svg class="bt" aria-hidden="true"><use href="#i-nguoi"/></svg><span>Đăng nhập</span></a>
            @endauth
        </nav>
    </div>
    {{ $duoi }}
</header>
