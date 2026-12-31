<?php

use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\ThanhToan\Support\MaQrChuyenKhoan;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\NoiGiao;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\TinhPhuong;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Support\SoDienThoai;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::cua-hang')] #[Title('Giỏ hàng')] class extends Component {
    /** Khoa phien giu chu khach da go o bieu mau (WEB-14). */
    private const BAN_NHAP = 'gio_hang_nhap';

    public string $ten = '';

    public string $so_dien_thoai = '';

    public string $dia_chi = '';

    public string $ghi_chu = '';

    public string $cachTra = 'khi_nhan';

    /** Tong tien dang hien cho khach, de khong dat voi gia da doi. */
    #[Locked]
    public int $tongDaXem = 0;

    public function mount(): void
    {
        if ($user = Auth::user()) {
            $khach = DB::table('khach_hang')->where('tai_khoan_id', $user->id)->first();
            $this->ten = $khach->ten ?? $user->name;
            $this->so_dien_thoai = SoDienThoai::hien($user->so_dien_thoai ?? $khach->so_dien_thoai ?? '');
            $this->dia_chi = $user->dia_chi ?? $khach->dia_chi ?? '';
        }
        // Chu khach da go truoc khi dang nhap hoac xac nhan email.
        foreach (session(self::BAN_NHAP, []) as $o => $giaTri) {
            if ($giaTri !== '') {
                $this->$o = $giaTri;
            }
        }
        $this->tongDaXem = $this->gio['tong'];
    }

    /** @var array{id: int, ten: string, so_luong: int, lan: string}|null mon vua bo, de hoan tac (WEB-16). */
    #[Locked]
    public ?array $daBo = null;

    public function updated(): void
    {
        session([self::BAN_NHAP => $this->only(['ten', 'so_dien_thoai', 'dia_chi', 'ghi_chu', 'cachTra'])]);
    }

    #[On('doi-noi-giao')]
    public function doiNoiGiao(): void
    {
        $this->resetErrorBag(['noi_giao', 'dat_hang']);
    }

    #[Computed]
    public function gio(): array
    {
        return GioHang::chiTiet();
    }

    /**
     * Ban chi doc cua luat chon cua hang luc dat: khong khoa, khong giu hang (WEB-16).
     *
     * @return array{ten: string|null, km: float|null, thieu: list<int>}|null null khi chua co noi giao hoac gio trong
     */
    #[Computed]
    public function giaoHang(): ?array
    {
        $noi = NoiGiao::choGio();
        if ($noi === null || ! $this->gio['dong']) {
            return null;
        }
        // Mon chua ban o nuoc nay khong dat duoc, nen khong tinh khi tim cua hang.
        $dangBan = array_column(array_filter($this->gio['dong'], fn (array $d): bool => $d['gia'] !== null), 'id');
        $tim = app(DatHang::class)->timCuaHang(array_intersect_key(GioHang::lay(), array_flip($dangBan)), $noi['vi_do'], $noi['kinh_do']);

        return [
            'ten' => isset($tim['id']) ? OrgUnit::query()->whereKey($tim['id'])->value('name') : null,
            'km' => $tim['km'] ?? null,
            'thieu' => $tim['thieu'] ?? [],
        ];
    }

    public function hoanTac(): void
    {
        if ($this->daBo === null) {
            return;
        }
        // Qua them() de van chan mon ngung ban va gio day; dat() khong lam gi neu them() tu choi.
        GioHang::them($this->daBo['id']);
        GioHang::dat($this->daBo['id'], $this->daBo['so_luong']);
        $con = isset(GioHang::lay()[$this->daBo['id']]);
        $this->daBo = null;
        $this->lamMoi();
        if (! $con) {
            $this->addError('hoan_tac', 'Món này không thêm lại được: đã ngừng bán hoặc giỏ đã đầy.');
        }
    }

    public function doiSoLuong(int $id, int $soLuong): void
    {
        if ($soLuong < 1 && ($d = collect($this->gio['dong'])->firstWhere('id', $id))) {
            $this->daBo = ['id' => $id, 'ten' => $d['ten'], 'so_luong' => $d['so_luong'], 'lan' => uniqid()];
        }
        GioHang::dat($id, $soLuong);
        $this->lamMoi();
    }

    private function lamMoi(): void
    {
        unset($this->gio);
        $this->tongDaXem = $this->gio['tong'];
        $this->resetErrorBag();
    }

    /** Ly do khoa nut dat hang khi gio co mon chua ban o nuoc dang chon. */
    public function lyDoKhoa(): string
    {
        return 'Giỏ có '.$this->gio['chuaBan'].' món chưa bán ở '.NuocWeb::ten().'. Bỏ món đó khỏi giỏ để đặt hàng.';
    }

    public function datHang(DatHang $datHang): void
    {
        $user = Auth::user();
        if (! $user || ! $user->hasVerifiedEmail()) {
            // Dang nhap hoac xac nhan email xong thi quay lai gio.
            session(['url.intended' => route('gio-hang')]);
            $this->redirectRoute($user ? 'verification.notice' : 'login');

            return;
        }

        $noi = NoiGiao::choGio();
        $this->withValidator(fn ($v) => $v->after(function ($v) use ($noi) {
            if ($this->gio['chuaBan'] > 0) {
                $v->errors()->add('dat_hang', $this->lyDoKhoa());
            }
            if ($noi === null) {
                $v->errors()->add('noi_giao', 'Chọn '.TinhPhuong::cauHinh()['goi_tat'].' nhận hàng, hoặc bấm "Dùng vị trí của tôi".');
            }
        }));
        $nguoiNhan = $this->validate(
            [
                'ten' => ['required', 'string', 'max:255'],
                'so_dien_thoai' => ['required', 'string', SoDienThoai::luat(NuocWeb::ma())],
                'dia_chi' => ['required', 'string', 'max:255'],
                'ghi_chu' => ['nullable', 'string', 'max:255'],
            ],
            [],
            ['ten' => 'tên người nhận', 'so_dien_thoai' => 'số điện thoại', 'dia_chi' => 'địa chỉ giao', 'ghi_chu' => 'ghi chú'],
        );
        $nguoiNhan['so_dien_thoai'] = SoDienThoai::chuanHoa($nguoiNhan['so_dien_thoai'], NuocWeb::ma());

        $daXem = $this->tongDaXem;
        unset($this->gio);
        // Ve lai trang se hien tong moi nhat, nen lan bam sau dung tong do.
        $this->tongDaXem = $this->gio['tong'];
        $don = $datHang->handle($user, GioHang::lay(), $noi['vi_do'], $noi['kinh_do'], $nguoiNhan, $daXem, $this->cachTra === 'qr');

        GioHang::xoaHet();
        session()->forget(self::BAN_NHAP);
        session()->flash('da_dat', true);
        $this->redirectRoute('don-hang.xem', $don);
    }
}; ?>

