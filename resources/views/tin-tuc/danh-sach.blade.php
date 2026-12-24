{{-- Danh sach tin, dung chung cho trang tin va trang chuyen muc ($muc). --}}
<x-layouts::cua-hang :title="$muc?->ten ?? 'Tin tức'" :seo="$seo">
    <x-dau-trang>
        @include('partials.o-tim')
    </x-dau-trang>

    <main class="khung trang">
        <nav class="duong-dan" aria-label="Đường dẫn">
            <ol>
                <li><a href="{{ route('home') }}">Trang chủ</a></li>
                @if ($muc)
                    <li><a href="{{ route('tin-tuc') }}">Tin tức</a></li>
                    <li aria-current="page">{{ $muc->ten }}</li>
                @else
                    <li aria-current="page">Tin tức</li>
                @endif
            </ol>
        </nav>
        <div class="dau-nhom"><h1>{{ $muc?->ten ?? 'Tin tức' }}</h1></div>

        @if ($bai->isNotEmpty())
            <ul class="luoi-tin">
                @foreach ($bai as $tin)
                    @include('partials.the-tin', ['bai' => $tin])
                @endforeach
            </ul>
        @else
            <div class="trong">
                @if ($bai->currentPage() > 1)
                    <p>Không có bài ở trang này.</p>
                    <a class="nut nut-vien nut-nho" href="{{ $bai->url(1) }}">Về trang đầu</a>
                @else
                    <p>{{ $muc ? 'Chuyên mục này chưa có bài.' : 'Chưa có tin nào.' }}</p>
                @endif
            </div>
        @endif

        @if ($bai->isNotEmpty() && $bai->hasPages())
            <nav class="phan-trang" aria-label="Phân trang">
                @if ($bai->onFirstPage())
                    <span></span>
                @else
                    <a class="nut nut-vien nut-nho" href="{{ $bai->previousPageUrl() }}" rel="prev">Trang trước</a>
                @endif
                <span class="so">Trang {{ $bai->currentPage() }}/{{ $bai->lastPage() }}</span>
                @if ($bai->hasMorePages())
                    <a class="nut nut-vien nut-nho" href="{{ $bai->nextPageUrl() }}" rel="next">Trang sau</a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    </main>
</x-layouts::cua-hang>
