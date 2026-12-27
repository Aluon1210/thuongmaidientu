<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Trang cong khai truyen $seo (co san the title); trang khac chi co title. --}}
    @isset($seo)
        {!! seo($seo) !!}
        {!! $duLieuCoCauTruc ?? '' !!}
    @else
        <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}</title>
    @endisset
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=be-vietnam-pro:400,500,600,700|bricolage-grotesque:500,600,700&display=swap">
    @vite('resources/css/cua-hang.css')
    @include('partials.ngon-ngu')
</head>
<body>
    @include('partials.cua-hang-bieu-tuong')

    {{ $slot }}

    <footer class="chan-trang">
        <div class="khung chan-trang__luoi">
            <div>
                <a class="logo logo--sang" href="{{ route('home') }}">{{ config('app.name', 'Laravel') }}<span>.</span></a>
                <p>Một giá ở mọi cửa hàng, đã gồm thuế GTGT.</p>
            </div>
            <div class="chan-trang__cot">
                <nav aria-label="Danh mục sản phẩm">
                    <h3>Mua sắm</h3>
                    @foreach (\App\Modules\DonTrucTuyen\Support\DanhMucWeb::nhom() as $idNhom => $nhomChan)
                        <a href="{{ route('cua-hang', ['nhom' => $idNhom]) }}">{{ $nhomChan['ten'] }}</a>
                    @endforeach
                </nav>
                @if ($trangTinh = \App\Modules\NoiDung\Support\TrangTinh::chanTrang())
                    <nav aria-label="Chính sách">
                        <h3>Chính sách</h3>
                        @foreach ($trangTinh as $trang)
                            <a href="{{ route('trang', $trang['duong_dan']) }}">{{ $trang['tieu_de'] }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        </div>
    </footer>
</body>
</html>