@php
    $gio = $this->gio;
    $giao = BusinessSettings::dangNhanDon() ? $this->giaoHang : null;
@endphp

<div>
    <x-dau-trang />

    <main class="khung trang">
        <div class="dau-nhom"><h1>Giỏ hàng</h1></div>

        @if ($gio['boDi'])
            <p class="hop-bao" role="status">{{ $gio['boDi'] }} món không còn bán đã được bỏ khỏi giỏ.</p>
        @endif

        @error('hoan_tac') <p class="loi" role="alert">{{ $message }}</p> @enderror
        <div role="status">
            @if ($daBo)
                {{-- Tu tat sau 5 giay; dung chuot hay ban phim vao thi cho. --}}
                <div
                    class="thong-bao" wire:key="da-bo-{{ $daBo['lan'] }}"
                    x-data="{ hien: true, hen: null, dem() { this.hen = setTimeout(() => this.hien = false, 5000) } }"
                    x-init="dem()" x-show="hien"
                    x-on:mouseenter="clearTimeout(hen)" x-on:mouseleave="clearTimeout(hen); dem()"
                    x-on:focusin="clearTimeout(hen)" x-on:focusout="clearTimeout(hen); dem()"
                >
                    <span>Đã bỏ {{ $daBo['ten'] }}.</span>
                    <button type="button" class="hoan-tac" wire:click="hoanTac">Hoàn tác</button>
                </div>
            @endif
        </div>

        @if (! BusinessSettings::dangNhanDon())
            <div class="trong">
                <p role="status">{{ BusinessSettings::TAM_NGUNG }}</p>
                <a class="nut nut-chinh" href="{{ route('cua-hang') }}">Xem sản phẩm</a>
            </div>
        @elseif (! $gio['dong'])
            <div class="trong">
                <p>Giỏ hàng đang trống.</p>
                <a class="nut nut-chinh" href="{{ route('cua-hang') }}">Xem sản phẩm</a>
            </div>
        @else
            <div class="hai-cot">
                <section class="the" aria-label="Món trong giỏ">
                    <ul class="ds-dong">
                        @foreach ($gio['dong'] as $d)
                            <li wire:key="dong-{{ $d['id'] }}">
                                <div>
                                    <b>{{ $d['ten'] }}</b>
                                    @if ($d['gia'] === null)
                                        <span class="loi chua-ban">{{ GioHang::chuaBan() }}</span>
                                    @else
                                        <span class="phu so">{{ NuocWeb::tien($d['gia']) }}</span>
                                    @endif
                                    @if ($d['giaQua'] !== null)
                                        <span class="phu con-xanh">Quà năm mới: {{ $d['so_luong'] > 1 ? 'một chiếc' : 'còn' }} {{ NuocWeb::tien($d['giaQua']) }}{{ $d['so_luong'] > 1 ? ', '.($d['so_luong'] - 1).' chiếc còn lại tính giá thường' : '' }}</span>
                                    @elseif ($d['quaHetHan'])
                                        <span class="phu">Quà năm mới đã hết hạn, món này tính giá thường.</span>
                                    @endif
                                    @if (in_array($d['id'], $giao['thieu'] ?? [], true))
                                        <span class="loi thieu">Không đủ hàng để giao cùng giỏ này. Giảm số lượng, bỏ món hoặc đổi nơi giao.</span>
                                    @endif
                                </div>
                                <div class="so-luong">
                                    <button type="button" class="nut-tron" wire:click="doiSoLuong({{ $d['id'] }}, {{ $d['so_luong'] - 1 }})" aria-label="Bớt một {{ $d['ten'] }}" @disabled($d['so_luong'] <= 1)>−</button>
                                    <span class="so" aria-live="polite"><span class="an-chu">Số lượng </span>{{ $d['so_luong'] }}</span>
                                    <button type="button" class="nut-tron" wire:click="doiSoLuong({{ $d['id'] }}, {{ $d['so_luong'] + 1 }})" aria-label="Thêm một {{ $d['ten'] }}" @disabled($d['so_luong'] >= \App\Modules\DonTrucTuyen\Support\GioHang::TOI_DA_MOI_MON)>+</button>
                                </div>
                                <b class="so thanh-tien">{{ $d['gia'] === null ? '—' : NuocWeb::tien($d['tien']) }}</b>
                                <button type="button" class="xoa-het" wire:click="doiSoLuong({{ $d['id'] }}, 0)" aria-label="Xóa {{ $d['ten'] }}">Xóa</button>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <form class="the bieu-mau" wire:submit="datHang" novalidate>
                    <h2>Giao đến đâu?</h2>
                    <livewire:noi-giao />
                    @error('noi_giao') <p class="loi" role="alert">{{ $message }}</p> @enderror

                    @foreach ([['ten', 'Tên người nhận', 'name', 'text'], ['so_dien_thoai', 'Số điện thoại', 'tel', 'tel'], ['dia_chi', 'Địa chỉ giao (số nhà, đường, phường, tỉnh)', 'street-address', 'text'], ['ghi_chu', 'Ghi chú (không bắt buộc)', 'off', 'text']] as [$o, $nhan, $tuDien, $loai])
                        <label class="o">
                            <span>{{ $nhan }}</span>
                            <input type="{{ $loai }}" wire:model.live.blur="{{ $o }}" autocomplete="{{ $tuDien }}" maxlength="255" @error($o) aria-invalid="true" aria-describedby="loi-{{ $o }}" @enderror>
                            @error($o) <small class="loi" id="loi-{{ $o }}">{{ $message }}</small> @enderror
                        </label>
                    @endforeach

                    <p class="tong"><span>Tổng cộng</span><b class="so">{{ NuocWeb::tien($gio['tong']) }}</b></p>
                    <div role="status">
                        @if ($giao && $giao['ten'] !== null)
                            <p>Giao bởi <b translate="no">{{ $giao['ten'] }}</b> ({{ number_format($giao['km'], 1, ',', '.') }} km) · cửa hàng gọi xác nhận trước khi giao</p>
                        @elseif ($giao && $giao['thieu'])
                            <p class="loi">Chưa cửa hàng nào giao được đến nơi này có đủ cả giỏ. Xem món được đánh dấu.</p>
                        @elseif ($giao && ! NoiGiao::ngoaiVung())
                            <p class="loi">Chưa có cửa hàng nào giao được đến nơi này.</p>
                        @endif
                    </div>
                    @if (MaQrChuyenKhoan::taiKhoan() && in_array('sepay', config('quoc-gia.'.NuocWeb::ma().'.mo_dun'), true))
                        <fieldset class="chon-tra">
                            <legend>Cách trả tiền</legend>
                            <label><input type="radio" wire:model.live="cachTra" value="khi_nhan"> Trả khi nhận hàng</label>
                            <label><input type="radio" wire:model.live="cachTra" value="qr"> Chuyển khoản QR trước ({{ DonHang::PHUT_CHO_TRA }} phút để trả)</label>
                        </fieldset>
                        <p class="phu">Giá đã gồm thuế GTGT.</p>
                    @else
                        <p class="phu">Thanh toán khi nhận hàng. Giá đã gồm thuế GTGT.</p>
                    @endif

                    @error('dat_hang') <p class="loi" role="alert">{{ $message }}</p> @enderror
                    @if ($gio['chuaBan'] > 0 && ! $errors->has('dat_hang'))
                        <p class="loi" id="ly-do-khoa">{{ $this->lyDoKhoa() }}</p>
                    @endif

                    @guest
                        <p class="phu">Cần tài khoản để bạn theo dõi đơn. Thông tin đã nhập được giữ lại.</p>
                    @endguest
                    <button type="submit" class="nut nut-chinh" wire:loading.attr="disabled" wire:target="datHang" @disabled($gio['chuaBan'] > 0) @if ($gio['chuaBan'] > 0) aria-describedby="ly-do-khoa" @endif>
                        @guest
                            Tiếp tục: đăng nhập để xác nhận đơn
                        @else
                            {{ auth()->user()->hasVerifiedEmail() ? 'Đặt hàng' : 'Xác nhận email để đặt hàng' }}
                        @endguest
                    </button>
                </form>
            </div>
        @endif
    </main>
</div>
