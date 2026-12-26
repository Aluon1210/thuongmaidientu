{{-- Ten, email nguoi gui va o bay; dung chung cho danh gia va binh luan. Thanh phan can co: ho_ten, email, trang_web. --}}
@auth
    <p>Gửi với tên <b translate="no">{{ auth()->user()->name }}</b></p>
@else
    @foreach ([['ho_ten', 'Họ tên', 'name', 'text', 100], ['email', 'Email', 'email', 'email', 255]] as [$o, $nhan, $tuDien, $loai, $toiDa])
        <label class="o">
            <span>{{ $nhan }}</span>
            <input type="{{ $loai }}" wire:model="{{ $o }}" autocomplete="{{ $tuDien }}" maxlength="{{ $toiDa }}" @error($o) aria-invalid="true" aria-describedby="loi-{{ $o }}" @enderror>
            @error($o) <small class="loi" id="loi-{{ $o }}">{{ $message }}</small> @enderror
        </label>
    @endforeach
@endauth
<p class="phu">Tên của bạn sẽ hiện trên trang web, email thì không.</p>
{{-- O bay cho may gui rac. --}}
<div class="an-chu" aria-hidden="true">
    <input type="text" name="trang_web" wire:model="trang_web" tabindex="-1" autocomplete="off">
</div>
