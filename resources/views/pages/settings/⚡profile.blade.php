<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /** Chi hoi khi doi email. */
    public string $current_password = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id) + $this->doiEmailRules($user, $this->email));

        $user->capNhatThongTin(Arr::except($validated, 'current_password'));
        $this->reset('current_password');

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        // Nhan vien khong tu xoa tai khoan (xoa la mat phan cong va lich su); nghi viec thi quan ly tat tai khoan.
        if (Auth::user()->assignments()->exists()) {
            return false;
        }

        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model.live.blur="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                        @if (session('status') === 'verification-link-sent')
                            <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </flux:text>
                        @endif
                    </div>
                @endif
            </div>

            @if (auth()->user()->laEmailKhac($email))
                <flux:input wire:model="current_password" label="Mật khẩu hiện tại (cần khi đổi email)" type="password" autocomplete="current-password" viewable />
            @endif

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>

            </div>
        </form>

        {{-- Ho so nhan vien chi doc: nhan vien khong tu sua, khach khong co ma nen khong thay khoi nay. --}}
        @if (Auth::user()->ma_nhan_vien)
            <div class="my-6 w-full space-y-2" data-test="staff-profile">
                <flux:heading>Hồ sơ nhân viên</flux:heading>
                <flux:text>Mã nhân viên: <span class="font-medium">{{ Auth::user()->ma_nhan_vien }}</span></flux:text>
                <flux:text>Số CCCD: <span class="font-medium">{{ Auth::user()->so_cccd ?? 'Chưa có' }}</span></flux:text>
                <flux:text>Ngày cấp: <span class="font-medium">{{ Auth::user()->ngay_cap_cccd?->format('d/m/Y') ?? 'Chưa có' }}</span></flux:text>
                <flux:text>Nơi cấp: <span class="font-medium">{{ Auth::user()->noi_cap_cccd ?? 'Chưa có' }}</span></flux:text>
                <flux:text>Cần sửa thông tin này thì báo quản lý của bạn.</flux:text>
            </div>
        @endif

        @if (app(\App\Actions\MaPin::class)->duocDat(Auth::user()))
            <livewire:pages::settings.ma-pin />
        @endif

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
