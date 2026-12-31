<?php

use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\TongKetNam;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Trang "Recap 2026" (OpenSpec tong-ket-nam-2026): cua cung mo ra san chau 12 linh thu, Ngo trao den cho Mui, keo rem xem
 * nhung mon da mua, cuoi cung la loi cam on viet tay. Canh ve o resources/js/tong-ket-nam, so lieu o TongKetNam.
 */
new #[Layout('layouts::cua-hang')] #[Title('Recap 2026')] class extends Component
{
    public function mount(): void
    {
        abort_unless(TongKetNam::dangMo(), 404);
    }

    /** Khong giu trong thuoc tinh cong khai de so lieu mua hang khong di kem moi yeu cau cua trang. */
    #[Computed]
    public function soLieu(): ?array
    {
        $khach = Auth::user();

        return $khach ? TongKetNam::cua($khach) : null;
    }

    /** Dang nhap xong thi quay lai dung cho rem da mo. */
    public function dangNhap(): void
    {
        session(['url.intended' => route('tong-ket-nam', ['rem' => 'mo'])]);
        $this->redirectRoute('login');
    }
};
?>

@php
    $soLieu = $this->soLieu;
    $ky = $soLieu['ky'] ?? [];
    $vienMay = fn (string $mau): string => '<svg class="vien-may" viewBox="0 0 1180 70" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><use href="#vien-may" fill="'.$mau.'"/></svg>';
@endphp

