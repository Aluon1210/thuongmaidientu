<?php

use App\Modules\KhachHang\Support\ThongTinThanhVien;
use App\Modules\Nen\Support\TienIch;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::cua-hang')] #[Title('Thành viên và điểm')] class extends Component
{
    use WithPagination;

    #[Url(except: 'tat_ca')]
    public string $loai = 'tat_ca';

    public function mount(): void
    {
        $this->chuanLoai();
    }

    public function updatedLoai(): void
    {
        $this->chuanLoai();
        $this->resetPage();
    }

    private function chuanLoai(): void
    {
        $this->loai = isset(ThongTinThanhVien::LOAI[$this->loai]) ? $this->loai : 'tat_ca';
    }

    #[Computed]
    public function lichSu(): ?array
    {
        return ThongTinThanhVien::lichSu(Auth::user(), $this->loai);
    }
}; ?>

<div>
    <x-dau-trang />

    <main class="khung trang tk">
        <x-cot-tai-khoan muc="thanh-vien" />

        <div class="tk-than">
            <div class="tk-dau"><h1>Thành viên và điểm</h1></div>

            <x-the-thanh-vien chi-tiet />

            <section class="the" aria-labelledby="lich-su-diem" wire:loading.attr="aria-busy">
                <h2 id="lich-su-diem">Lịch sử điểm</h2>
                <div class="tk-tab" role="group" aria-label="Lọc lịch sử điểm">
                    @foreach (ThongTinThanhVien::LOAI as $ma => $nhan)
                        <button type="button" wire:key="loai-{{ $ma }}" wire:click="$set('loai', '{{ $ma }}')" wire:loading.attr="disabled" aria-pressed="{{ $loai === $ma ? 'true' : 'false' }}">{{ $nhan }}</button>
                    @endforeach
                </div>
                <p class="phu" role="status" wire:loading>Đang tải…</p>

                @if (! $this->lichSu)
                    <p class="loi" role="alert">Chưa tải được lịch sử điểm.</p>
                    <div class="tk-lien-ket"><button type="button" class="nut nut-vien" wire:click="$refresh">Thử lại</button></div>
                @elseif ($this->lichSu['trang']->isEmpty())
                    <p class="phu">{{ $loai === 'tat_ca' && $this->lichSu['trang']->currentPage() === 1 ? 'Chưa có lịch sử điểm.' : 'Không có dòng nào trong mục này.' }}</p>
                @else
                    <table class="tk-cong">
                        <thead><tr><th scope="col">Ngày</th><th scope="col">Lý do</th><th scope="col">Đơn</th><th scope="col">Điểm</th></tr></thead>
                        <tbody>
                            @foreach ($this->lichSu['trang'] as $d)
                                <tr>
                                    <td data-nhan="Ngày" class="so">{{ TienIch::ngay($d->created_at) }}</td>
                                    <td data-nhan="Lý do">{{ ThongTinThanhVien::LY_DO[$d->ly_do] ?? 'Khác' }}</td>
                                    <td data-nhan="Đơn">
                                        @if (in_array($d->don_hang_id, $this->lichSu['don']))
                                            <a class="chu-lien-ket so" href="{{ route('don-hang.xem', $d->don_hang_id) }}">{{ TienIch::ma($d->don_hang_id) }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td data-nhan="{{ $d->so_diem < 0 ? 'Điểm trừ' : 'Điểm cộng' }}" class="so">{{ $d->so_diem > 0 ? '+' : '' }}{{ number_format($d->so_diem, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($this->lichSu && $this->lichSu['trang']->hasPages())
                    <nav class="phan-trang" aria-label="Phân trang">
                        <button type="button" class="nut nut-vien nut-nho" wire:click="previousPage" @disabled($this->lichSu['trang']->onFirstPage())>Mới hơn</button>
                        <button type="button" class="nut nut-vien nut-nho" wire:click="nextPage" @disabled(! $this->lichSu['trang']->hasMorePages())>Cũ hơn</button>
                    </nav>
                @endif
            </section>
        </div>
    </main>
</div>
