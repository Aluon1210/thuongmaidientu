<x-layouts::cua-hang :title="$bai->tieu_de" :seo="$seo">
    <x-dau-trang>
        @include('partials.o-tim')
    </x-dau-trang>

    <main class="khung trang">
        <nav class="duong-dan" aria-label="Đường dẫn">
            <ol>
                <li><a href="{{ route('home') }}">Trang chủ</a></li>
                <li><a href="{{ route('tin-tuc') }}">Tin tức</a></li>
                <li aria-current="page">{{ $bai->tieu_de }}</li>
            </ol>
        </nav>

        <article class="bai">
            <h1>{{ $bai->tieu_de }}</h1>
            <p class="bai__phu">
                <time class="so" datetime="{{ $bai->dang_luc->toIso8601String() }}">{{ \App\Support\DonCuaKhach::ngay((string) $bai->dang_luc) }}</time>
                @foreach ($bai->chuyenMuc as $muc)
                    <a class="chu-lien-ket" href="{{ route('tin-tuc.chuyen-muc', $muc->duong_dan) }}">{{ $muc->ten }}</a>
                @endforeach
            </p>
            @if ($url = $bai->anhDaiDien?->getFirstMediaUrl('tep'))
                <img class="bai__anh" src="{{ $url }}" alt="{{ $bai->anhDaiDien->van_ban_thay_the }}">
            @endif
            <div class="bai__noi-dung">{{ $bai->noiDungHien() }}</div>
        </article>
    </main>
</x-layouts::cua-hang>
