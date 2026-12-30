<?php

use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use App\Modules\Nen\Support\TienIch;

new #[Layout('layouts::cua-hang')] #[Title('Đơn hàng đã mua')] class extends Component
{
    use WithPagination;

    #[Url(except: 'tat-ca')]
    public string $tab = 'tat-ca';

    #[Url(except: '')]
    public string $tu = '';

    #[Url(except: '')]
    public string $den = '';

    /** Hai o ngay dang nhap; chi ap vao danh sach khi bam "Ap dung". */
    public string $tuNhap = '';

    public string $denNhap = '';

    public function mount(): void
    {
        $this->updatedTab();
        [$this->tuNhap, $this->denNhap] = $this->khoang();
    }

    public function updatedTab(): void
    {
        $this->tab = isset(DonCuaKhach::TAB[$this->tab]) ? $this->tab : 'tat-ca';
        $this->resetPage();
    }

    public function apDung(): void
    {
        $this->validate(
            ['tuNhap' => ['required', 'date_format:Y-m-d'], 'denNhap' => ['required', 'date_format:Y-m-d', 'after_or_equal:tuNhap']],
            ['denNhap.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.'],
            ['tuNhap' => 'ngày bắt đầu', 'denNhap' => 'ngày kết thúc'],
        );
        [$this->tu, $this->den] = [$this->tuNhap, $this->denNhap];
        $this->resetPage();
        $this->dispatch('da-loc');
    }

    /**
     * Khoang ngay dang loc. Tham so tren dia chi sai dang hoac nguoc thi ve 12 thang gan nhat.
     *
     * @return array{string, string}
     */
    public function khoang(): array
    {
        $homNay = Carbon::now('Asia/Ho_Chi_Minh');
        $hopLe = fn (string $ngay): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay) === 1 && Carbon::hasFormat($ngay, 'Y-m-d');
        $den = $hopLe($this->den) ? $this->den : $homNay->format('Y-m-d');
        $tu = $hopLe($this->tu) ? $this->tu : Carbon::parse($den)->subYear()->format('Y-m-d');

        return $tu <= $den ? [$tu, $den] : [$homNay->copy()->subYear()->format('Y-m-d'), $homNay->format('Y-m-d')];
    }

    #[Computed]
    public function don()
    {
        return DonCuaKhach::loc(DonCuaKhach::truyVan(Auth::user()), $this->tab, ...$this->khoang())
            ->orderByDesc('don_hang.id')
            ->simplePaginate(10);
    }

    #[Computed]
    public function mon(): array
    {
        return DonCuaKhach::mon(array_column($this->don->items(), 'id'));
    }

    #[Computed]
    public function daTra(): array
    {
        return DonCuaKhach::daTra(array_column($this->don->items(), 'id'));
    }

    #[Computed]
    public function daXacMinh(): bool
    {
        return DB::table('khach_hang')->where('tai_khoan_id', Auth::id())->exists();
    }
}; ?>

@php [$tuNgay, $denNgay] = $this->khoang(); @endphp

