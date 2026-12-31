<?php

use App\Modules\DonTrucTuyen\Livewire\TrangMuaHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\DonTrucTuyen\Support\LocSanPham;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\TinhPhuong;
use App\Modules\NoiDung\Support\TheSeo;
use App\Modules\NoiDung\Support\TinTuc;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Modules\Nen\Support\TienIch;

new #[Layout('layouts::cua-hang')] #[Title('Trang chủ')] class extends TrangMuaHang {
    private const SO_SAN_PHAM = 8;

    /** Phuong Hoan Kiem, Hai Chau, Sai Gon: ba thanh pho, de minh hoa mot gia o Viet Nam; nuoc khac lay ba cua hang dau. */
    private const NOI_SO_GIA = [70, 20242, 26740];

    /** San pham giao duoc den noi giao: cua hang gan truoc, bang nhau thi ban chay truoc. */
    #[Computed]
    public function coSan(): array
    {
        $cuaHang = $this->danhMuc['cuaHang'];
        $id = DanhMucWeb::nho('trang-chu:'.$this->noiGiao['ma'], fn (): array => (new LocSanPham(chon: ['kho' => ['giao']], viDo: $this->noiGiao['vi_do'], kinhDo: $this->noiGiao['kinh_do'], cuaHang: $cuaHang))->id('gan-ban', self::SO_SAN_PHAM));

        // Loc lai tren so doc truc tiep: cua hang vua het hang thi bo san pham do.
        return array_values(array_filter(
            array_map(fn (array $sp) => $sp + ['gan' => $this->ganNhat($sp)], DanhMucWeb::sanPham($id, $cuaHang)),
            fn (array $sp) => DanhMucWeb::giaoDuoc($sp['gan']),
        ));
    }

    /** Cua hang, gan toa do truoc; cua hang chua co toa do xep cuoi. */
    private function cuaHangTheoKhoangCach(float $viDo, float $kinhDo): array
    {
        $km = fn (\stdClass $c) => TienIch::kmGiua($viDo, $kinhDo, $c) ?? INF;
        $ds = array_values($this->danhMuc['cuaHang']);
        usort($ds, fn (\stdClass $a, \stdClass $b) => $km($a) <=> $km($b));

        return $ds;
    }

    public function with(): array
    {
        $cuaHang = $this->cuaHangTheoKhoangCach($this->noiGiao['vi_do'], $this->noiGiao['kinh_do']);
        $soMau = DanhMucWeb::nho('dem-nhom', LocSanPham::demNhom(...))['nhom'];

        $noiSoGia = NuocWeb::ma() === NuocWeb::GOC ? [] : array_column(array_slice($cuaHang, 0, 3), null, 'id');
        foreach (NuocWeb::ma() === NuocWeb::GOC ? self::NOI_SO_GIA : [] as $noi) {
            ['vi_do' => $viDo, 'kinh_do' => $kinhDo] = TinhPhuong::tim($noi, NuocWeb::GOC);
            if ($gan = $this->cuaHangTheoKhoangCach($viDo, $kinhDo)[0] ?? null) {
                $noiSoGia[$gan->id] = $gan;
            }
        }

        return [
            'cuaHang' => $cuaHang,
            'soMau' => $soMau,
            'noiSoGia' => $noiSoGia,
            'noiBat' => $this->coSan[0] ?? null,
            'tinMoi' => TinTuc::moiNhat(),
            'tenKhu' => Str::lcfirst($this->noiGiao['ten']),
            'macDinh' => NoiGiao::daChon() === null,
        ];
    }
    public function render()
    {
        return $this->view()->layoutData(['seo' => TheSeo::trang(
            'Trang chủ',
            'Giá trên web là giá tại quầy, ở mọi cửa hàng. Đặt trực tuyến, cửa hàng gần bạn giao đến tận nơi.',
            TheSeo::diaChi('home'),
        ), 'duLieuCoCauTruc' => TheSeo::trangWeb()]);
    }
}; ?>

@php
    $dsNhom = $this->danhMuc['nhom'];
    $gia = fn (int $dong) => \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($dong);
@endphp