<div>
    @assets
        @fonts(['phudu'])
        @vite(['resources/css/tong-ket-nam.css', 'resources/js/tong-ket-nam/ung-dung.js'])
    @endassets

    <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
        <symbol id="i-trai" viewBox="0 0 24 24"><path d="M14.5 5.5 8 12l6.5 6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
        <symbol id="i-phai" viewBox="0 0 24 24"><path d="M9.5 5.5 16 12l-6.5 6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
        <symbol id="i-ngung" viewBox="0 0 24 24"><path d="M8.5 6v12M15.5 6v12" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></symbol>
        <symbol id="i-chay" viewBox="0 0 24 24"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></symbol>
        <symbol id="i-lai" viewBox="0 0 24 24"><path d="M5.5 12a6.5 6.5 0 1 0 2.2-4.9M5 4.5v4h4" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/></symbol>
        <symbol id="i-loa" viewBox="0 0 24 24"><path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5z" fill="currentColor"/><path d="M15.2 9.2a4 4 0 0 1 0 5.6M17.9 6.6a7.6 7.6 0 0 1 0 10.8" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></symbol>
        <symbol id="i-loa-tat" viewBox="0 0 24 24"><path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5z" fill="currentColor"/><path d="m15.5 9.5 5 5m0-5-5 5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></symbol>
        <path id="vien-may" d="M0,70V46a37,31.08 0 0 1 74,0a29,24.36 0 0 1 58,0a45,37.8 0 0 1 90,0a33,27.72 0 0 1 66,0a41,34.44 0 0 1 82,0a27,22.68 0 0 1 54,0a48,40.32 0 0 1 96,0a35,29.4 0 0 1 70,0a30,25.2 0 0 1 60,0a44,36.96 0 0 1 88,0a32,26.88 0 0 1 64,0a39,32.76 0 0 1 78,0a46,38.64 0 0 1 92,0a28,23.52 0 0 1 56,0a42,35.28 0 0 1 84,0a34,28.56 0 0 1 68,0V70Z"/>
    </svg>

    @if ($soLieu)
        <script type="application/json" id="so-lieu">{!! json_encode([...$soLieu, 'kyHieu' => TienIch::kyHieu(NuocWeb::tienTe())], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
    @endif

    <a class="nut-ve" href="{{ route('home') }}"><svg aria-hidden="true"><use href="#i-trai"/></svg>Cửa hàng</a>

    {{-- Cua dong san tu luc may chu tra trang, che phan dang tai; ung-dung.js ve canh cua roi mo ra. --}}
    <div class="cua-dien dong" id="cua-dien" aria-hidden="true" translate="no" wire:ignore>
        <div class="cua-dien__nang"></div>
        <div class="cua-dien__canh cua-dien__canh--trai"></div>
        <div class="cua-dien__canh cua-dien__canh--phai"></div>
        <div class="cua-dien__bien"><b>Cung Xuân</b></div>
    </div>

    <main id="dien" tabindex="-1" wire:ignore>
        <h1 class="an-chu">Recap 2026</h1>

        <section id="san-chau" aria-label="Sân chầu mười hai linh thú">
            <div class="canh">
                <canvas id="troi" aria-hidden="true"></canvas>
                <p class="an-chu">Mười hai linh thú đứng chầu hai bên thảm hoa, bên trái là nam, bên phải là nữ: chuột, trâu, hổ, mèo, rồng, rắn, ngựa, dê, khỉ, gà, chó, heo. Pháo hoa nở thành hoa mai, hoa đào trên trời xanh.</p>

                <div class="san-khau" id="san-khau">
                    <div class="sk-trong">
                        <div class="ke" id="ke"></div>
                        @unless ($soLieu)
                            <p class="ke__trong" aria-hidden="true"><span class="tia-sang"></span><b>Recap<br>2026</b></p>
                        @endunless
                        <div class="man man--trai"></div><div class="man man--phai"></div>
                        <button class="day-keo" type="button" disabled aria-label="Kéo dây để mở rèm"><span class="day-keo__hinh"></span></button>
                    </div>
                    <div class="sk-khung"></div>
                    <div class="sk-dien"></div>
                    <div class="hoanh-phi" role="status"><span class="hoanh-phi__nho"></span><strong class="hoanh-phi__to"></strong></div>
                    <div class="hao-quang tia-sang" aria-hidden="true"></div>
                    <div class="nv nv--ngo"></div><div class="nv nv--mui"></div>
                    <div class="den-bay" aria-hidden="true" translate="no"><div class="den-nam"></div></div>
                </div>

                <canvas class="quay" id="quay" aria-hidden="true"></canvas>
                <div class="goc-nut">
                    <button class="nut-trang" type="button" id="nut-bo" hidden>Bỏ qua</button>
                    <button class="nut-trang nut-tron" type="button" id="nut-tieng" hidden aria-label="Tiếng trống" aria-pressed="true"><svg aria-hidden="true"><use href="#i-loa"/></svg></button>
                </div>

                <div class="chan-canh">
                    <div class="chu-dan" id="chu-dan"><b></b><span></span></div>
                    <div class="chan-canh__nut">
                        <button class="nut-trang" type="button" id="nut-di" hidden><svg aria-hidden="true"><use href="#i-ngung"/></svg><span>Dừng lại</span></button>
                        <button class="nut-xuan" type="button" id="nut-toi" hidden>Tới sân khấu</button>
                        <button class="nut-xuan" type="button" id="nut-keo" hidden>Kéo dây mở rèm</button>
                        <button class="nut-trang" type="button" id="nut-lai" hidden><svg aria-hidden="true"><use href="#i-lai"/></svg>Xem lại</button>
                        <button class="nut-xuan" type="button" id="nut-xem" hidden>{{ $soLieu ? 'Xem từng món' : 'Xem tiếp' }}<svg aria-hidden="true"><use href="#i-xuong"/></svg></button>
                    </div>
                </div>
            </div>
        </section>

        <div id="tong-ket" hidden>
            {!! $vienMay('#a9dbf4') !!}
            @if ($soLieu)
                <section class="rx rx-mon" aria-labelledby="rx-mon-ten">
                    <div class="rx-khung">
                        <h2 id="rx-mon-ten" tabindex="-1">Những món bạn đã mua</h2>
                        @if (count($ky) > 1)
                            <div class="chon-nam" role="group" aria-label="Chọn năm">
                                @foreach ($ky as $k)
                                    <button type="button" data-nam="{{ $k['nam'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $k['nam'] ? 'Năm '.$k['nam'] : 'Tất cả' }}</button>
                                @endforeach
                            </div>
                        @endif
                        <p class="rx-mo" id="rx-mon-mo" aria-live="polite"></p>
                    </div>
                    <div class="phoi" id="phoi" role="region" aria-label="Các món đã mua, xếp theo tháng" tabindex="0"><ul></ul></div>
                    <div class="rx-khung phoi__nut">
                        <button class="nut-trang" type="button" data-phoi="-1" aria-label="Các món trước"><svg aria-hidden="true"><use href="#i-trai"/></svg></button>
                        <button class="nut-trang" type="button" data-phoi="1" aria-label="Các món sau"><svg aria-hidden="true"><use href="#i-phai"/></svg></button>
                        <a class="rx-lien-ket" id="rx-mon-nua" href="{{ route('don-hang') }}" hidden>Xem tất cả đơn đã mua</a>
                    </div>
                </section>
                {!! $vienMay('#fff6d8') !!}
                <section class="rx rx-vang" aria-labelledby="rx-vang-ten">
                    <div class="rx-khung">
                        <h2 id="rx-vang-ten">Năm món đắt nhất</h2>
                        <p class="rx-mo">Xếp thứ bậc như bảng vàng khoa cử ngày xưa.</p>
                        <ol class="bang-vang" id="bang-vang"></ol>
                    </div>
                </section>
                {!! $vienMay('#bfe8fb') !!}
                <section class="rx rx-dieu" aria-labelledby="rx-dieu-ten">
                    <div class="rx-khung">
                        <h2 id="rx-dieu-ten">Mười hai tháng, mười hai cánh diều</h2>
                        <p class="rx-mo" id="rx-dieu-mo"></p>
                        <p class="dieu__dem" aria-hidden="true"><b></b><span></span></p>
                    </div>
                    <div class="dieu" id="dieu"><div class="dieu__ve"></div><div class="dieu__chu" role="status" hidden></div></div>
                    <div class="rx-khung">
                        <details class="dieu__bang">
                            <summary>Xem số tiền từng tháng</summary>
                            <table><thead><tr><th scope="col">Tháng</th><th scope="col">Đã mua</th></tr></thead><tbody></tbody></table>
                        </details>
                    </div>
                </section>
                <section class="rx rx-ke" aria-labelledby="rx-ke-ten">
                    <div class="rx-khung">
                        <h2 id="rx-ke-ten">Linh thú kể chuyện năm qua</h2>
                        <ul class="ke-chuyen" id="ke-chuyen"></ul>
                    </div>
                </section>
            @else
                <section class="rx rx-mon rx-moi" aria-labelledby="rx-mon-ten">
                    <div class="rx-khung">
                        @guest
                            <h2 id="rx-mon-ten" tabindex="-1">Bạn đã mua những gì năm qua?</h2>
                            <p class="rx-mo">Đăng nhập để xem từng món đã mua, năm món đắt nhất và mười hai cánh diều chi tiêu của riêng bạn.</p>
                            <button class="nut-xuan" type="button" wire:click="dangNhap" wire:loading.attr="disabled">Đăng nhập để xem</button>
                        @else
                            <h2 id="rx-mon-ten" tabindex="-1">Chưa có món nào để kể</h2>
                            <p class="rx-mo">Trang này kể lại những đơn đã hoàn thành đến hết năm 2026, và bạn chưa có đơn nào như vậy. Đã mua tại cửa hàng? <a href="{{ route('tai-khoan') }}">Xác minh số điện thoại</a> để thấy cả những đơn đó.</p>
                            <a class="nut-xuan" href="{{ route('cua-hang') }}">Xem hàng đang bán</a>
                        @endguest
                    </div>
                </section>
            @endif
            @auth
                <livewire:qua-nam-moi />
            @endauth
            {!! $vienMay('#58b9f0') !!}
            <section class="cam-on" aria-labelledby="cam-on-ten">
                <h2 class="an-chu" id="cam-on-ten">Lời cảm ơn</h2>
                <div class="cam-on__tia tia-sang" aria-hidden="true"></div>
                <canvas class="cam-on__troi" aria-hidden="true"></canvas>
                <div class="cam-on__canh" aria-hidden="true"></div>
                <div class="cam-on__loi">
                    <div class="cuon">
                        <div class="cuon__truc" aria-hidden="true"></div>
                        <div class="cuon__giay">
                            <div class="cam-on__chu">
                                <canvas aria-hidden="true"></canvas>
                                <p class="cam-on__van">Cảm ơn bạn đã đồng hành cùng Cherry suốt năm 2026. Chúc bạn năm mới an khang, vạn sự như ý!</p>
                                <span class="cam-on__dau" translate="no"></span><span class="cam-on__but"></span>
                            </div>
                        </div>
                        <div class="cuon__truc cuon__truc--duoi" aria-hidden="true"></div>
                    </div>
                    <div class="cam-on__nut">
                        <button class="nut-trang" type="button" id="viet-lai">Hiện hết chữ</button>
                        <a class="nut-xuan" href="{{ route('home') }}">Về cửa hàng</a>
                    </div>
                </div>
                <div class="cam-on__duoi" aria-hidden="true"></div>
            </section>
        </div>
    </main>
</div>
