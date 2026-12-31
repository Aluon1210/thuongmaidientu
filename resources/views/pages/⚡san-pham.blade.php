<?php

use App\Modules\DonTrucTuyen\Livewire\TrangMuaHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\LocSanPham;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Modules\NoiDung\Actions\GuiDanhGia;
use App\Modules\NoiDung\Support\TheSeo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

new #[Layout('layouts::cua-hang')] class extends TrangMuaHang
{
    #[Locked]
    public string $duongDan = '';

    /** Phien ban dang chon, nam tren dia chi trang de gui cho nguoi khac. */
    #[Url(keep: true)]
    public string $bt = '';

    public string $so_sao = '';

    public string $noi_dung = '';

    /** Ho ten, email chi hoi khach vang lai; khach co tai khoan thi GuiDanhGia lay tu tai khoan. */
    public string $ho_ten = '';

    public string $email = '';

    /** O bay an: nguoi that de trong. */
    public string $trang_web = '';

    #[Locked]
    public bool $daGuiDanhGia = false;

    private bool $hetBan = false;

    public function mount(string $duongDan): void
    {
        $this->duongDan = $duongDan;
        // Dang ban o nuoc khac ma chua co gia o nuoc khach chon: bao ro thay vi 404.
        $bienThe = fn (bool $giu) => DanhMucWeb::bienTheDangBan($giu)->where('san_pham.duong_dan', $duongDan)->exists();
        if (! $bienThe(false) && $bienThe(true)) {
            throw new HttpResponseException(redirect()->route('cua-hang')->with('khong_con_ban', 'Sản phẩm này chưa bán ở '.NuocWeb::ten().'.'));
        }
        // Ma phien ban khong thuoc san pham nay thi ve phien ban mac dinh.
        $this->bt = (string) $this->dangChon['id'];
    }

    /** Chi chay o luot cap nhat: san pham bi go luc khach dang mo trang thi sang cua hang thay vi 404. */
    public function hydrate(): void
    {
        if (DanhMucWeb::bienTheDangBan()->where('san_pham.duong_dan', $this->duongDan)->exists()) {
            return;
        }
        $this->hetBan = true;
        session()->flash('khong_con_ban', 'Sản phẩm này không còn bán.');
        $this->redirectRoute('cua-hang');
    }

    /** Thao tac dang chay van doc san pham va gap 404; da chuyen huong roi nen bo qua. */
    public function exception(\Throwable $e, callable $stopPropagation): void
    {
        if ($this->hetBan && $e instanceof NotFoundHttpException) {
            $stopPropagation();
        }
    }

    public function updatedBt(): void
    {
        $this->bt = (string) $this->dangChon['id'];
    }

    /** Thong tin chung giong the san pham; chua dang hoac ngung ban thi khong tim thay. */
    #[Computed]
    public function sanPham(): array
    {
        $id = DanhMucWeb::sanPhamDangBan()->where('duong_dan', $this->duongDan)->value('id');

        return DanhMucWeb::sanPham($id === null ? [] : [$id], $this->danhMuc['cuaHang'])[0] ?? abort(404);
    }

    #[Computed]
    public function chiTiet(): array
    {
        return DanhMucWeb::chiTiet($this->duongDan, array_keys($this->danhMuc['cuaHang'])) ?? abort(404);
    }

    /** Phien ban theo tham so bt; khong co thi phien ban dau tien giao duoc, roi den phien ban dau tien. */
    #[Computed]
    public function dangChon(): array
    {
        $bienThe = collect($this->chiTiet['bienThe']);

        return $bienThe->firstWhere('id', (int) $this->bt)
            ?? $bienThe->first(fn (array $b) => DanhMucWeb::giaoDuoc(DanhMucWeb::ganNhat($this->noiGiao['vi_do'], $this->noiGiao['kinh_do'], $b['kho'], $this->danhMuc['cuaHang'])))
            ?? $bienThe->first();
    }

    /**
     * Mot hang nut cho moi thuoc tinh. Bam mot gia tri thi giu thuoc tinh con lai neu co phien ban khop.
     *
     * @return list<array{ten: string, luaChon: list<array{nhan: string, id: int, gia: int, chon: bool}>}>
     */
    #[Computed]
    public function nhomChon(): array
    {
        $bienThe = collect($this->chiTiet['bienThe']);
        $chon = $this->dangChon;
        $nhom = [];

        foreach ([0, 1] as $i) {
            $giaTri = $bienThe->pluck("tt.$i")->filter()->unique();
            if ($bienThe->count() < 2 || $giaTri->isEmpty()) {
                continue;
            }
            $nhom[] = [
                'ten' => $this->chiTiet['tenThuocTinh'][$i],
                'luaChon' => array_values($giaTri->map(function (string $v) use ($bienThe, $chon, $i) {
                    $cungGiaTri = $bienThe->where("tt.$i", $v);
                    $dich = $cungGiaTri->firstWhere('tt.'.(1 - $i), $chon['tt'][1 - $i]) ?? $cungGiaTri->first();

                    return ['nhan' => $v, 'id' => $dich['id'], 'gia' => $dich['gia'], 'chon' => $chon['tt'][$i] === $v];
                })->all()),
            ];
        }

        return $nhom;
    }

    /** Toi da 5 san pham cung nhom, nhom con trung thi xep truoc. */
    #[Computed]
    public function cungNhom(): array
    {
        $sp = $this->sanPham;
        $nhom = DanhMucWeb::nhomCuaId();
        $cungCha = array_keys(array_filter($nhom, fn (array $n) => $n[0] === $sp['cha']));
        $cungCon = array_keys(array_filter($nhom, fn (array $n) => $n[1] === $sp['nhom']));

        $q = (new LocSanPham)->goc()->where('san_pham.duong_dan', '!=', $sp['ma']);
        // San pham khong co nhom cap 1 thi "cung nhom" la cac san pham cung khong co.
        $sp['cha'] === ''
            ? $q->where(fn ($w) => $w->whereNull('san_pham.nhom_hang_id')->orWhereIn('san_pham.nhom_hang_id', $cungCha))
            : $q->whereIn('san_pham.nhom_hang_id', $cungCha);
        if ($cungCon !== []) {
            $q->orderByRaw('case when san_pham.nhom_hang_id in ('.implode(',', array_map(intval(...), $cungCon)).') then 0 else 1 end');
        }

        return array_map(
            fn (array $k) => $k + ['gan' => $this->ganNhat($k)],
            DanhMucWeb::sanPham($q->orderBy('san_pham.id')->limit(5)->pluck('san_pham.id')->all(), $this->danhMuc['cuaHang']),
        );
    }

    /** Them phien ban dang chon roi sang gio hang; them khong duoc thi o lai, thong bao noi vi sao. */
    public function muaNgay(): void
    {
        $truoc = GioHang::tongSoLuong();
        $this->themBienThe($this->dangChon['id']);

        if (GioHang::tongSoLuong() > $truoc) {
            $this->redirectRoute('gio-hang');
        }
    }

    public function guiDanhGia(GuiDanhGia $gui): void
    {
        // GuiDanhGia tu kiem du lieu nen Livewire khong tu xoa loi cua lan gui truoc.
        $this->resetErrorBag();
        $conBan = fn () => DanhMucWeb::sanPhamDangBan()->where('duong_dan', $this->duongDan)->value('id');
        try {
            $gui->handle(
                Auth::user(),
                (int) $conBan(),
                $this->only(['so_sao', 'noi_dung', 'ho_ten', 'email']),
                (string) request()->ip(),
                $this->trang_web,
            );
        } catch (ValidationException $loi) {
            if ($conBan() !== null) {
                throw $loi;
            }
        }

        // San pham bi go luc khach dang mo trang: ve lai trang nay se 404 nen sang trang cua hang.
        if ($conBan() === null) {
            session()->flash('khong_con_ban', 'Sản phẩm này không còn bán, không gửi được đánh giá.');
            $this->redirectRoute('cua-hang');

            return;
        }

        // Xoa ca email vua go: gia tri con giu se nam trong ma nguon trang.
        $this->reset('so_sao', 'noi_dung', 'ho_ten', 'email', 'trang_web');
        $this->daGuiDanhGia = true;
    }

    public function render()
    {
        $sp = $this->sanPham;
        $ct = $this->chiTiet;
        $anh = $ct['anh'][$ct['anhDaiDienId']] ?? (array_values($ct['anh'])[0] ?? null);
        $diaChi = TheSeo::diaChi('san-pham', $this->duongDan);
        $seo = TheSeo::trang(
            $ct['seo']['tieuDe'] ?: $sp['ten'],
            $ct['seo']['moTa'] ?: TheSeo::moTa($ct['moTa']) ?? $sp['ten'].' giá từ '.\App\Modules\DonTrucTuyen\Support\NuocWeb::tien($sp['gia']).', đã gồm thuế GTGT.',
            $diaChi,
            $anh['url'] ?? null,
            'product',
        );

        return $this->view()->title($sp['ten'])->layoutData([
            'seo' => $seo,
            'duLieuCoCauTruc' => TheSeo::sanPham($sp, $ct, $diaChi, \App\Modules\Nen\Settings\BusinessSettings::dangNhanDon()),
        ]);
    }
}; ?>

