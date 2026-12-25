<?php

use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Settings\BusinessSettings;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Support\SoDienThoai;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::cua-hang')] #[Title('Giỏ hàng')] class extends Component {
    public string $khuVuc = 'cau-giay';

    public string $ten = '';

    public string $so_dien_thoai = '';

    public string $dia_chi = '';

    public string $ghi_chu = '';

    /** Tong tien dang hien cho khach, de khong dat voi gia da doi. */
    #[Locked]
    public int $tongDaXem = 0;

    public function mount(): void
    {
        $this->khuVuc = (string) session('khu_vuc', $this->khuVuc);
        $this->chuanHoaKhuVuc();

        if ($user = Auth::user()) {
            $khach = DB::table('khach_hang')->where('tai_khoan_id', $user->id)->first();
            $this->ten = $khach->ten ?? $user->name;
            $this->so_dien_thoai = $user->so_dien_thoai ?? $khach->so_dien_thoai ?? '';
            $this->dia_chi = $user->dia_chi ?? $khach->dia_chi ?? '';
        }
        $this->tongDaXem = $this->gio['tong'];
    }

    public function updatedKhuVuc(): void
    {
        $this->chuanHoaKhuVuc();
        session(['khu_vuc' => $this->khuVuc]);
    }

    #[Computed]
    public function gio(): array
    {
        return GioHang::chiTiet();
    }

    public function doiSoLuong(int $id, int $soLuong): void
    {
        GioHang::dat($id, $soLuong);
        unset($this->gio);
        $this->tongDaXem = $this->gio['tong'];
        $this->resetErrorBag();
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

        $this->so_dien_thoai = SoDienThoai::chuanHoa($this->so_dien_thoai);
        $nguoiNhan = $this->validate(
            [
                'ten' => ['required', 'string', 'max:255'],
                'so_dien_thoai' => ['required', 'regex:'.SoDienThoai::DANG],
                'dia_chi' => ['required', 'string', 'max:255'],
                'ghi_chu' => ['nullable', 'string', 'max:255'],
            ],
            ['so_dien_thoai.regex' => 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.'],
            ['ten' => 'tên người nhận', 'so_dien_thoai' => 'số điện thoại', 'dia_chi' => 'địa chỉ giao', 'ghi_chu' => 'ghi chú'],
        );

        $daXem = $this->tongDaXem;
        unset($this->gio);
        // Ve lai trang se hien tong moi nhat, nen lan bam sau dung tong do.
        $this->tongDaXem = $this->gio['tong'];
        $don = $datHang->handle($user, GioHang::lay(), $this->khuVuc, $nguoiNhan, $daXem);

        GioHang::xoaHet();
        session()->flash('da_dat', true);
        $this->redirectRoute('don-hang.xem', $don);
    }

    private function chuanHoaKhuVuc(): void
    {
        $this->khuVuc = isset(DanhMucWeb::KHU_VUC[$this->khuVuc]) ? $this->khuVuc : 'cau-giay';
    }
}; ?>

@php $gio = $this->gio; @endphp

<div>
    <x-dau-trang />

    <main class="khung trang">
        <div class="dau-nhom"><h1>Giỏ hàng</h1></div>

        @if ($gio['boDi'])
            <p class="hop-bao" role="status">{{ $gio['boDi'] }} món không còn bán đã được bỏ khỏi giỏ.</p>
        @endif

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
                                    <span class="phu so">{{ number_format($d['gia'], 0, ',', '.') }}đ</span>
                                </div>
                                <div class="so-luong">
                                    <button type="button" class="nut-tron" wire:click="doiSoLuong({{ $d['id'] }}, {{ $d['so_luong'] - 1 }})" aria-label="Bớt một {{ $d['ten'] }}" @disabled($d['so_luong'] <= 1)>−</button>
                                    <span class="so" aria-live="polite"><span class="an-chu">Số lượng </span>{{ $d['so_luong'] }}</span>
                                    <button type="button" class="nut-tron" wire:click="doiSoLuong({{ $d['id'] }}, {{ $d['so_luong'] + 1 }})" aria-label="Thêm một {{ $d['ten'] }}" @disabled($d['so_luong'] >= \App\Modules\DonTrucTuyen\Support\GioHang::TOI_DA_MOI_MON)>+</button>
                                </div>
                                <b class="so thanh-tien">{{ number_format($d['gia'] * $d['so_luong'], 0, ',', '.') }}đ</b>
                                <button type="button" class="xoa-het" wire:click="doiSoLuong({{ $d['id'] }}, 0)" aria-label="Xóa {{ $d['ten'] }}">Xóa</button>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <form class="the bieu-mau" wire:submit="datHang" novalidate>
                    <label class="o">
                        <span>Khu vực giao</span>
                        <select wire:model.live="khuVuc">
                            @foreach (DanhMucWeb::KHU_VUC as $maKhu => [$tenKhu])
                                <option value="{{ $maKhu }}">{{ $tenKhu }}</option>
                            @endforeach
                        </select>
                    </label>

                    @if (auth()->user()?->hasVerifiedEmail())
                        @foreach ([['ten', 'Tên người nhận', 'name', 'text'], ['so_dien_thoai', 'Số điện thoại', 'tel', 'tel'], ['dia_chi', 'Địa chỉ giao', 'street-address', 'text'], ['ghi_chu', 'Ghi chú (không bắt buộc)', 'off', 'text']] as [$o, $nhan, $tuDien, $loai])
                            <label class="o">
                                <span>{{ $nhan }}</span>
                                <input type="{{ $loai }}" wire:model="{{ $o }}" autocomplete="{{ $tuDien }}" maxlength="255" @error($o) aria-invalid="true" aria-describedby="loi-{{ $o }}" @enderror>
                                @error($o) <small class="loi" id="loi-{{ $o }}">{{ $message }}</small> @enderror
                            </label>
                        @endforeach
                    @endif

                    <p class="tong"><span>Tạm tính</span><b class="so">{{ number_format($gio['tong'], 0, ',', '.') }}đ</b></p>
                    <p class="phu">Thanh toán khi nhận hàng. Giá đã gồm thuế GTGT.</p>

                    @error('dat_hang') <p class="loi" role="alert">{{ $message }}</p> @enderror

                    <button type="submit" class="nut nut-chinh" wire:loading.attr="disabled">
                        @guest
                            Đăng nhập để đặt hàng
                        @else
                            {{ auth()->user()->hasVerifiedEmail() ? 'Đặt hàng' : 'Xác nhận email để đặt hàng' }}
                        @endguest
                    </button>
                </form>
            </div>
        @endif
    </main>
</div>
