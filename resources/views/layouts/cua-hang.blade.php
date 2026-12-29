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
    @fonts(['be-vietnam-pro', 'bricolage-grotesque'])
    {{-- Dat lop .dark truoc khi ve trang de khong nhay trang. Dung chung khoa voi @fluxAppearance: khong co khoa = theo may. --}}
    <script>
        (() => {
            const khoa = 'flux.appearance';
            const toi = matchMedia('(prefers-color-scheme: dark)');
            const doc = () => { try { return localStorage.getItem(khoa) || 'system'; } catch { return 'system'; } };
            const apDung = (chon = doc()) => {
                document.documentElement.classList.toggle('dark', chon === 'dark' || (chon === 'system' && toi.matches));
                document.querySelectorAll('[data-giao-dien]').forEach((o) => { o.value = chon; });
            };
            apDung();
            toi.addEventListener('change', () => apDung());
            addEventListener('storage', () => apDung());
            document.addEventListener('DOMContentLoaded', () => apDung());
            document.addEventListener('livewire:navigated', () => apDung());
            document.addEventListener('change', (e) => {
                if (! e.target.matches('[data-giao-dien]')) return;
                const chon = e.target.value;
                try { chon === 'system' ? localStorage.removeItem(khoa) : localStorage.setItem(khoa, chon); } catch {}
                apDung(chon);
            });
        })();
        // Dien thoai: cuon xuong thi giau hang noi giao va o tim, cuon len thi hien. Le duoi bu dung phan da giau
        // nen noi dung khong nhay (khong bu thi trinh duyet tu chinh vi tri cuon, roi hien/giau lien tuc).
        (() => {
            const goc = document.documentElement;
            let truoc = 0;
            const hien = () => goc.classList.remove('dau-thu');
            addEventListener('scroll', () => {
                const y = scrollY, lech = y - truoc;
                if (Math.abs(lech) < 8 && y > 0) return;
                truoc = y;
                const dau = document.querySelector('.dau-trang');
                if (! dau || lech < 0 || y <= dau.offsetHeight) return hien();
                if (goc.classList.contains('dau-thu') || dau.querySelector('.tim:focus-within, dialog[open]')) return;
                const cao = dau.offsetHeight;
                goc.classList.add('dau-thu');
                goc.style.setProperty('--dau-bu', (cao - dau.offsetHeight) + 'px');
            }, { passive: true });
            document.addEventListener('focusin', (e) => { if (e.target.closest('.dau-trang')) hien(); });
            document.addEventListener('livewire:navigated', hien);
        })();
    </script>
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
                @php($caiDat = app(\App\Modules\Nen\Settings\BusinessSettings::class))
                @if (filled($caiDat->so_dien_thoai_ho_tro))
                    <p class="chan-trang__ho-tro">Cần hỗ trợ? Gọi <a href="tel:{{ preg_replace('/[^0-9+]/', '', $caiDat->so_dien_thoai_ho_tro) }}">{{ $caiDat->so_dien_thoai_ho_tro }}</a></p>
                @endif
                @if ($caiDat->xac_nhan_lien_ket && $caiDat->xac_nhan_anh)
                    <a class="chan-trang__xac-nhan" href="{{ $caiDat->xac_nhan_lien_ket }}" target="_blank" rel="noopener noreferrer">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($caiDat->xac_nhan_anh) }}" alt="Biểu tượng xác nhận của cơ quan quản lý (mở trang xác nhận ở thẻ mới)">
                    </a>
                @endif
                <div class="chan-trang__tuy-chon">
                    <x-chon-ngon-ngu />
                    <div class="giao-dien">
                        <svg class="bt" aria-hidden="true"><use href="#i-giao-dien"/></svg>
                        <span aria-hidden="true">Sáng tối</span>
                        <select data-giao-dien aria-label="Giao diện sáng tối" title="Giao diện sáng tối">
                            <option value="system">Theo máy</option>
                            <option value="light">Sáng</option>
                            <option value="dark">Tối</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="chan-trang__cot">
                {{-- Dien thoai: dau trang khong du cho nen lien ket Tin tuc nam o day. --}}
                <nav class="chan-trang__tin" aria-label="Tin tức">
                    <a href="{{ route('tin-tuc') }}">Tin tức</a>
                </nav>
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
