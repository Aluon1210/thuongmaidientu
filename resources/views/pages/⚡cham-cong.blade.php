<?php

use App\Modules\Nen\Support\BangCong;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::cua-hang')] #[Title('Bảng công của tôi')] class extends Component {
    #[Url]
    public string $thang = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->is_active && Auth::user()->assignments()->exists(), 404);
    }

    /** Luon la cong cua nguoi dang dang nhap, khong nhan ma nguoi tu ngoai. */
    public function with(): array
    {
        $this->thang = BangCong::chuanThang($this->thang);

        return BangCong::thang((int) Auth::id(), $this->thang);
    }
}; ?>

<div>
    <x-dau-trang />

    <main class="khung trang tk">
        <x-cot-tai-khoan muc="tai-khoan" />

        <div class="tk-than">
            <div class="tk-dau">
                <h1>Bảng công của tôi</h1>
                <a class="chu-lien-ket" href="{{ route('tai-khoan') }}">Về tài khoản</a>
            </div>

            <section class="the bieu-mau" aria-label="Công trong tháng">
                <label class="o">
                    <span>Tháng</span>
                    <input type="month" wire:model.live.blur="thang">
                </label>

                @if ($luot->isEmpty())
                    <p>Tháng này chưa có lượt chấm công.</p>
                @else
                    <table class="tk-cong">
                        <thead><tr><th scope="col">Ngày</th><th scope="col">Nơi làm</th><th scope="col">Vào</th><th scope="col">Về</th><th scope="col">Số giờ</th></tr></thead>
                        <tbody>
                            @foreach ($luot as $l)
                                @php
                                    $ngayVao = BangCong::luc($l->vao_luc, 'd/m');
                                    $ngayVe = $l->ra_luc ? BangCong::luc($l->ra_luc, 'd/m') : null;
                                @endphp
                                <tr wire:key="luot-{{ $l->id }}">
                                    <td data-nhan="Ngày" class="so">{{ $ngayVao }}</td>
                                    <td data-nhan="Nơi làm" translate="no">{{ $l->donVi->name }}</td>
                                    <td data-nhan="Vào" class="so">{{ BangCong::luc($l->vao_luc, 'H:i') }}</td>
                                    <td data-nhan="Về" class="so">{{ $l->ra_luc ? BangCong::luc($l->ra_luc, $ngayVe === $ngayVao ? 'H:i' : 'H:i d/m') : 'Chưa tan' }}</td>
                                    <td data-nhan="Số giờ" class="so">{{ $l->ra_luc ? BangCong::gio($l->soPhut()) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p role="status">Tổng tháng: <b>{{ $so_ngay }} ngày</b>, <b>{{ BangCong::gio($so_phut) }}</b>.</p>
                @endif
                <p class="phu">Lượt chưa tan không tính vào tổng. Quên bấm hoặc sai giờ thì báo quản lý sửa.</p>
            </section>
        </div>
    </main>
</div>