@php
    $nhanDon = \App\Modules\Nen\Settings\BusinessSettings::dangNhanDon();
    $sp = $this->sanPham;
    $ct = $this->chiTiet;
    $chon = $this->dangChon;
    $dsNhom = $this->danhMuc['nhom'];
    [, $than, $man, $phu] = $sp['mau'];
    $gan = \App\Modules\DonTrucTuyen\Support\DanhMucWeb::ganNhat($this->noiGiao['vi_do'], $this->noiGiao['kinh_do'], $chon['kho'], $this->danhMuc['cuaHang']);
    $giaoDuoc = \App\Modules\DonTrucTuyen\Support\DanhMucWeb::giaoDuoc($gan);
    $dsAnh = array_values($ct['anh']);
    $idAnh = isset($ct['anh'][$chon['anhId']]) ? $chon['anhId'] : $ct['anhDaiDienId'];
    $viTriAnh = (int) array_search($idAnh, array_keys($ct['anh']), true);
    $cuaHang = collect($this->danhMuc['cuaHang'])
        ->map(fn ($c) => ['c' => $c, 'km' => \App\Modules\Nen\Support\TienIch::kmGiua($this->noiGiao['vi_do'], $this->noiGiao['kinh_do'], $c), 'con' => in_array($c->id, $chon['kho'], true)])
        ->sortBy(fn (array $d) => $d['km'] ?? INF)
        ->values();
    $gia = \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($chon['gia']);
