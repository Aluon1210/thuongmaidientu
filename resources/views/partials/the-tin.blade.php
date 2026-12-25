{{-- Mot tin trong danh sach. $bai: BaiViet lay tu App\Modules\NoiDung\Support\TinTuc (anh da nap san). --}}
<li class="tin">
    <a href="{{ route('tin-tuc.bai', $bai->duong_dan) }}">
        <div class="tin__anh">
            @if ($url = $bai->anhDaiDien?->getFirstMediaUrl('tep', 'thu_nho'))
                <img src="{{ $url }}" alt="{{ $bai->anhDaiDien->van_ban_thay_the }}" loading="lazy">
            @endif
        </div>
        <div class="tin__than">
            <time class="phu so" datetime="{{ $bai->dang_luc->toIso8601String() }}">{{ \App\Modules\DonTrucTuyen\Support\DonCuaKhach::ngay((string) $bai->dang_luc) }}</time>
            <h3>{{ $bai->tieu_de }}</h3>
        </div>
    </a>
</li>
