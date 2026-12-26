<?php

use App\Modules\NoiDung\Actions\GuiBinhLuan;
use App\Modules\NoiDung\Models\BinhLuan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Binh luan duoi mot tin tuc (the ND-07). */
new class extends Component {
    #[Locked]
    public int $baiViet;

    public string $noi_dung = '';

    /** Ho ten, email chi hoi khach vang lai. */
    public string $ho_ten = '';

    public string $email = '';

    /** O bay an: nguoi that de trong. */
    public string $trang_web = '';

    #[Locked]
    public bool $daGui = false;

    public function gui(GuiBinhLuan $gui): void
    {
        // GuiBinhLuan tu kiem du lieu nen Livewire khong tu xoa loi cua lan gui truoc.
        $this->resetErrorBag();
        $gui->handle(Auth::user(), $this->baiViet, $this->only(['noi_dung', 'ho_ten', 'email']), (string) request()->ip(), $this->trang_web);

        // Xoa ca email vua go: gia tri con giu se nam trong ma nguon trang.
        $this->reset('noi_dung', 'ho_ten', 'email', 'trang_web');
        $this->daGui = true;
    }

    /**
     * shortcut: chi 20 binh luan moi nhat nhu danh gia; bai nao vuot thi them phan trang.
     *
     * @return Collection<int, BinhLuan>
     */
    #[Computed]
    public function danhSach(): Collection
    {
        return BinhLuan::query()->where('bai_viet_id', $this->baiViet)->where('trang_thai', 'da_duyet')
            ->latest()->latest('id')->limit(20)->get(['id', 'ho_ten', 'noi_dung', 'tra_loi', 'created_at']);
    }
}; ?>

<section class="the bai__binh-luan" id="binh-luan" aria-labelledby="binh-luan-ten">
    <h2 id="binh-luan-ten">Bình luận</h2>
    @if ($this->danhSach->isEmpty())
        <p class="phu">Chưa có bình luận nào.</p>
    @endif

    @if ($daGui)
        <p class="hop-bao" role="status" tabindex="-1" x-init="$el.focus()">Đã nhận bình luận, chờ duyệt.</p>
    @else
        <details class="bieu-mau ct-gui" wire:ignore.self>
            <summary class="nut nut-vien">Viết bình luận</summary>
            <form wire:submit="gui" novalidate>
                <label class="o">
                    <span>Nội dung</span>
                    <textarea wire:model="noi_dung" rows="4" maxlength="1000" @error('noi_dung') aria-invalid="true" aria-describedby="loi-noi_dung" @enderror></textarea>
                    @error('noi_dung') <small class="loi" id="loi-noi_dung">{{ $message }}</small> @enderror
                </label>
                @include('partials.nguoi-gui')

                @error('binh_luan') <p class="loi" role="alert">{{ $message }}</p> @enderror

                <button type="submit" class="nut nut-chinh" wire:loading.attr="disabled" wire:target="gui">Gửi bình luận</button>
            </form>
        </details>
    @endif

    @if ($this->danhSach->isNotEmpty())
        <ul class="ct-danh-gia">
            @foreach ($this->danhSach as $b)
                <li wire:key="binh-luan-{{ $b->id }}">
                    <p><b translate="no">{{ $b->ho_ten }}</b></p>
                    <p class="ct-mo-ta">{{ $b->noi_dung }}</p>
                    <span class="phu">{{ \App\Modules\Nen\Support\TienIch::ngay((string) $b->created_at) }}</span>
                    @if ($b->tra_loi)
                        <p class="ct-tra-loi"><b>Cửa hàng trả lời:</b> {{ $b->tra_loi }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
