<?php

use App\Actions\MaPin;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component {
    public string $mat_khau = '';

    public string $ma_pin = '';

    public string $ma_pin_nhap_lai = '';

    public function mount(MaPin $maPin): void
    {
        abort_unless($maPin->duocDat(Auth::user()), 403);
    }

    public function luu(MaPin $maPin): void
    {
        [$matKhau, $pin, $nhapLai] = [$this->mat_khau, $this->ma_pin, $this->ma_pin_nhap_lai];
        // Xoa truoc khi kiem: loi hay khong thi ca ba o deu trong.
        $this->reset();

        if ($pin !== $nhapLai) {
            throw ValidationException::withMessages(['ma_pin' => 'Hai lần nhập mã PIN không khớp.']);
        }

        $maPin->dat(Auth::user(), $matKhau, $pin);

        Flux::toast(variant: 'success', text: 'Đã lưu mã PIN.');
    }
}; ?>

<div class="my-6 w-full space-y-4" data-test="ma-pin">
    <div>
        <flux:heading level="3">Mã PIN duyệt tại quầy</flux:heading>
        <flux:text>Dùng để duyệt giảm giá, hủy đơn ngay trên máy bán hàng. Gồm 6 chữ số, không dùng số dễ đoán.</flux:text>
        <flux:text class="mt-2 font-medium">{{ Auth::user()->ma_pin === null ? 'Bạn chưa đặt mã PIN.' : 'Bạn đã đặt mã PIN. Nhập bên dưới để đổi.' }}</flux:text>
    </div>

    <form wire:submit="luu" class="space-y-4">
        <flux:input wire:model="mat_khau" label="Mật khẩu đăng nhập" type="password" required autocomplete="current-password" viewable />

        {{-- Khong dung type="password": trinh duyet de nghi luu PIN de len mat khau. --}}
        @foreach (['ma_pin' => 'Mã PIN mới', 'ma_pin_nhap_lai' => 'Nhập lại mã PIN'] as $o => $nhan)
            <flux:input wire:key="{{ $o }}" wire:model="{{ $o }}" :label="$nhan" type="text" inputmode="numeric" maxlength="6" required autocomplete="off"
                style="-webkit-text-security: disc" x-init="CSS.supports('-webkit-text-security', 'disc') || ($el.type = 'password')" />
        @endforeach

        <flux:button variant="primary" type="submit" data-test="luu-ma-pin">Lưu mã PIN</flux:button>
    </form>
</div>
