<?php

use App\Modules\KhachHang\Actions\XacMinhSoDienThoai;
use App\Modules\Nen\Concerns\ProfileValidationRules;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\KhachHang\Support\TinNhan;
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

    public string $so = '';

    public string $ma = '';

    public bool $daGui = false;

    public string $thongBao = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->so_dien_thoai = Auth::user()->so_dien_thoai ?? $this->khach->so_dien_thoai ?? '';
        $this->dia_chi = Auth::user()->dia_chi ?? $this->khach->dia_chi ?? '';
        $this->so = $this->khach ? '' : $this->so_dien_thoai;
    }

    /** Khach hang da lien ket, tuc la da xac minh so dien thoai. */
    #[Computed]
    public function khach(): ?object
    {
        return DB::table('khach_hang')->where('tai_khoan_id', Auth::id())->first();
    }

    public function luu(): void
    {
        $this->email = Str::lower($this->email);
        $this->so_dien_thoai = SoDienThoai::chuanHoa($this->so_dien_thoai);
        $duLieu = $this->validate($this->profileRules(Auth::id()) + $this->lienHeRules() + $this->doiEmailRules(Auth::user(), $this->email));

        Auth::user()->capNhatThongTin(Arr::except($duLieu, 'current_password'));
        $this->reset('current_password');
        if ($this->khach) {
            DB::table('khach_hang')->where('id', $this->khach->id)
                ->update(['ten' => $duLieu['name'], 'dia_chi' => $duLieu['dia_chi'], 'updated_at' => now()]);
        }
        $this->thongBao = 'Đã lưu thông tin.';
    }

    public function guiMa(XacMinhSoDienThoai $xacMinh): void
    {
        $this->resetErrorBag();
        $this->thongBao = '';
        $xacMinh->guiMa(Auth::user(), $this->so);
        $this->daGui = true;
        $this->thongBao = 'Đã gửi mã. Mã có hiệu lực trong 5 phút.';
    }

    public function xacNhan(XacMinhSoDienThoai $xacMinh): void
    {
        $this->resetErrorBag();
        $this->thongBao = '';
        $xacMinh->xacNhan(Auth::user(), $this->ma);
        $this->reset('so', 'ma', 'daGui');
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
                    <p>Đã xác minh: <b class="so">{{ $this->khach->so_dien_thoai }}</b></p>
                @else
                    <p class="phu">Xác minh số để xem cả đơn mua tại cửa hàng.</p>
                @endif

                @if (TinNhan::sanSang())
                    <form class="bieu-mau the-trong" wire:submit="guiMa" novalidate>
                        <label class="o">
                            <span>{{ $this->khach ? 'Đổi sang số khác' : 'Số điện thoại' }}</span>
                            <input type="tel" wire:model="so" autocomplete="tel" @error('so') aria-invalid="true" @enderror>
                            @error('so') <small class="loi" role="alert">{{ $message }}</small> @enderror
                        </label>
                        <button type="submit" class="nut nut-vien" wire:loading.attr="disabled">Gửi mã</button>
                    </form>
                    @if ($daGui)
                        <form class="bieu-mau the-trong" wire:submit="xacNhan" novalidate>
                            <label class="o">
                                <span>Mã 6 số trong tin nhắn</span>
                                <input type="text" wire:model="ma" inputmode="numeric" autocomplete="one-time-code" maxlength="6" @error('ma') aria-invalid="true" @enderror>
                                @error('ma') <small class="loi" role="alert">{{ $message }}</small> @enderror
                            </label>
                            <button type="submit" class="nut nut-chinh" wire:loading.attr="disabled">Xác minh</button>
                        </form>
                    @endif
                @else
                    <p class="phu">Cửa hàng chưa mở xác minh số điện thoại.</p>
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