<div>
    <x-dau-trang>
        <livewire:noi-giao gon />

        @include('partials.o-tim')
    </x-dau-trang>

    <main class="trang-chu">
        <section @class(['khung', 'mo-dau', 'mo-dau--mot-cot' => ! $noiBat])>
            <div class="mo-dau__chu">
                <h1>Có sẵn ở cửa hàng gần bạn.</h1>
                @php $nhanDon = \App\Modules\Nen\Settings\BusinessSettings::dangNhanDon(); @endphp
                <p>Giá trên web là giá tại quầy, ở mọi cửa hàng. {{ $nhanDon ? 'Đặt trực tuyến, cửa hàng gần bạn giao đến tận nơi.' : '' }}</p>
                <div class="mo-dau__nut">
                    <a class="nut nut-chinh" href="#co-san">Xem hàng gần bạn</a>
                    <a class="nut nut-vien" href="{{ route('cua-hang') }}">Tất cả sản phẩm</a>
                </div>
                <ul class="mo-dau__y">
                    @if ($nhanDon) <li>Trả tiền khi nhận hàng</li> @endif
                    <li>Giá đã gồm thuế GTGT</li>
                    @if ($nhanDon) <li>Xem lại đơn trong tài khoản</li> @endif
                </ul>
            </div>

            @if ($noiBat)
                <div class="mo-dau__san-khau" role="group" aria-label="{{ $noiBat['ten'] }} còn hàng ở đâu">
                    <div class="mo-dau__may">
                        @if ($noiBat['anh'])
                            <img src="{{ $noiBat['anh']['url'] }}" alt="{{ $noiBat['anh']['mo_ta'] }}">
                        @else
                            <svg style="--than: {{ $noiBat['mau'][1] }}; --man: {{ $noiBat['mau'][2] }}; --phu: {{ $noiBat['mau'][3] }}" aria-hidden="true"><use href="#{{ $noiBat['hinh'] }}"/></svg>
                        @endif
                    </div>
                    <div class="the-con-hang">
                        <div class="the-con-hang__dau">
                            <p>
                                <b>{{ $noiBat['ten'] }}</b>
                                <span class="phu">{{ $noiBat['bh'] ? 'Bảo hành '.$noiBat['bh'].' tháng' : 'Không bảo hành' }}</span>
                            </p>
                            <p class="the-con-hang__gia so">{{ $gia($noiBat['gia']) }}</p>
                        </div>
                        <p class="the-con-hang__nhan">
                            @if ($macDinh) @include('partials.dang-xem-quanh') @else Cửa hàng quanh {{ $tenKhu }} @endif
                        </p>
                        <ul>
                            @foreach (array_slice($cuaHang, 0, 3) as $c)
                                @php
                                    $con = in_array($c->id, $noiBat['kho']);
                                    $km = TienIch::kmGiua($this->noiGiao['vi_do'], $this->noiGiao['kinh_do'], $c);
                                @endphp
                                <li wire:key="gan-{{ $c->id }}">
                                    <i @class(['cham', 'cham-xanh' => $con, 'cham-xam' => ! $con])></i>
                                    <span translate="no">{{ $c->name }}</span>
                                    <span class="phu so">{{ $km === null ? '' : number_format($km, 1, ',', '').' km' }}</span>
                                    <b>{{ $con ? 'Còn' : 'Hết' }}</b>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </section>

        @if ($dsNhom)
            <section class="khung danh-muc" aria-labelledby="tieu-de-danh-muc">
                <h2 id="tieu-de-danh-muc" class="an-chu">Danh mục</h2>
                <ul>
                    @foreach ($dsNhom as $idNhom => $n)
                        <li>
                            <a href="{{ route('cua-hang', ['nhom' => $idNhom]) }}">
                                <span><svg class="bt" aria-hidden="true"><use href="#{{ $n['bieu_tuong'] }}"/></svg></span>
                                {{ $n['ten'] }}
                                <small class="so">{{ $soMau[$idNhom] ?? 0 }} mẫu</small>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="khung" id="co-san" aria-labelledby="tieu-de-co-san">
            <div class="dau-muc">
                <div>
                    <h2 id="tieu-de-co-san">{{ $macDinh ? 'Có sẵn ở cửa hàng' : 'Có sẵn quanh '.$tenKhu }}</h2>
                    @if ($macDinh)
                        <p>@include('partials.dang-xem-quanh')</p>
                    @endif
                    <p>Sắp theo cửa hàng gần nhất còn hàng.</p>
                </div>
                <a class="chu-lien-ket" href="{{ route('cua-hang') }}">Xem tất cả sản phẩm</a>
            </div>
            @if ($this->coSan)
                <ul class="luoi-sp">
                    @foreach ($this->coSan as $sp)
                        @include('partials.the-san-pham')
                    @endforeach
                </ul>
            @else
                <div class="trong">
                    <p>Chưa có hàng giao được đến {{ $tenKhu }}.</p>
                    <a class="nut nut-vien nut-nho" href="{{ route('cua-hang') }}">Xem tất cả sản phẩm</a>
                </div>
            @endif
        </section>

        @if ($noiBat && $noiSoGia)
            <section class="khung mot-gia" aria-labelledby="tieu-de-mot-gia">
                <div>
                    <h2 id="tieu-de-mot-gia">Một giá, mua ở đâu cũng vậy.</h2>
                    <p>Giá niêm yết trên trang web cũng là giá tại quầy của mọi cửa hàng.</p>
                </div>
                <div class="bien-lai">
                    <p><b>{{ $noiBat['ten'] }}</b></p>
                    <dl>
                        <div><dt>Trên trang web</dt><dd class="so">{{ $gia($noiBat['gia']) }}</dd></div>
                        @foreach ($noiSoGia as $c)
                            <div wire:key="gia-{{ $c->id }}"><dt translate="no">{{ $c->name }}</dt><dd class="so">{{ $gia($noiBat['gia']) }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            </section>
        @endif

        @if ($nhanDon)
            <section class="khung" aria-labelledby="tieu-de-dat-hang">
                <div class="dau-muc"><h2 id="tieu-de-dat-hang">Đặt trên web, cửa hàng gần bạn mang đến.</h2></div>
                <ol class="hanh-trinh">
                    <li><h3>Bạn đặt hàng</h3><p>Đăng nhập, điền địa chỉ. Trả tiền khi nhận hàng.</p></li>
                    <li><h3>Chờ xác nhận</h3><p>Đơn chuyển cho cửa hàng gần bạn còn đủ hàng.</p></li>
                    <li><h3>Đang giao</h3><p>Nhân viên của chính cửa hàng đó mang hàng đến.</p></li>
                    <li><h3>Đã giao</h3><p>Hạn bảo hành tính từ ngày bạn nhận hàng.</p></li>
                </ol>
            </section>
        @endif

        @if ($tinMoi->isNotEmpty())
            <section class="khung" aria-labelledby="tieu-de-tin-moi">
                <div class="dau-muc">
                    <h2 id="tieu-de-tin-moi">Tin mới</h2>
                    <a class="chu-lien-ket" href="{{ route('tin-tuc') }}">Xem tất cả tin</a>
                </div>
                <ul class="luoi-tin">
                    @foreach ($tinMoi as $bai)
                        @include('partials.the-tin')
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($cuaHang)
            <section class="khung" aria-labelledby="tieu-de-cua-hang">
                <div class="dau-muc"><h2 id="tieu-de-cua-hang">{{ count($cuaHang) }} cửa hàng</h2></div>
                {{-- Ba cua hang gan nhat hien san (da xep theo khoang cach), con lai mo tai cho. --}}
                <ul class="ds-cua-hang">
                    @foreach (array_slice($cuaHang, 0, 3) as $c)
                        <li wire:key="ch-{{ $c->id }}">
                            <b class="ma">{{ $c->code }}</b>
                            <div>
                                <h3 translate="no">{{ $c->name }}</h3>
                                <p class="phu">{{ implode(' · ', array_filter([$c->address, $c->phone])) }}</p>
                            </div>
                            @if ($c->latitude !== null && $c->longitude !== null)
                                <a class="chu-lien-ket" href="https://www.google.com/maps/search/?api=1&query={{ (float) $c->latitude }},{{ (float) $c->longitude }}" target="_blank" rel="noopener" >Chỉ đường<span class="an-chu"> đến <span translate="no">{{ $c->name }}</span>, mở trang mới</span></a>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if (count($cuaHang) > 3)
                    <details class="them-cua-hang" wire:ignore.self>
                        <summary class="nut nut-vien">Xem tất cả {{ count($cuaHang) }} cửa hàng</summary>
                        <ul class="ds-cua-hang">
                            @foreach (array_slice($cuaHang, 3) as $c)
                                <li wire:key="ch-{{ $c->id }}">
                                    <b class="ma">{{ $c->code }}</b>
                                    <div>
                                        <h3 translate="no">{{ $c->name }}</h3>
                                        <p class="phu">{{ implode(' · ', array_filter([$c->address, $c->phone])) }}</p>
                                    </div>
                                    @if ($c->latitude !== null && $c->longitude !== null)
                                        <a class="chu-lien-ket" href="https://www.google.com/maps/search/?api=1&query={{ (float) $c->latitude }},{{ (float) $c->longitude }}" target="_blank" rel="noopener" >Chỉ đường<span class="an-chu"> đến <span translate="no">{{ $c->name }}</span>, mở trang mới</span></a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>
        @endif
    </main>

    @include('partials.hop-chon')
</div>