<div>
    <x-dau-trang />

    <main class="khung trang tk">
        <x-cot-tai-khoan muc="don-hang" />

        <div class="tk-than">
            <div x-data="{ mo: false }" x-on:da-loc="mo = false">
                <div class="tk-dau">
                    <h1>Đơn hàng đã mua</h1>
                    <span class="so">Từ {{ Carbon::parse($tuNgay)->format('d/m/Y') }} - {{ Carbon::parse($denNgay)->format('d/m/Y') }}</span>
                    <button type="button" class="chu-lien-ket" x-on:click="mo = ! mo" x-bind:aria-expanded="mo" aria-controls="loc-ngay">Đổi</button>
                </div>
                <form class="the bieu-mau tk-loc" id="loc-ngay" wire:submit="apDung" x-cloak x-show="mo" novalidate>
                    <label class="o">
                        <span>Từ ngày</span>
                        <input type="date" wire:model="tuNhap" @error('tuNhap') aria-invalid="true" @enderror>
                        @error('tuNhap') <small class="loi" role="alert">{{ $message }}</small> @enderror
                    </label>
                    <label class="o">
                        <span>Đến ngày</span>
                        <input type="date" wire:model="denNhap" @error('denNhap') aria-invalid="true" @enderror>
                        @error('denNhap') <small class="loi" role="alert">{{ $message }}</small> @enderror
                    </label>
                    <button type="submit" class="nut nut-toi" wire:loading.attr="disabled">Áp dụng</button>
                </form>
            </div>

            <div class="tk-tab" role="group" aria-label="Lọc theo trạng thái">
                @foreach (DonCuaKhach::TAB as $ma => [$nhan])
                    <button type="button" wire:key="tab-{{ $ma }}" wire:click="$set('tab', '{{ $ma }}')" aria-pressed="{{ $tab === $ma ? 'true' : 'false' }}">{{ $nhan }}</button>
                @endforeach
            </div>

            @unless ($this->daXacMinh)
                <p class="hop-bao">Đã mua tại cửa hàng? <a class="chu-lien-ket" href="{{ route('tai-khoan') }}">Xác minh số điện thoại</a> để xem cả những đơn đó.</p>
            @endunless

            @forelse ($this->don as $d)
                @php
                    $maDon = TienIch::ma($d->id);
                    $mon = $this->mon[$d->id] ?? null;
                @endphp
                <article class="the tk-don" wire:key="don-{{ $d->id }}" aria-label="Đơn {{ $maDon }}">
                    <div class="tk-don__dau">
                        <div>
                            <span class="phu">Đơn hàng:</span>
                            <a class="tk-don__ma so" href="{{ route('don-hang.xem', $d->id) }}">{{ $maDon }}</a>
                            <button type="button" class="tk-chep" aria-label="Sao chép mã {{ $maDon }}" data-ma="{{ $maDon }}"
                                x-data="{ da: false, chep(ma) {
                                    {{-- Bo nho tam cua trinh duyet chi co tren HTTPS. --}}
                                    if (navigator.clipboard) { navigator.clipboard.writeText(ma) }
                                    else { const o = document.createElement('textarea'); o.value = ma; document.body.append(o); o.select(); document.execCommand('copy'); o.remove() }
                                    this.da = true; setTimeout(() => this.da = false, 1500)
                                } }"
                                x-on:click="chep($el.dataset.ma)" x-text="da ? 'Đã chép' : 'Chép'" aria-live="polite">Chép</button>
                        </div>
                        <b @class(['tk-trang-thai', 'tk-trang-thai--'.($d->don_goc_id ? 'tra_hang' : $d->trang_thai)])>{{ $d->don_goc_id ? 'Trả hàng' : DonCuaKhach::TRANG_THAI[$d->trang_thai] ?? $d->trang_thai }}</b>
                    </div>
                    <div class="tk-don__mon">
                        <div class="tk-don__anh">
                            @if ($mon && $mon['anh'])
                                <img src="{{ $mon['anh'] }}" alt="" loading="lazy">
                            @else
                                <svg class="bt" aria-hidden="true"><use href="#i-tui"/></svg>
                            @endif
                        </div>
                        <div>
                            @if ($mon)
                                <p>{{ $mon['ten'] }}</p>
                                @if ($mon['khac']) <p class="phu">và {{ $mon['khac'] }} món khác</p> @endif
                            @endif
                            @isset ($this->daTra[$d->id]) <p><b>{{ $this->daTra[$d->id] }}</b></p> @endisset
                            <p>Tổng tiền: <b class="so">{{ TienIch::tien($d->tong_tien, \App\Modules\Nen\Models\OrgUnit::tienTeCua($d->don_vi_id)) }}</b></p>
                            <span class="phu">{{ TienIch::ngay($d->created_at) }} · {{ DonCuaKhach::KENH[$d->kenh] ?? $d->kenh }} · {{ $d->cua_hang }}</span>
                        </div>
                    </div>
                    <a class="tk-don__xem" href="{{ route('don-hang.xem', $d->id) }}" aria-label="Xem chi tiết đơn {{ $maDon }}">Xem chi tiết ›</a>
                </article>
            @empty
                <div class="trong">
                    <p>Không có đơn nào trong khoảng này. Thử đổi khoảng ngày hoặc chọn tab khác.</p>
                    <a class="nut nut-chinh" href="{{ route('cua-hang') }}">Xem sản phẩm</a>
                </div>
            @endforelse

            @if ($this->don->hasPages())
                <nav class="phan-trang" aria-label="Phân trang">
                    <button type="button" class="nut nut-vien nut-nho" wire:click="previousPage" @disabled($this->don->onFirstPage())>Mới hơn</button>
                    <button type="button" class="nut nut-vien nut-nho" wire:click="nextPage" @disabled(! $this->don->hasMorePages())>Cũ hơn</button>
                </nav>
            @endif
        </div>
    </main>
</div>
