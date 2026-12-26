@if (config('ngon-ngu.bat'))
    @php($maBoChon = 'nn-'.\Illuminate\Support\Str::random(8))
    <div class="nn" data-ngon-ngu translate="no" wire:ignore>
        <button type="button" class="nn__nut" data-nn-mo aria-haspopup="menu" aria-expanded="false" aria-controls="{{ $maBoChon }}" aria-label="Chọn ngôn ngữ: Tiếng Việt">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 5h12M9 2v3M5 5c1 5 4 8 8 10M13 5c-1 5-5 9-10 11M14 21l4-11 4 11M15.5 17h5"/></svg>
            <span data-nn-ma>VI</span>
            <svg class="nn__mui-ten" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m3 5 3 3 3-3"/></svg>
        </button>
        <div class="nn__bang" data-nn-bang hidden>
            <div id="{{ $maBoChon }}" class="nn__danh-sach" role="menu" aria-label="Ngôn ngữ hiển thị">
                @foreach (config('ngon-ngu.ngon_ngu') as $ma => $ngonNgu)
                    <button type="button" class="nn__chon" role="menuitemradio" aria-checked="{{ $ma === 'vi' ? 'true' : 'false' }}" data-nn-chon="{{ $ma }}" tabindex="-1" @disabled($ma !== 'vi')>
                        <span class="nn__ten" lang="{{ $ma }}">{{ $ngonNgu['ten'] }}</span>
                        <svg class="nn__tich" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m3 8 3 3 7-7"/></svg>
                        <span class="nn__ma" aria-hidden="true">{{ $ngonNgu['nhan'] }}</span>
                    </button>
                @endforeach
            </div>
            <div class="nn__chan">
                <span data-nn-trang-thai role="status" aria-live="polite">Tiếng Việt</span>
                <button type="button" data-nn-thu-lai hidden>Thử lại</button>
                <button type="button" data-nn-goc hidden>Tiếng Việt</button>
            </div>
        </div>
        <span class="nn__tinh-trang" data-nn-tinh-trang hidden aria-live="polite"></span>
    </div>
@endif
