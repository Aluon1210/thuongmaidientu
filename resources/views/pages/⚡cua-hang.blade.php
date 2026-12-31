<?php

use App\Modules\DonTrucTuyen\Livewire\TrangMuaHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\LocSanPham;
use App\Modules\NoiDung\Support\TheSeo;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

new #[Layout('layouts::cua-hang')] #[Title('Sản phẩm')] class extends TrangMuaHang {
    public const SAP_XEP = [
        'gan' => 'Gần bạn nhất',
        'ban' => 'Bán chạy',
        'moi' => 'Mới nhất',
        'gia-tang' => 'Giá thấp đến cao',
        'gia-giam' => 'Giá cao đến thấp',
        'sao' => 'Đánh giá cao',
    ];

    private const MOI_LAN = 12;

    /** Cuon toi cuoi thi tu tai den chung nay san pham, sau do cho bam nut de con xuong duoc chan trang. */
    public const TU_TAI_DEN = 48;

    /** Cac bo loc nhieu lua chon: HOAC trong cung nhom, VA giua cac nhom. */
    private const NHOM_NHIEU_LUA_CHON = ['con', 'gia', 'tt', 'bh', 'sao', 'kho'];

    /** Nhom hang cap 1 dang xem; rong la tat ca. */
    #[Url(history: true)]
    public string $nhom = '';

    #[Url]
    public array $con = [];

    #[Url]
    public array $gia = [];

    /** Thuoc tinh bien the, moi phan tu dang "slug-thuoc-tinh:gia tri". */
    #[Url]
    public array $tt = [];

    #[Url]
    public array $bh = [];

    #[Url]
    public array $sao = [];

    #[Url]
    public array $kho = [];

    #[Url]
    public string $q = '';

    #[Url(except: 'gan')]
    public string $sap = 'gan';

    /** Khoang gia tu nhap, tinh bang dong. */
    #[Url]
    public string $tu = '';

    #[Url]
    public string $den = '';

    #[Locked]
    public int $hien = self::MOI_LAN;

    /** O nhap khoang gia, tinh bang trieu dong. */
    public string $tuNhap = '';

    public string $denNhap = '';

    public function mount(): void
    {
        $this->chuanHoa();
        $this->tuNhap = $this->tu === '' ? '' : $this->trieu((int) $this->tu);
        $this->denNhap = $this->den === '' ? '' : $this->trieu((int) $this->den);
    }

    public function updated(): void
    {
        $this->chuanHoa();
        $this->hien = self::MOI_LAN;
    }

    public function chonNhom(string $nhom, string $con = ''): void
    {
        $doiNhom = $nhom !== $this->nhom;
        if ($doiNhom) {
            $this->nhom = $nhom;
            $this->con = [];
            $this->tt = [];
        }
        if ($con !== '') {
            $this->con = [$con];
        }
        $this->chuanHoa();
        $this->hien = self::MOI_LAN;

        if ($doiNhom) {
            $this->dispatch('da-doi-nhom');
        }
    }

    public function batCon(string $con): void
    {
        $this->con = in_array($con, $this->con, true)
            ? array_values(array_diff($this->con, [$con]))
            : [...$this->con, $con];
        $this->chuanHoa();
        $this->hien = self::MOI_LAN;
    }

    public function bo(string $khoa, string $giaTri = ''): void
    {
        if ($khoa === 'q') {
            $this->q = '';
        } elseif ($khoa === 'gia-tu-chon') {
            $this->reset('tu', 'den', 'tuNhap', 'denNhap');
        } elseif (in_array($khoa, self::NHOM_NHIEU_LUA_CHON, true)) {
            $this->{$khoa} = array_values(array_diff($this->{$khoa}, [$giaTri]));
        }
        $this->hien = self::MOI_LAN;
    }

    public function xoaHet(): void
    {
        $this->reset('con', 'gia', 'tt', 'bh', 'sao', 'kho', 'q', 'tu', 'den', 'tuNhap', 'denNhap', 'hien');
        $this->resetErrorBag();
    }

    public function apDungGia(): void
    {
        $tu = $this->docTrieu($this->tuNhap);
        $den = $this->docTrieu($this->denNhap);
        if ($tu === false || $den === false) {
            $this->addError('gia', 'Nhập số triệu '.\App\Modules\DonTrucTuyen\Support\NuocWeb::tenTien().' từ 0 đến 1000, ví dụ 5 hoặc 7,5.');

            return;
        }
        if ($tu !== null && $den !== null && $tu > $den) {
            [$tu, $den] = [$den, $tu];
        }
        $this->resetErrorBag('gia');
        $this->tu = (string) $tu;
        $this->den = (string) $den;
        $this->tuNhap = $tu === null ? '' : $this->trieu($tu);
        $this->denNhap = $den === null ? '' : $this->trieu($den);
        $this->hien = self::MOI_LAN;
    }

    public function xemThem(): void
    {
        $this->hien += self::MOI_LAN;
    }

    /** Ket qua, so dem tung lua chon va cac bo loc dang bat; tinh mot lan cho moi lan ve. */
    /** Lan tai do cuon trang, tach rieng de giao dien an khoi Xem them trong luc cho (khoi bi khung cho day lech). */
    public function tuTai(): void
    {
        $this->xemThem();
    }

    #[Computed]
    public function trang(): array
    {
        $nhomLoc = $this->nhomLoc();
        $chon = [];
        foreach ($nhomLoc as $nl) {
            $chon[$nl['khoa']] = $this->dangChon($nl['khoa']);
        }

        $dieuKien = [$this->nhom, $chon, $this->q, $this->tu, $this->den, $this->noiGiao['vi_do'], $this->noiGiao['kinh_do']];
        $kq = DanhMucWeb::nho('trang:'.md5(serialize([$dieuKien, $this->sap, $this->hien])), function () use ($dieuKien, $nhomLoc): array {
            $tenThuocTinh = [];
            foreach (array_keys($this->luaChon()['tt']) as $ten) {
                $tenThuocTinh[Str::slug($ten)][] = $ten;
            }
            $loc = new LocSanPham(...[...$dieuKien, $this->danhMuc['cuaHang'], $tenThuocTinh]);

            // So dem bo qua chinh nhom cua lua chon, de thay tick them se ra bao nhieu san pham.
            $dem = [];
            foreach ($nhomLoc as $nl) {
                $dem[$nl['khoa']] = $loc->dem($nl['khoa']);
            }

            $tatCa = LocSanPham::demNhom();

            return ['id' => $loc->id($this->sap, $this->hien), 'tong' => $loc->tong(), 'dem' => $dem, 'nhom' => $tatCa['nhom'], 'tong_tat_ca' => $tatCa['tong']];
        });

        $soChon = [];
        foreach ($nhomLoc as $nl) {
            $soChon[$nl['khoa']] = count($this->dangChon($nl['khoa']));
        }

        $dangLoc = [];
        if ($this->q !== '') {
            $dangLoc[] = ['khoa' => 'q', 'gia_tri' => '', 'nhan' => 'Tìm “'.$this->q.'”'];
        }
        foreach ($nhomLoc as $nl) {
            foreach ($this->dangChon($nl['khoa']) as $g) {
                $dangLoc[] = ['khoa' => $nl['bien'], 'gia_tri' => $g, 'nhan' => ($nl['bien'] === 'tt' ? $nl['ten'].': ' : '').$nl['lua_chon'][$g]];
            }
        }
        if ($this->tu !== '' || $this->den !== '') {
            $dangLoc[] = ['khoa' => 'gia-tu-chon', 'gia_tri' => '', 'nhan' => $this->nhanGiaTuChon()];
        }

        return [
            'nhomLoc' => $nhomLoc,
            'dem' => $kq['dem'],
            'demNhom' => $kq['nhom'],
            'tongTatCa' => $kq['tong_tat_ca'],
            'tong' => $kq['tong'],
            'sanPham' => array_map(fn (array $sp) => $sp + ['gan' => $this->ganNhat($sp)], DanhMucWeb::sanPham($kq['id'], $this->danhMuc['cuaHang'])),
            'dangLoc' => $dangLoc,
            'soChon' => $soChon,
        ];
    }

    /** Gia tri tu URL hoac tu trinh duyet co the bat ky: chi giu nhung gi trang biet. */
    private function chuanHoa(): void
    {
        $this->nhom = isset($this->danhMuc['nhom'][$this->nhom]) ? $this->nhom : '';
        $this->sap = isset(self::SAP_XEP[$this->sap]) ? $this->sap : 'gan';
        $this->q = mb_substr(trim($this->q), 0, 80);
        $this->tu = ctype_digit($this->tu) ? $this->tu : '';
        $this->den = ctype_digit($this->den) ? $this->den : '';

        $hopLe = [];
        foreach ($this->nhomLoc() as $nl) {
            foreach (array_keys($nl['lua_chon']) as $g) {
                $hopLe[$nl['bien']][] = (string) $g;
            }
        }
        foreach (self::NHOM_NHIEU_LUA_CHON as $bien) {
            $chon = array_filter($this->{$bien}, 'is_string');
            $this->{$bien} = array_values(array_unique(array_intersect($chon, $hopLe[$bien] ?? [])));
        }
    }

    /** Cac nhom loc cua danh muc dang xem; thuoc tinh bien the lay tu chinh san pham trong danh muc. */
    private function nhomLoc(): array
    {
        $nhom = $this->danhMuc['nhom'][$this->nhom] ?? null;
        $coSan = $this->luaChon();
        // "Con hang, giao duoc" dung dau: la nhom quyet dinh mua duoc hay khong.
        $ds = [['khoa' => 'kho', 'bien' => 'kho', 'ten' => 'Còn hàng, giao được', 'lua_chon' => [
            'giao' => 'Giao được đến '.Str::lcfirst($this->noiGiao['ten']),
            'gan' => 'Còn trong 5 km quanh '.(\App\Modules\DonTrucTuyen\Support\NoiGiao::daChon() ? 'bạn' : Str::lcfirst($this->noiGiao['ten'])),
        ]]];

        if ($nhom) {
            $ds[] = ['khoa' => 'con', 'bien' => 'con', 'ten' => $nhom['nhan_con'], 'lua_chon' => $nhom['con']];
        }
        $ds[] = ['khoa' => 'gia', 'bien' => 'gia', 'ten' => 'Mức giá', 'lua_chon' => array_map(fn ($m) => $m[0], DanhMucWeb::MUC_GIA)];

        if ($nhom) {
            $thuocTinh = [];
            foreach ($coSan['tt'] as $ten => $cacGiaTri) {
                foreach ($cacGiaTri as $g) {
                    $thuocTinh[$ten][Str::slug($ten).':'.$g] = $g;
                }
            }
            foreach ($thuocTinh as $ten => $luaChon) {
                $ds[] = ['khoa' => 'tt:'.Str::slug($ten), 'bien' => 'tt', 'ten' => $ten, 'lua_chon' => $this->sapTheoSo($luaChon)];
            }
        }

        $baoHanh = $coSan['bh'];
        $ds[] = ['khoa' => 'bh', 'bien' => 'bh', 'ten' => 'Bảo hành', 'lua_chon' => array_combine(
            array_map('strval', $baoHanh),
            array_map(fn (int $t) => $t ? $t.' tháng' : 'Không bảo hành', $baoHanh),
        )];
        $ds[] = ['khoa' => 'sao', 'bien' => 'sao', 'ten' => 'Đánh giá', 'lua_chon' => ['4.5' => 'Từ 4,5 sao', '4' => 'Từ 4 sao']];

        return $ds;
    }

    /** Thuoc tinh va bao hanh co trong nhom dang xem. */
    private function luaChon(): array
    {
        return DanhMucWeb::nho('lua-chon:'.$this->nhom, fn (): array => LocSanPham::luaChon($this->nhom));
    }

    private function dangChon(string $khoa): array
    {
        if (str_starts_with($khoa, 'tt:')) {
            $tienTo = substr($khoa, 3).':';

            return array_values(array_filter($this->tt, fn ($g) => str_starts_with($g, $tienTo)));
        }

        return $this->{$khoa};
    }

    /** Xep 128GB truoc 1TB, 40mm truoc 44mm; mau sac giu thu tu san co. */
    private function sapTheoSo(array $luaChon): array
    {
        $so = fn (string $g) => preg_match('/^([\d.]+)\s*(TB|GB|mAh|mm)/', $g, $m)
            ? (float) str_replace('.', '', $m[1]) * ($m[2] === 'TB' ? 1024 : 1)
            : null;
        if (in_array(null, array_map($so, $luaChon), true)) {
            return $luaChon;
        }
        uasort($luaChon, fn ($a, $b) => $so($a) <=> $so($b));

        return $luaChon;
    }

    private function docTrieu(string $nhap): int|false|null
    {
        $nhap = str_replace(',', '.', trim($nhap));
        if ($nhap === '') {
            return null;
        }

        return is_numeric($nhap) && $nhap >= 0 && $nhap <= 1000 ? (int) round((float) $nhap * 1_000_000) : false;
    }

    private function trieu(int $dong): string
    {
        return rtrim(rtrim(number_format($dong / 1_000_000, 1, ',', ''), '0'), ',');
    }

    private function nhanGiaTuChon(): string
    {
        $tu = $this->tu === '' ? null : $this->trieu((int) $this->tu);
        $den = $this->den === '' ? null : $this->trieu((int) $this->den);

        return match (true) {
            $tu !== null && $den !== null => "Từ {$tu} đến {$den} triệu",
            $tu !== null => "Từ {$tu} triệu",
            default => "Đến {$den} triệu",
        };
    }
    public function render()
    {
        // Dia chi chuan chi giu nhom hang: cac bo loc, sap xep, khu vuc khong tao trang rieng.
        $tenNhom = $this->danhMuc['nhom'][$this->nhom]['ten'] ?? null;

        return $this->view()->layoutData(['seo' => TheSeo::trang(
            $tenNhom ?? 'Sản phẩm',
            ($tenNhom ?? 'Sản phẩm').' có sẵn ở cửa hàng gần bạn. Một giá ở mọi cửa hàng, đã gồm thuế GTGT.',
            TheSeo::diaChi('cua-hang', $tenNhom === null ? [] : ['nhom' => $this->nhom]),
        )]);
    }
}; ?>