@endphp

<div x-data="{ dinh: false }">
    <x-dau-trang>
        <livewire:noi-giao gon />

        <form class="tim" role="search" action="{{ route('cua-hang') }}">
            <svg class="bt" aria-hidden="true"><use href="#i-tim"/></svg>
            <input type="search" name="q" maxlength="80" placeholder="Tìm iPhone 17, tai nghe…" aria-label="Tìm sản phẩm">
        </form>

        <x-slot:duoi>
            <nav class="khung danh-muc-ngang" aria-label="Danh mục">
                @foreach ($dsNhom as $idNhom => $n)
                    <a href="{{ route('cua-hang', ['nhom' => $idNhom]) }}">{{ $n['ten'] }}</a>
                @endforeach
            </nav>
        </x-slot:duoi>
    </x-dau-trang>

    <main class="khung">
        <nav class="duong-di" aria-label="Đường dẫn">
            <a href="{{ route('home') }}">Trang chủ</a>
            @isset($dsNhom[$sp['cha']])
                <span aria-hidden="true">›</span>
                <a href="{{ route('cua-hang', ['nhom' => $sp['cha']]) }}">{{ $dsNhom[$sp['cha']]['ten'] }}</a>
            @endisset
            <span aria-hidden="true">›</span>
            <span aria-current="page">{{ $sp['ten'] }}</span>
        </nav>

        <div class="ct-dau">
            <h1>{{ $sp['ten'] }}</h1>
            @if ($sp['dg'])
                <a class="sp__sao" href="#danh-gia">
                    <span aria-hidden="true">★</span>{{ number_format($sp['sao'], 1, ',', '') }}
                    <span class="sp__dg so">({{ $sp['dg'] }} đánh giá)</span>
                </a>
            @endif
            @if ($sp['ban'] > 0)
                <span class="phu so">Đã bán {{ number_format($sp['ban'], 0, ',', '.') }}</span>
            @endif
            <nav aria-label="Phần trên trang">
                <a href="#con-o-dau">Còn ở đâu</a>
                @if ($ct['moTa'] !== '')
                    <a href="#mo-ta">Mô tả</a>
                @endif
                <a href="#danh-gia">Đánh giá</a>
            </nav>
        </div>

        <div class="chi-tiet">
            <div class="ct-o-anh" wire:key="anh-{{ $chon['id'] }}" x-data="{ ds: @js($dsAnh), i: {{ $viTriAnh }} }">
                <div class="ct-anh">
                    @if ($dsAnh)
                        <img src="{{ $dsAnh[$viTriAnh]['url'] }}" x-bind:src="ds[i].url" alt="{{ $dsAnh[$viTriAnh]['moTa'] }}" x-bind:alt="ds[i].moTa">
                    @else
                        <svg style="--than: {{ $than }}; --man: {{ $man }}; --phu: {{ $phu }}" aria-hidden="true"><use href="#{{ $sp['hinh'] }}"/></svg>
                    @endif
                    @if (count($dsAnh) > 1)
                        <button type="button" class="ct-anh__lui" aria-label="Ảnh trước" x-on:click="i = (i + ds.length - 1) % ds.length">‹</button>
                        <button type="button" class="ct-anh__toi" aria-label="Ảnh sau" x-on:click="i = (i + 1) % ds.length">›</button>
                        <span class="ct-anh__so so" aria-live="polite" x-text="(i + 1) + '/' + ds.length">{{ $viTriAnh + 1 }}/{{ count($dsAnh) }}</span>
                    @endif
                </div>
                @if (count($dsAnh) > 1)
                    <div class="ct-anh-nho">
                        @foreach ($dsAnh as $a)
                            <button type="button" aria-label="Xem ảnh {{ $loop->iteration }}: {{ $a['moTa'] }}" x-on:click="i = {{ $loop->index }}" x-bind:aria-pressed="i === {{ $loop->index }}">
                                <img src="{{ $a['nho'] }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="ct-o-mua">
                <div class="the">
                    <div class="ct-hop-gia">
                        <p class="ct-gia so">{{ $gia }}</p>
                        <p class="phu">Một giá ở mọi cửa hàng, đã gồm thuế GTGT.</p>
                    </div>

                    @foreach ($this->nhomChon as $nhom)
                        {{-- Chi ghi gia o nhom ma chon gia tri khac thi gia doi. --}}
                        @php($khacGia = count(array_unique(array_column($nhom['luaChon'], 'gia'))) > 1)
                        <div class="ct-chon" role="group" aria-labelledby="nhom-{{ $loop->index }}" wire:key="nhom-{{ $loop->index }}">
                            <b id="nhom-{{ $loop->index }}">{{ $nhom['ten'] }}</b>
                            @foreach ($nhom['luaChon'] as $l)
                                <button type="button" wire:key="chon-{{ $loop->parent->index }}-{{ $loop->index }}" wire:click="$set('bt', '{{ $l['id'] }}')" aria-pressed="{{ $l['chon'] ? 'true' : 'false' }}">
                                    <span>{{ $l['nhan'] }}</span>
                                    @if ($khacGia)
                                        <small class="so">{{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($l['gia']) }}</small>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endforeach

                    @if ($qua = $this->quaCuaToi[$duongDan] ?? null)
                        <p class="sp__qua"><b>Quà năm mới:</b> một chiếc {{ $qua['ten'] }} tính {{ \App\Modules\DonTrucTuyen\Support\NuocWeb::tien($qua['gia']) }} trong giỏ.</p>
                    @endif
                    <p @class(['sp__con', 'con-xanh' => $giaoDuoc, 'con-xam' => ! $giaoDuoc])>
                        <i @class(['cham', 'cham-xanh' => $giaoDuoc, 'cham-xam' => ! $giaoDuoc])></i>
                        {{-- Mot the span de chu va ten cua hang khong thanh cac cot flex rieng. --}}
                        <span>
                            @if (! $gan)
                                Tạm hết hàng ở mọi cửa hàng
                            @elseif ($giaoDuoc)
                                Còn ở <span translate="no">{{ $gan['ten'] }}</span> · {{ number_format($gan['km'], 1, ',', '') }} km
                            @elseif ($gan['km'] === null)
                                Còn ở <span translate="no">{{ $gan['ten'] }}</span>
                            @else
                                {{-- Chua chon noi giao thi noi ro dang tinh quanh phuong mac dinh, nhu the san pham. --}}
                                Hết quanh {{ \App\Modules\DonTrucTuyen\Support\NoiGiao::daChon() ? 'bạn' : \Illuminate\Support\Str::lcfirst($this->noiGiao['ten']) }} · còn ở {{ $gan['ten'] }}
                            @endif
                        </span>
                    </p>

                    {{-- Khong giao duoc nhung con hang o dau do: cho khach doi noi giao hoac goi hoi. --}}
                    @if ($nhanDon && $gan && ! $giaoDuoc)
                        <div class="ct-nut" wire:key="nut-khac">
                            <button type="button" class="nut nut-chinh" x-on:click="$dispatch('mo-noi-giao')">Đổi nơi giao</button>
                            @if ($goi = $cuaHang->first(fn (array $d) => $d['con'] && $d['c']->phone))
                                <a class="nut nut-vien" href="tel:{{ preg_replace('/[^0-9+]/', '', $goi['c']->phone) }}">Gọi <span translate="no">{{ $goi['c']->name }} · {{ $goi['c']->phone }}</span></a>
                            @endif
                        </div>
                    @endif

                    @if ($nhanDon)
                        {{-- Thanh mua dinh hien khi khoi nut nay nam ngoai man hinh, tren hay duoi. --}}
                        <div class="ct-nut" wire:key="nut-mua" x-init="new IntersectionObserver(([e]) => dinh = ! e.isIntersecting).observe($el)">
                            <button type="button" class="nut nut-chinh ct-mua-ngay" wire:click="muaNgay" wire:loading.attr="disabled" @disabled(! $giaoDuoc)>Mua ngay</button>
                            <button type="button" class="nut nut-vien" wire:click="themBienThe({{ $chon['id'] }})" wire:loading.attr="disabled" @disabled(! $giaoDuoc)>
                                <svg class="bt" aria-hidden="true"><use href="#i-tui"/></svg>Thêm vào giỏ
                            </button>
                        </div>
                    @endif
                </div>

                <section class="the" id="con-o-dau" aria-labelledby="con-o-dau-ten">
                    <h2 id="con-o-dau-ten">Còn ở đâu <span class="phu so">{{ $cuaHang->where('con', true)->count() }}/{{ $cuaHang->count() }} cửa hàng còn hàng</span></h2>
                    <ul class="ct-kho">
                        @foreach ($cuaHang as ['c' => $c, 'km' => $km, 'con' => $con])
                            <li wire:key="kho-{{ $c->id }}">
                                <b translate="no">{{ $c->name }}</b>
                                <span @class(['sp__con', 'con-xanh' => $con, 'con-xam' => ! $con])>{{ $con ? 'Còn' : 'Hết' }}</span>
                                <span class="phu">{{ implode(' · ', array_filter([$km === null ? null : number_format($km, 1, ',', '.').' km', $c->address])) }}</span>
                                <span class="ct-kho__lien-ket">
                                    @if ($c->phone)
                                        <a class="chu-lien-ket" translate="no" href="tel:{{ preg_replace('/[^0-9+]/', '', $c->phone) }}" aria-label="Gọi {{ $c->name }}, {{ $c->phone }}">{{ $c->phone }}</a>
                                    @endif
                                    @if ($c->latitude !== null && $c->longitude !== null)
                                        <a class="chu-lien-ket" href="https://www.google.com/maps/search/?api=1&query={{ (float) $c->latitude }},{{ (float) $c->longitude }}" target="_blank" rel="noopener" >Chỉ đường<span class="an-chu"> đến <span translate="no">{{ $c->name }}</span>, mở trang mới</span></a>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <div class="ct-o-duoi">
                <section class="the" aria-labelledby="yen-tam">
                    <h2 id="yen-tam">Yên tâm khi mua</h2>
                    <ul class="ct-cam-ket">
                        <li>{{ $sp['bh'] ? 'Bảo hành '.$sp['bh'].' tháng' : 'Sản phẩm không bảo hành' }}</li>
                        <li>Một giá ở mọi cửa hàng, đã gồm thuế GTGT</li>
                        @if ($nhanDon)
                            <li>Trả tiền khi nhận hàng</li>
                            <li>Giao từ cửa hàng còn hàng gần bạn, trong {{ \App\Modules\DonTrucTuyen\Support\DanhMucWeb::banKinhGiao() }} km</li>
                        @endif
                    </ul>
                </section>

                @if ($ct['moTa'] !== '')
                    <section class="the" id="mo-ta" aria-labelledby="mo-ta-ten" x-data="{ mo: false, dai: false }" x-init="dai = $refs.nd.scrollHeight > 240">
                        <h2 id="mo-ta-ten">Mô tả</h2>
                        {{-- moTa da loc ma doc trong MoTaSanPham::hien(). --}}
                        <div class="ct-mo-ta bai__noi-dung" id="mo-ta-nd" x-ref="nd" x-bind:class="{ gon: dai && ! mo }">{!! $ct['moTa'] !!}</div>
                        <button type="button" class="nut nut-vien nut-nho" x-cloak x-show="dai" x-on:click="mo = ! mo" x-bind:aria-expanded="mo" aria-controls="mo-ta-nd" x-text="mo ? 'Thu gọn' : 'Xem thêm'"></button>
                    </section>
                @endif

                <section class="the" id="danh-gia" aria-labelledby="danh-gia-ten">
                    <h2 id="danh-gia-ten">Đánh giá {{ $sp['ten'] }}</h2>
                    @if ($ct['danhGia']->isNotEmpty())
                        <div class="ct-tong-sao">
                            <p><b class="so">{{ number_format($sp['sao'], 1, ',', '') }}</b>/5<span class="phu so">{{ $sp['dg'] }} đánh giá</span></p>
                            <ul>
                                @foreach ([5, 4, 3, 2, 1] as $so)
                                    <li class="so">
                                        <span>{{ $so }} ★</span>
                                        <progress max="{{ $sp['dg'] }}" value="{{ $ct['soSao'][$so] ?? 0 }}" aria-label="{{ $so }} sao: {{ $ct['soSao'][$so] ?? 0 }} đánh giá"></progress>
                                        <span aria-hidden="true">{{ $ct['soSao'][$so] ?? 0 }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p class="phu">Chưa có đánh giá nào cho sản phẩm này.</p>
                    @endif

                    @if ($daGuiDanhGia)
                        <p class="hop-bao" role="status" tabindex="-1" x-init="$el.focus()">Đã nhận đánh giá, chờ duyệt.</p>
                    @else
                        <details class="bieu-mau ct-gui" wire:ignore.self>
                            <summary class="nut nut-vien">Viết đánh giá</summary>
                            <form wire:submit="guiDanhGia" novalidate>
                                <div class="o">
                                    <span id="so-sao-ten">Bạn chấm mấy sao?</span>
                                    <div class="ct-cham" role="radiogroup" aria-labelledby="so-sao-ten" aria-required="true" @error('so_sao') aria-invalid="true" aria-describedby="loi-so_sao" @enderror>
                                        @foreach (range(1, 5) as $so)
                                            <label><input type="radio" name="so_sao" value="{{ $so }}" wire:model="so_sao"><span class="an-chu">{{ $so }} sao</span></label>
                                        @endforeach
                                    </div>
                                    @error('so_sao') <small class="loi" id="loi-so_sao">{{ $message }}</small> @enderror
                                </div>
                                <label class="o">
                                    <span>Nội dung (không bắt buộc)</span>
                                    <textarea wire:model="noi_dung" rows="4" maxlength="1000" @error('noi_dung') aria-invalid="true" aria-describedby="loi-noi_dung" @enderror></textarea>
                                    @error('noi_dung') <small class="loi" id="loi-noi_dung">{{ $message }}</small> @enderror
                                </label>
                                @include('partials.nguoi-gui')

                                @error('danh_gia') <p class="loi" role="alert">{{ $message }}</p> @enderror

                                <button type="submit" class="nut nut-chinh" wire:loading.attr="disabled" wire:target="guiDanhGia">Gửi đánh giá</button>
                            </form>
                        </details>
                    @endif

                    @if ($ct['danhGia']->isNotEmpty())
                        <ul class="ct-danh-gia">
                            @foreach ($ct['danhGia'] as $d)
                                <li>
                                    <p><b translate="no">{{ $d->ho_ten }}</b> · <span class="ct-sao" aria-hidden="true">{{ str_repeat('★', (int) $d->so_sao) }}</span><span class="an-chu">{{ $d->so_sao }} trên 5 sao</span></p>
                                    @if ($d->noi_dung)
                                        <p class="ct-mo-ta">{{ $d->noi_dung }}</p>
                                    @endif
                                    <span class="phu">{{ \App\Modules\Nen\Support\TienIch::ngay($d->created_at) }}</span>
                                    @if ($d->tra_loi)
                                        <p class="ct-tra-loi"><b>Cửa hàng trả lời:</b> {{ $d->tra_loi }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>

        @if ($this->cungNhom)
            <section class="ct-cung-nhom" aria-labelledby="cung-nhom">
                <h2 id="cung-nhom">Sản phẩm cùng nhóm</h2>
                <ul class="luoi-sp">
                    @foreach ($this->cungNhom as $khac)
                        @include('partials.the-san-pham', ['sp' => $khac])
                    @endforeach
                </ul>
            </section>
        @endif
    </main>

    @if ($nhanDon)
        <div class="ct-dinh" x-cloak x-show="dinh">
            <div class="khung">
                <p><b>{{ $sp['ten'] }}</b><span class="phu">{{ count($ct['bienThe']) > 1 ? $chon['ten'] : '' }}</span></p>
                <b class="ct-dinh__gia so">{{ $gia }}</b>
                <button type="button" class="nut nut-vien" wire:click="themBienThe({{ $chon['id'] }})" wire:loading.attr="disabled" @disabled(! $giaoDuoc) aria-label="Thêm vào giỏ">
                    <svg class="bt" aria-hidden="true"><use href="#i-tui"/></svg><span>Thêm vào giỏ</span>
                </button>
                <button type="button" class="nut nut-chinh" wire:click="muaNgay" wire:loading.attr="disabled" @disabled(! $giaoDuoc)>Mua ngay</button>
            </div>
        </div>
    @endif

    @include('partials.hop-chon')
</div>
