<?php

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Support\CongViecCuaToi;
use App\Modules\KhachHang\Actions\XacMinhSoDienThoai;
use App\Modules\Nen\Actions\ChamCong;
use App\Modules\Nen\Concerns\ProfileValidationRules;
use App\Modules\Nen\Support\BangCong;
use App\Modules\Nen\Support\SoDienThoai;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::cua-hang')] #[Title('Tài khoản')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    /** Chi hoi khi doi email. */
    public string $current_password = '';

    public string $so_dien_thoai = '';

    public string $dia_chi = '';

    /** Chi co khi da lien ket khach hang (da xac minh so). */
    public string $ngay_sinh = '';

    public string $so = '';

    /** Ma tren hoa don mua tai quay, chi can khi so da co ho so. */
    public string $hoaDon = '';

    public string $ma = '';

    public bool $daGui = false;

    public string $thongBao = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->so_dien_thoai = SoDienThoai::hien(Auth::user()->so_dien_thoai ?? $this->khach->so_dien_thoai ?? '');
        $this->dia_chi = Auth::user()->dia_chi ?? $this->khach->dia_chi ?? '';
        $this->so = $this->khach ? '' : $this->so_dien_thoai;
        $this->ngay_sinh = (string) ($this->khach->ngay_sinh ?? '');
    }

    /** Khach hang da lien ket, tuc la da xac minh so dien thoai. */
    #[Computed]
    public function khach(): ?object
    {
        return DB::table('khach_hang')->where('tai_khoan_id', Auth::id())->first();
    }

    /** Chi nhan vien dang lam (co phan cong) moi co khoi "Cong viec cua toi". */
    #[Computed]
    public function congViec(): ?array
    {
        $nguoi = Auth::user();

        return $nguoi->is_active && $nguoi->assignments()->exists() ? CongViecCuaToi::cua($nguoi) : null;
    }

    public function vaoLam(ChamCong $chamCong): void
    {
        $this->resetErrorBag();
        $this->thongBao = '';
        $luot = $chamCong->vao(Auth::user(), request()->ip());
        $this->thongBao = "Đã vào làm ở {$luot->donVi->name} lúc ".BangCong::luc($luot->vao_luc, 'H:i').'.';
    }

    public function tanLam(ChamCong $chamCong): void
    {
        $this->resetErrorBag();
        $this->thongBao = '';
        $luot = $chamCong->ra(Auth::user(), request()->ip());
        $this->thongBao = 'Đã tan làm lúc '.BangCong::luc($luot->ra_luc, 'H:i').'. Lượt này '.BangCong::gio($luot->soPhut()).'.';
    }

    public function luu(): void
    {
        $this->email = Str::lower($this->email);
        $duLieu = $this->validate($this->profileRules(Auth::id()) + $this->lienHeRules() + $this->doiEmailRules(Auth::user(), $this->email));
        $duLieu['so_dien_thoai'] = SoDienThoai::chuanHoa($duLieu['so_dien_thoai']);
        $this->so_dien_thoai = SoDienThoai::hien($duLieu['so_dien_thoai']);

        Auth::user()->capNhatThongTin(Arr::except($duLieu, 'current_password'));
        $this->reset('current_password');
        if ($this->khach) {
            $ngaySinh = $this->validate(['ngay_sinh' => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01']])['ngay_sinh'];
            DB::table('khach_hang')->where('id', $this->khach->id)
                ->update(['ten' => $duLieu['name'], 'dia_chi' => $duLieu['dia_chi'], 'ngay_sinh' => $ngaySinh ?: null, 'updated_at' => now()]);
            unset($this->khach);
        }
        $this->thongBao = 'Đã lưu thông tin.';
    }

    public function guiMa(XacMinhSoDienThoai $xacMinh): void
    {
        $this->resetErrorBag();
        $this->thongBao = '';
        $xacMinh->guiMa(Auth::user(), $this->so, $this->hoaDon);
        $this->daGui = true;
        $this->thongBao = 'Đã gửi mã tới '.Auth::user()->email.'. Mã có hiệu lực trong 5 phút.';
    }

    public function xacNhan(XacMinhSoDienThoai $xacMinh): void
    {
        $this->resetErrorBag();
        $this->thongBao = '';
        $xacMinh->xacNhan(Auth::user(), $this->ma);
        $this->reset('so', 'hoaDon', 'ma', 'daGui');
        unset($this->khach);
        $this->dia_chi = $this->dia_chi ?: ($this->khach->dia_chi ?? '');
        $this->thongBao = 'Đã xác minh số điện thoại.';
    }
}; ?>

<div>
    <x-dau-trang />

    <main class="khung trang tk">
        <x-cot-tai-khoan muc="tai-khoan" />

        <div class="tk-than">
        <div class="tk-dau"><h1>Thông tin của tôi</h1></div>

        <p class="thong-bao" role="status">{{ $thongBao }}</p>

            <x-the-thanh-vien />

            @if ($cv = $this->congViec)
                @php
                    $nguoi = auth()->user();
                    $duocBan = $nguoi->can(CaLamViec::QUYEN);
                    $dangLam = app(ChamCong::class)->dangMo($nguoi);
                    $noiLam = $nguoi->activeUnit();
                    $tien = fn (int $so, ?string $tienTe = null): string => \App\Modules\Nen\Support\TienIch::tien($so, $tienTe ?? $cv['tien_te']);
                @endphp
                <section class="the" aria-labelledby="cong-viec">
                    <h2 id="cong-viec">Công việc của tôi</h2>
                    <p>Mã nhân viên: <b class="so">{{ $nguoi->ma_nhan_vien }}</b></p>
                    <ul class="phu">
                        @foreach ($nguoi->assignments()->with('orgUnit', 'role')->get() as $pc)
                            <li><span translate="no">{{ $pc->orgUnit?->name }}</span> · {{ $pc->role?->label() }}@if ($pc->org_unit_id === $nguoi->activeUnit()?->id) (đang làm) @endif</li>
                        @endforeach
                    </ul>

                    <div class="tk-cham">
                        @if ($dangLam)
                            <p>Đang làm ở <b translate="no">{{ $dangLam->donVi->name }}</b> từ <b class="so">{{ BangCong::luc($dangLam->vao_luc, 'H:i d/m') }}</b></p>
                            @if (BangCong::luc($dangLam->vao_luc, 'Y-m-d') !== BangCong::luc(now(), 'Y-m-d'))
                                <p class="phu">Lượt này mở từ hôm trước. Nếu bạn quên tan làm, bấm "Tan làm" rồi báo quản lý sửa giờ.</p>
                            @endif
                            <button type="button" class="nut nut-toi" wire:click="tanLam" wire:loading.attr="disabled">Tan làm</button>
                        @elseif ($noiLam)
                            <button type="button" class="nut nut-chinh" wire:click="vaoLam" wire:loading.attr="disabled">Vào làm ở <span translate="no">{{ $noiLam->name }}</span></button>
                        @endif
                        @error('cham_cong') <small class="loi" role="alert">{{ $message }}</small> @enderror
                        <a class="chu-lien-ket" href="{{ route('cham-cong') }}">Xem bảng công tháng</a>
                    </div>

                    @if ($cv['ca'])
                        <p>Ca đang mở ở <b>{{ $cv['ca']['cua_hang'] }}</b> từ {{ $cv['ca']['mo_luc'] }}. Tiền đầu ca {{ $tien($cv['ca']['tien_dau_ca'], $cv['ca']['tien_te']) }}, tiền mặt đã thu trong ca <b class="so">{{ $tien($cv['ca']['da_thu'], $cv['ca']['tien_te']) }}</b>.</p>
                    @elseif ($duocBan)
                        <p class="phu">Bạn chưa mở ca. Mở ca trước khi bán hàng.</p>
                    @endif

                    <dl class="tk-cv">
                        <div><dt>Đơn bán hôm nay</dt><dd class="so">{{ $cv['hom_nay']['so_don'] }}</dd></div>
                        <div><dt>Tiền hôm nay</dt><dd class="so">{{ $tien($cv['hom_nay']['tien']) }}</dd></div>
                        <div><dt>Tiền tháng này ({{ $cv['thang_nay']['so_don'] }} đơn)</dt><dd class="so">{{ $tien($cv['thang_nay']['tien']) }}</dd></div>
                    </dl>

                    <div class="tk-lien-ket">
                        @if ($duocBan)
                            <a class="nut nut-chinh" href="{{ \App\Modules\BanTaiQuay\Filament\Pages\BanHang::getUrl(panel: 'admin') }}">Bán hàng</a>
                            <a class="nut nut-vien" href="{{ \App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi::getUrl(panel: 'admin') }}">Ca làm</a>
                        @endif
                        <a class="nut nut-vien" href="{{ \App\Filament\Pages\ConHang::getUrl(panel: 'admin') }}">Tra cứu còn hàng</a>
                        <a class="nut nut-vien" href="{{ url('/admin') }}">Trang quản trị</a>
                    </div>
                </section>
            @endif

            <form class="the bieu-mau" wire:submit="luu" novalidate>
                <h2>Thông tin cá nhân</h2>
                <label class="o">
                    <span>Họ và tên</span>
                    <input type="text" wire:model="name" autocomplete="name" @error('name') aria-invalid="true" @enderror>
                    @error('name') <small class="loi" role="alert">{{ $message }}</small> @enderror
                </label>
                <label class="o">
                    <span>Email</span>
                    <input type="email" wire:model.live.blur="email" autocomplete="email" @error('email') aria-invalid="true" @enderror>
                    @error('email') <small class="loi" role="alert">{{ $message }}</small> @enderror
                </label>
                @if (auth()->user()->laEmailKhac($email))
                    <label class="o">
                        <span>Mật khẩu hiện tại (cần khi đổi email)</span>
                        <input type="password" wire:model="current_password" autocomplete="current-password" @error('current_password') aria-invalid="true" @enderror>
                        @error('current_password') <small class="loi" role="alert">{{ $message }}</small> @enderror
                    </label>
                @endif
                <label class="o">
                    <span>Số điện thoại nhận hàng</span>
                    <input type="tel" wire:model="so_dien_thoai" autocomplete="tel" @error('so_dien_thoai') aria-invalid="true" @enderror>
                    @error('so_dien_thoai') <small class="loi" role="alert">{{ $message }}</small> @enderror
                </label>
                <label class="o">
                    <span>Địa chỉ nhận hàng</span>
                    <input type="text" wire:model="dia_chi" autocomplete="street-address" maxlength="255" @error('dia_chi') aria-invalid="true" @enderror>
                    @error('dia_chi') <small class="loi" role="alert">{{ $message }}</small> @enderror
                </label>
                @if ($this->khach)
                    <label class="o">
                        <span>Ngày sinh (để nhận thư chúc mừng)</span>
                        <input type="date" wire:model="ngay_sinh" autocomplete="bday" max="{{ now()->subDay()->format('Y-m-d') }}" @error('ngay_sinh') aria-invalid="true" @enderror>
                        @error('ngay_sinh') <small class="loi" role="alert">{{ $message }}</small> @enderror
                    </label>
                @endif
                <button type="submit" class="nut nut-chinh" wire:loading.attr="disabled">Lưu</button>
            </form>

            @unless (auth()->user()->hasVerifiedEmail())
                <form class="the" method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <p>Email chưa được xác nhận nên bạn chưa đặt hàng được.</p>
                    @if (session('status') === 'verification-link-sent')
                        <p class="phu" role="status">Đã gửi lại email xác nhận.</p>
                    @endif
                    <button type="submit" class="nut nut-vien">Gửi lại email xác nhận</button>
                </form>
            @endunless

            <section class="the bieu-mau" aria-labelledby="so-dien-thoai">
                <h2 id="so-dien-thoai">Xác minh số điện thoại</h2>
                @if ($this->khach)
                    <p>Đã xác minh: <b class="so">{{ \App\Modules\Nen\Support\SoDienThoai::hien($this->khach->so_dien_thoai) }}</b></p>
                @else
                    <p class="phu">Xác minh số để xem cả đơn mua tại cửa hàng.</p>
                @endif

                <form class="bieu-mau the-trong" wire:submit="guiMa" novalidate>
                    <label class="o">
                        <span>{{ $this->khach ? 'Đổi sang số khác' : 'Số điện thoại' }}</span>
                        <input type="tel" wire:model="so" autocomplete="tel" @error('so') aria-invalid="true" @enderror>
                        @error('so') <small class="loi" role="alert">{{ $message }}</small> @enderror
                    </label>
                    <div class="o" x-data="quetHoaDon">
                        <label for="hoa-don">Mã hóa đơn (cần khi số này đã từng mua tại cửa hàng)</label>
                        <input id="hoa-don" type="text" wire:model="hoaDon" x-ref="o" placeholder="DH000123" autocomplete="off" autocapitalize="characters" maxlength="20" @error('hoaDon') aria-invalid="true" @enderror>
                        @error('hoaDon') <small class="loi" role="alert">{{ $message }}</small> @enderror
                        <div class="the-trong" wire:ignore>
                            <button type="button" class="nut nut-vien" x-show="coMay" style="display: none" x-on:click="dangQuet ? dung() : quet()" x-text="dangQuet ? 'Dừng quét' : 'Quét mã trên hóa đơn'"></button>
                            <video x-ref="hinh" x-show="dangQuet" playsinline muted style="display: none; width: 100%; border-radius: 12px"></video>
                            <small class="loi" role="alert" x-show="loi" style="display: none" x-text="loi"></small>
                        </div>
                    </div>
                    <button type="submit" class="nut nut-vien" wire:loading.attr="disabled">Gửi mã qua email</button>
                </form>
                @if ($daGui)
                    <form class="bieu-mau the-trong" wire:submit="xacNhan" novalidate>
                        <label class="o">
                            <span>Mã 6 số trong email</span>
                            <input type="text" wire:model="ma" inputmode="numeric" autocomplete="one-time-code" maxlength="6" @error('ma') aria-invalid="true" @enderror>
                            @error('ma') <small class="loi" role="alert">{{ $message }}</small> @enderror
                        </label>
                        <button type="submit" class="nut nut-chinh" wire:loading.attr="disabled">Xác minh</button>
                    </form>
                @endif
            </section>

            <section class="the" aria-labelledby="bao-mat">
                <h2 id="bao-mat">Bảo mật</h2>
                <p><a class="chu-lien-ket" href="{{ route('security.edit') }}">Đổi mật khẩu, khóa truy cập, xác thực hai lớp</a></p>
                <p><a class="chu-lien-ket" href="{{ route('profile.edit') }}">Cài đặt khác của tài khoản</a></p>
            </section>
        </div>
    </main>
</div>

@script
<script>
    // Trinh duyet khong co BarcodeDetector (iPhone, Firefox) thi an nut quet, khach go ma.
    Alpine.data('quetHoaDon', () => ({
        coMay: 'BarcodeDetector' in window && !! navigator.mediaDevices,
        dangQuet: false,
        loi: '',
        luong: null,
        async quet() {
            this.loi = ''
            this.dangQuet = true
            try {
                const doc = new BarcodeDetector({ formats: ['code_128', 'qr_code'] })
                this.luong = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                if (! this.dangQuet) return this.dung()
                this.$refs.hinh.srcObject = this.luong
                await this.$refs.hinh.play()
                while (this.dangQuet) {
                    const ma = (await doc.detect(this.$refs.hinh)).map((m) => m.rawValue.trim()).find((m) => /^DH\d{6,}$/i.test(m))
                    if (ma) {
                        this.$wire.hoaDon = ma
                        this.dung()
                        this.$refs.o.focus()
                    }
                    await new Promise((xong) => setTimeout(xong, 200))
                }
            } catch {
                if (this.dangQuet) this.loi = 'Không mở được máy ảnh. Bạn gõ mã in trên hóa đơn vào ô phía trên.'
                this.dung()
            }
        },
        dung() {
            this.dangQuet = false
            this.luong?.getTracks().forEach((t) => t.stop())
            this.luong = null
        },
        destroy() { this.dung() },
    }))
</script>
@endscript