@php
    $trang = $this->trang;
    $dsNhom = $this->danhMuc['nhom'];
    $nhomDangXem = $dsNhom[$nhom] ?? null;
@endphp

<div
    x-data="{ mo: false }"
    x-init="matchMedia('(min-width: 861px)').addEventListener('change', (e) => { if (e.matches) mo = false })"
    x-on:da-doi-nhom.window="$nextTick(() => document.getElementById('tieu-de')?.focus())"
>
    <x-dau-trang>
        <livewire:noi-giao gon />

        <form class="tim" role="search" action="{{ route('cua-hang') }}" wire:submit="$refresh">
            <svg class="bt" aria-hidden="true"><use href="#i-tim"/></svg>
            <input type="search" name="q" wire:model.live.debounce.350ms="q" maxlength="80" placeholder="Tìm iPhone 17, tai nghe…" aria-label="Tìm sản phẩm">
        </form>

        <x-slot:duoi>
            <nav class="khung danh-muc-ngang" aria-label="Danh mục">
                @foreach ($dsNhom as $idNhom => $n)
                    <a href="{{ route('cua-hang', ['nhom' => $idNhom]) }}" wire:click.prevent="chonNhom('{{ $idNhom }}')" @if ($nhom === $idNhom) aria-current="page" @endif>{{ $n['ten'] }}</a>
                @endforeach
            </nav>
        </x-slot:duoi>
    </x-dau-trang>

    @if (session('khong_con_ban'))
        <p class="hop-bao" role="alert">{{ session('khong_con_ban') }}</p>
    @endif

    <main class="khung trang">
        <nav class="duong-dan" aria-label="Vị trí trang">
            <ol>
                <li><a href="{{ route('home') }}">Trang chủ</a></li>
                @if ($nhomDangXem)
                    <li><a href="{{ route('cua-hang') }}" wire:click.prevent="chonNhom('')">Sản phẩm</a></li>
                    <li aria-current="page">{{ $nhomDangXem['ten'] }}</li>
                @else
                    <li aria-current="page">Sản phẩm</li>
                @endif
            </ol>
        </nav>

        <div class="dau-nhom">
            <h1 id="tieu-de" tabindex="-1">{{ $nhomDangXem['ten'] ?? 'Tất cả sản phẩm' }}</h1>
            <span class="dau-nhom__so so">{{ $nhomDangXem ? ($trang['demNhom'][$nhom] ?? 0) : $trang['tongTatCa'] }} sản phẩm</span>
        </div>
        <p class="dau-nhom__phu">Một giá ở mọi cửa hàng, đã gồm thuế GTGT. Mặc định xếp theo cửa hàng còn hàng gần {{ Str::lcfirst($this->noiGiao['ten']) }} nhất.</p>
        @if (\App\Modules\DonTrucTuyen\Support\NoiGiao::daChon() === null)
            <p class="dau-nhom__phu">@include('partials.dang-xem-quanh', ['tenKhu' => Str::lcfirst($this->noiGiao['ten'])])</p>
        @endif

        @if ($nhomDangXem)
            <div class="chip-nhom" role="group" aria-label="{{ $nhomDangXem['nhan_con'] }}">
                @foreach ($nhomDangXem['con'] as $idCon => $tenCon)
                    <button type="button" wire:key="chip-{{ $idCon }}" wire:click="batCon('{{ $idCon }}')" aria-pressed="{{ in_array($idCon, $con, true) ? 'true' : 'false' }}">{{ $tenCon }}</button>
                @endforeach
            </div>
        @endif

        <div class="bo-cuc">
            <aside
                class="bo-loc" id="bo-loc" aria-labelledby="tieu-de-bo-loc"
                wire:ignore.self
                x-bind:class="{ 'mo': mo }"
                x-bind:role="mo ? 'dialog' : null"
                x-bind:aria-modal="mo ? 'true' : null"
                x-trap.inert.noscroll="mo"
                x-on:keydown.escape.window="mo = false"
            >
                <div class="bo-loc__dau">
                    <h2 id="tieu-de-bo-loc">Bộ lọc</h2>
                    <button type="button" class="nut-tron" x-on:click="mo = false" aria-label="Đóng bộ lọc"><svg class="bt" aria-hidden="true"><use href="#i-dong"/></svg></button>
                </div>

                <div class="bo-loc__than">
                    <nav @class(['cay', 'cay--goc' => ! $nhomDangXem]) aria-labelledby="tieu-de-cay">
                        <h2 id="tieu-de-cay">Danh mục</h2>
                        <ul>
                            <li>
                                <a href="{{ route('cua-hang') }}" wire:click.prevent="chonNhom('')" @if (! $nhomDangXem) aria-current="page" @endif>
                                    Tất cả sản phẩm<small class="so">{{ $trang['tongTatCa'] }}</small>
                                </a>
                            </li>
                            @foreach ($dsNhom as $idNhom => $n)
                                <li wire:key="cay-{{ $idNhom }}">
                                    <a href="{{ route('cua-hang', ['nhom' => $idNhom]) }}" wire:click.prevent="chonNhom('{{ $idNhom }}')" @if ($nhom === $idNhom) aria-current="page" @endif>
                                        <svg class="bt-nho" aria-hidden="true"><use href="#{{ $n['bieu_tuong'] }}"/></svg>{{ $n['ten'] }}<small class="so">{{ $trang['demNhom'][$idNhom] ?? 0 }}</small>
                                    </a>
                                    @if ($nhom === $idNhom)
                                        <ul>
                                            @foreach ($n['con'] as $idCon => $tenCon)
                                                <li>
                                                    <a href="{{ route('cua-hang', ['nhom' => $idNhom, 'con' => [$idCon]]) }}" wire:click.prevent="chonNhom('{{ $idNhom }}', '{{ $idCon }}')" @class(['dang-chon' => in_array($idCon, $con, true)])>
                                                        {{ $tenCon }}<small class="so">{{ $trang['demNhom'][$idCon] ?? 0 }}</small>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    @foreach ($trang['nhomLoc'] as $nl)
                        {{-- Khoa theo danh muc de doi danh muc thi lai chi mo hai nhom dau. --}}
                        <details class="nhom-loc" @if ($loop->index < 2) open @endif wire:ignore.self wire:key="loc-{{ $nhom }}-{{ $nl['khoa'] }}">
                            <summary>
                                {{ $nl['ten'] }}
                                @if ($soDangChon = $trang['soChon'][$nl['khoa']])
                                    <b class="so"><span class="an-chu">đang chọn </span>{{ $soDangChon }}</b>
                                @endif
                                <svg class="bt-nho" aria-hidden="true"><use href="#i-xuong"/></svg>
                            </summary>
                            <fieldset x-data="{ het: false }" x-bind:class="{ 'het': het }">
                                <legend class="an-chu">{{ $nl['ten'] }}</legend>
                                @foreach ($nl['lua_chon'] as $giaTri => $nhan)
                                    @php
                                        $giaTri = (string) $giaTri;
                                        $soLuong = $trang['dem'][$nl['khoa']][$giaTri] ?? 0;
                                        $dangTick = in_array($giaTri, $this->{$nl['bien']}, true);
                                    @endphp
                                    {{-- Lua chon dang tick luon hien, du nam ngoai 6 cai dau. --}}
                                    <label @class(['lua-chon', 'lua-chon--thua' => $loop->index >= 6 && ! $dangTick]) wire:key="lc-{{ $nl['khoa'] }}-{{ $giaTri }}">
                                        <input type="checkbox" value="{{ $giaTri }}" wire:model.live="{{ $nl['bien'] }}" @disabled($soLuong === 0 && ! $dangTick)>
                                        <span>{{ $nhan }}</span>
                                        <small class="so">{{ $soLuong }}</small>
                                    </label>
                                @endforeach
                                @if (count($nl['lua_chon']) > 6)
                                    <button type="button" class="chu-lien-ket xem-them-loc" x-on:click="het = ! het" x-bind:aria-expanded="het" x-text="het ? 'Thu gọn' : 'Xem thêm'">Xem thêm</button>
                                @endif
                            </fieldset>
                            @if ($nl['khoa'] === 'gia')
                                <form class="gia-tu-chon" wire:submit="apDungGia">
                                    <label><span class="an-chu">Giá từ, triệu {{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tenTien() }}</span><input wire:model="tuNhap" inputmode="decimal" placeholder="Từ" aria-describedby="goi-y-gia"></label>
                                    <label><span class="an-chu">Giá đến, triệu {{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tenTien() }}</span><input wire:model="denNhap" inputmode="decimal" placeholder="Đến" aria-describedby="goi-y-gia"></label>
                                    <button type="submit" class="nut nut-toi">Áp dụng</button>
                                    <small id="goi-y-gia">Đơn vị: triệu {{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tenTien() }}</small>
                                    @error('gia')
                                        <small class="loi" role="alert">{{ $message }}</small>
                                    @enderror
                                </form>
                            @endif
                        </details>
                    @endforeach
                </div>

                <div class="bo-loc__chan">
                    <button type="button" class="nut nut-chinh" x-on:click="mo = false">Xem {{ $trang['tong'] }} sản phẩm</button>
                </div>
            </aside>

            <section class="vung-kq" aria-labelledby="tom-tat">
                <div class="thanh-cong-cu">
                    <button type="button" class="nut nut-vien nut-nho nut-loc" wire:ignore.self x-on:click="mo = true" aria-controls="bo-loc" x-bind:aria-expanded="mo">
                        <svg class="bt-nho" aria-hidden="true"><use href="#i-loc"/></svg>Bộ lọc
                        @if ($trang['dangLoc'])
                            <b class="nut-loc__so so"><span class="an-chu">đang bật </span>{{ count($trang['dangLoc']) }}</b>
                        @endif
                    </button>
                    <p class="tom-tat" id="tom-tat" tabindex="-1" aria-live="polite">Tìm thấy <b class="so">{{ $trang['tong'] }}</b> sản phẩm</p>
                    <label class="sap-xep">
                        <span>Sắp xếp</span>
                        <select wire:model.live="sap">
                            @foreach ($this::SAP_XEP as $maSap => $tenSap)
                                <option value="{{ $maSap }}">{{ $tenSap }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if ($trang['dangLoc'])
                    <div class="dang-loc">
                        @foreach ($trang['dangLoc'] as $chip)
                            <button
                                type="button" class="chip-bo" wire:key="bo-{{ $chip['khoa'] }}-{{ $chip['gia_tri'] }}"
                                wire:click="bo('{{ $chip['khoa'] }}', @js((string) $chip['gia_tri']))"
                                x-on:click="document.getElementById('tom-tat').focus()"
                                aria-label="Bỏ lọc {{ $chip['nhan'] }}"
                            >{{ $chip['nhan'] }}<svg aria-hidden="true"><use href="#i-dong"/></svg></button>
                        @endforeach
                        <button type="button" class="xoa-het" wire:click="xoaHet" x-on:click="document.getElementById('tom-tat').focus()">Xóa tất cả</button>
                    </div>
                @endif

                <ul class="luoi-sp" wire:loading.class="dang-tai" wire:target.except="xemThem, tuTai">
                    @foreach ($trang['sanPham'] as $sp)
                        @include('partials.the-san-pham')
                    @endforeach
                </ul>

                {{-- Khung cho trong luc tai them. --}}
                <ul class="luoi-sp luoi-cho" aria-hidden="true" wire:loading.grid wire:target="xemThem, tuTai">
                    @for ($i = 0; $i < 3; $i++)
                        <li class="sp sp--cho"><div class="sp__anh"></div><div class="sp__than"><i></i><i></i><i></i></div></li>
                    @endfor
                </ul>

                @if ($trang['tong'] > $hien && $hien < $this::TU_TAI_DEN)
                    {{-- Khoa theo so dang hien de moi trang moi co mot moc moi. --}}
                    <div wire:key="moc-{{ $hien }}" x-intersect.once.margin.300px="$wire.tuTai()"></div>
                @endif

                @if ($trang['tongTatCa'] === 0)
                    <div class="trong">
                        <p>Cửa hàng chưa có sản phẩm. Bạn quay lại sau nhé.</p>
                    </div>
                @elseif ($trang['tong'] === 0)
                    <div class="trong">
                        <p>Không có sản phẩm nào khớp các bộ lọc đang chọn.</p>
                        @if ($trang['dangLoc'])
                            <button type="button" class="nut nut-vien nut-nho" wire:click="xoaHet">Xóa bộ lọc</button>
                        @endif
                    </div>
                @else
                    <div class="xem-them" wire:loading.remove wire:target="tuTai">
                        <p class="so">Đang xem {{ min($hien, $trang['tong']) }} / {{ $trang['tong'] }} sản phẩm</p>
                        <progress max="{{ $trang['tong'] }}" value="{{ min($hien, $trang['tong']) }}" aria-hidden="true"></progress>
                        @if ($trang['tong'] > $hien)
                            <button type="button" class="nut nut-vien" wire:click="xemThem">Xem thêm {{ min(12, $trang['tong'] - $hien) }} sản phẩm</button>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </main>

    @include('partials.hop-chon')
</div>
