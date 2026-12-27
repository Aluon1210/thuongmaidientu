<x-layouts::cua-hang :title="$bai->tieu_de" :seo="$seo" :du-lieu-co-cau-truc="$duLieuCoCauTruc ?? ''">
    <x-dau-trang>
        @include('partials.o-tim')
    </x-dau-trang>

    <main class="khung trang">
        <nav class="duong-dan" aria-label="Đường dẫn">
            <ol>
                <li><a href="{{ route('home') }}">Trang chủ</a></li>
                @if ($bai->loai === 'bai_viet')
                    <li><a href="{{ route('tin-tuc') }}">Tin tức</a></li>
                @endif
                <li aria-current="page">{{ $bai->tieu_de }}</li>
            </ol>
        </nav>

        <article class="bai">
            @if ($xemTruoc ?? false)
                <p role="status">Xem trước bản đã lưu — bài chưa được xuất bản sẽ chỉ hiện cho người có quyền sửa.</p>
            @endif
            <h1>{{ $bai->tieu_de }}</h1>
            <p class="bai__phu">
                {{-- Trang tinh chi can ngay cap nhat. --}}
                @if ($bai->loai === 'bai_viet' && $bai->nguoiViet)<span translate="no">{{ $bai->nguoiViet->name }}</span>@endif
                @if ($bai->loai === 'bai_viet' && $bai->dang_luc)
                    <span>Đăng: <time class="so" datetime="{{ $bai->dang_luc->toIso8601String() }}">{{ \App\Modules\Nen\Support\TienIch::ngay((string) $bai->dang_luc) }}</time></span>
                @endif
                @if ($bai->updated_at)
                    <span>Cập nhật: <time datetime="{{ $bai->updated_at->toIso8601String() }}">{{ \App\Modules\Nen\Support\TienIch::ngay((string) $bai->updated_at) }}</time></span>
                @endif
                @if ($bai->loai === 'bai_viet')
                    @foreach ($bai->chuyenMuc as $muc)
                        <a class="chu-lien-ket" href="{{ route('tin-tuc.chuyen-muc', $muc->duong_dan) }}">{{ $muc->ten }}</a>
                    @endforeach
                @endif
            </p>
            @if ($url = $bai->anhDaiDien?->getFirstMediaUrl('tep'))
                <img class="bai__anh" src="{{ $url }}" alt="{{ $bai->anhDaiDien->van_ban_thay_the }}">
            @endif
            <div class="bai__noi-dung">{{ $bai->noiDungHien() }}</div>
        </article>

        @if ($bai->loai === 'bai_viet' && ! ($xemTruoc ?? false))
            <livewire:binh-luan :bai-viet="$bai->id" />
        @endif
    </main>
</x-layouts::cua-hang>
