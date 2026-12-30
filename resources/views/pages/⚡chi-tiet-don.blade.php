<?php

use App\Modules\DonTrucTuyen\Actions\ChotDonChoTraTien;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\ThanhToan\Support\MaQrChuyenKhoan;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Modules\Nen\Support\TienIch;

new #[Layout('layouts::cua-hang')] #[Title('Đơn hàng')] class extends Component {
    #[Locked]
    public int $maDon = 0;

    /** Ly do huy khach chon; bo trong duoc. */
    public string $lyDo = '';

    #[Locked]
    public bool $vuaHuy = false;

    public function mount(int $don): void
    {
        $this->maDon = $don;
    }

    /** Don cua nguoi khac hoac khong ton tai deu la 404, va duoc kiem tra lai o moi yeu cau. */
    #[Computed]
    public function don(): object
    {
        return DonCuaKhach::truyVan(Auth::user())->where('don_hang.id', $this->maDon)->first() ?? abort(404);
    }

    #[Computed]
    public function dong()
    {
        return DB::table('chi_tiet_don_hang')->where('don_hang_id', $this->don->id)->orderBy('id')
            ->get(['id', 'ten_hang', 'so_luong', 'don_gia', 'bao_hanh_den', 'so_seri']);
    }

    #[Computed]
    public function baoHanh()
    {
        return DB::table('phieu_bao_hanh as bh')
            ->join('chi_tiet_don_hang as dong', 'dong.id', '=', 'bh.chi_tiet_don_hang_id')
            ->join('org_units as cua_hang', 'cua_hang.id', '=', 'bh.don_vi_id')
            ->where('dong.don_hang_id', $this->don->id)->orderBy('bh.id')
            ->get(['bh.id', 'bh.ten_hang', 'bh.trang_thai', 'bh.ngay_hen_tra', 'bh.ket_qua_xu_ly', 'cua_hang.name as cua_hang']);
    }

    /** @return array{nhan: string|null, mon: array<int, int>, tien: int, khoan: string} mon theo thu tu dong */
    #[Computed]
    public function traHang(): array
    {
        $idTra = DB::table('don_hang')->where(['don_goc_id' => $this->don->id, 'trang_thai' => 'hoan_thanh'])->pluck('id');
        $theoDong = DB::table('chi_tiet_don_hang')->whereIn('don_hang_id', $idTra)->get(['dong_goc_id', 'so_luong'])
            ->groupBy('dong_goc_id')->map(fn ($d): int => -(int) $d->sum('so_luong'));

        return [
            'nhan' => DonCuaKhach::daTra([$this->don->id])[$this->don->id] ?? null,
            'mon' => $theoDong->all(),
            'tien' => -(int) DB::table('don_hang')->whereIn('id', $idTra)->sum('tong_tien'),
            // Cau noi them ve khoan hoan chua xong hoac da huy.
            'khoan' => DB::table('thanh_toan')->whereIn('don_hang_id', $idTra)->where('so_tien', '<', 0)
                ->whereIn('trang_thai', ['cho_thanh_toan', 'da_duyet', 'that_bai'])->get(['hinh_thuc', 'trang_thai'])
                ->map(fn ($k) => match (true) {
                    $k->trang_thai === 'that_bai' => ', khoản hoàn đã bị hủy, hãy liên hệ cửa hàng',
                    $k->hinh_thuc === 'tien_mat' => ', cửa hàng sẽ đưa tiền mặt cho bạn tại quầy sau khi duyệt',
                    default => ', cửa hàng sẽ chuyển khoản lại bạn',
                })->unique()->implode(''),
        ];
    }

    /** Trang tu hoi lai khi dang cho tien: qua han thi dong don ngay, khong doi lich chay. */
    public function kiemTra(ChotDonChoTraTien $chot): void
    {
        if ($this->don->trang_thai === 'cho_tra_tien') {
            $chot->chot($this->don->id);
            unset($this->don);
        }
    }

    public function huy(XuLyDonHang $xuLy): void
    {
        // $this->don tra 404 voi don cua nguoi khac.
        $don = DonHang::query()->findOrFail($this->don->id);
        $lyDo = in_array($this->lyDo, XuLyDonHang::LY_DO_KHACH, true) ? $this->lyDo : '';

        try {
            $xuLy->khachHuy($don, Auth::user(), $lyDo);
            $this->vuaHuy = true;
        } catch (ValidationException) {
            $this->addError('huy', 'Cửa hàng đã xử lý đơn này nên không hủy được nữa.');
        }

        // Doc lai trang thai moi truoc khi ve.
        unset($this->don);
    }
}; ?>

@php
    $don = $this->don;
    $tienTe = \App\Modules\Nen\Models\OrgUnit::tienTeCua($don->don_vi_id);
@endphp

<div>
    <x-dau-trang />

    <main class="khung trang tk">
        <x-cot-tai-khoan muc="don-hang" />

        <div class="tk-than">
        <nav class="duong-dan" aria-label="Vị trí trang">
            <ol>
                <li><a href="{{ route('don-hang') }}">Đơn hàng đã mua</a></li>
                <li aria-current="page">{{ TienIch::ma($don->id) }}</li>
            </ol>
        </nav>
        <div class="dau-nhom">
            <h1>Đơn {{ TienIch::ma($don->id) }}</h1>
            <span class="dau-nhom__so">{{ $don->don_goc_id ? 'Trả hàng' : DonCuaKhach::TRANG_THAI[$don->trang_thai] ?? $don->trang_thai }}</span>
        </div>

            @php
                $donHang = DonHang::query()->findOrFail($don->id);
                $daTra = $don->kenh === 'truc_tuyen' ? $donHang->daTraTruoc() : 0;
                $cuaToi = (int) $don->nguoi_tao_id === auth()->id();
            @endphp

            @if (session('da_dat') && ! in_array($don->trang_thai, DonHang::CHUA_TRA, true))
                <p class="hop-bao" role="status">Đã đặt hàng. {{ $don->cua_hang }} sẽ giao đơn này; {{ $daTra ? 'bạn đã trả đủ, không trả thêm khi nhận.' : 'bạn trả '.TienIch::tien($don->tong_tien, $tienTe).' khi nhận.' }}</p>
            @endif

            @if ($don->trang_thai === 'cho_tra_tien' && $cuaToi)
                <section class="the tra-qr" aria-label="Trả tiền bằng QR" wire:poll.5s="kiemTra">
                    <h2>Quét mã để trả {{ TienIch::tien($don->tong_tien, $tienTe) }}</h2>
                    @if ($donHang->donVi->batMoDun('sepay') && ($tk = MaQrChuyenKhoan::taiKhoan()))
                        <img src="{{ MaQrChuyenKhoan::anh(MaQrChuyenKhoan::noiDung((int) $don->tong_tien, $donHang->ma())) }}" alt="Mã QR chuyển khoản đơn {{ $donHang->ma() }}" width="240" height="240">
                        <dl>
                            <dt>Ngân hàng</dt><dd>{{ $tk['ngan_hang'] }}</dd>
                            <dt>Số tài khoản</dt><dd class="so">{{ $tk['so'] }}</dd>
                            <dt>Chủ tài khoản</dt><dd translate="no">{{ $tk['chu'] }}</dd>
                            <dt>Số tiền</dt><dd class="so">{{ TienIch::tien($don->tong_tien, $tienTe) }}</dd>
                            <dt>Nội dung</dt><dd class="so" translate="no">{{ $donHang->ma() }}</dd>
                        </dl>
                    @else
                        <p class="loi" role="alert">Chưa lấy được tài khoản nhận tiền. Đừng chuyển; đặt lại và chọn trả khi nhận hàng.</p>
                    @endif
                    <p wire:ignore x-data="{ het: Date.now() + {{ max(0, (int) now()->diffInSeconds($donHang->hanTra())) }} * 1000, con: '' }"
                        x-init="const dem = () => { const g = Math.max(0, Math.round((het - Date.now()) / 1000)); con = Math.floor(g / 60) + ':' + String(g % 60).padStart(2, '0') }; dem(); setInterval(dem, 1000)">
                        Còn <b class="so" x-text="con" role="timer"></b> để chuyển. Giữ đúng nội dung; trang tự cập nhật khi tiền về.
                    </p>
                    <p class="phu">Hàng chưa được giữ cho bạn tới khi tiền về.</p>
                </section>
            @elseif ($don->trang_thai === 'het_han')
                <p class="hop-bao" role="alert">Đơn đã hết hạn trả tiền. Đừng chuyển khoản cho đơn này; nếu đã chuyển, cửa hàng sẽ liên hệ trả lại. <a class="chu-lien-ket" href="{{ route('cua-hang') }}">Đặt lại</a></p>
            @elseif ($daTra)
                <p class="hop-bao" role="status">
                    @if (in_array($don->trang_thai, ['da_huy', 'giao_that_bai'], true))
                        Bạn đã trả {{ TienIch::tien($daTra, $tienTe) }}. {{ $donHang->choHoan() ? 'Cửa hàng sẽ chuyển trả lại bạn.' : 'Khoản này đã được chuyển trả.' }}
                    @else
                        Đã nhận {{ TienIch::tien($daTra, $tienTe) }} chuyển khoản.
                    @endif
                </p>
            @endif

            @if ($vuaHuy)
                <p class="hop-bao" role="status" x-data x-init="$el.scrollIntoView({ block: 'center' })">Đã hủy đơn. {{ $don->cua_hang }} đã được báo.</p>
            @endif
            @error('huy') <p class="hop-bao" role="alert" x-data x-init="$el.scrollIntoView({ block: 'center' })">{{ $message }}</p> @enderror

            @if ($this->baoHanh->isNotEmpty())
                <section class="the" aria-label="Bảo hành">
                    <h2>Bảo hành</h2>
                    @foreach ($this->baoHanh as $phieu)
                        <article wire:key="bao-hanh-{{ $phieu->id }}">
                            <h3>BH{{ str_pad((string) $phieu->id, 6, '0', STR_PAD_LEFT) }} · {{ $phieu->ten_hang }}</h3>
                            <p>{{ \App\Modules\BaoHanh\Models\PhieuBaoHanh::TRANG_THAI[$phieu->trang_thai] }} · {{ $phieu->cua_hang }}</p>
                            @if ($phieu->ngay_hen_tra)<p>Hẹn trả: {{ Carbon::parse($phieu->ngay_hen_tra)->format('d/m/Y') }}</p>@endif
                            @if ($phieu->ket_qua_xu_ly)<p>Kết quả: {{ $phieu->ket_qua_xu_ly }}</p>@endif
                        </article>
                    @endforeach
                </section>
            @endif

            @if ($this->traHang['nhan'])
                <p class="hop-bao" role="status">
                    {{ $this->traHang['nhan'] }}. Tiền hoàn {{ TienIch::tien($this->traHang['tien'], $tienTe) }}{{ $this->traHang['khoan'] }}.
                </p>
            @endif

            <section class="the" aria-label="Món hàng">
                <p class="phu">{{ TienIch::ngay($don->created_at) }} · {{ DonCuaKhach::KENH[$don->kenh] ?? $don->kenh }} · {{ $don->cua_hang }}</p>
                <ul class="ds-dong">
                    @foreach ($this->dong as $d)
                        <li wire:key="dong-{{ $d->id }}">
                            <div>
                                <b>{{ $d->ten_hang }}</b>
                                @isset ($this->traHang['mon'][$d->id]) <span class="phu">Đã trả {{ $this->traHang['mon'][$d->id] }}</span> @endisset
                                @if ($d->so_seri) <span class="phu">Số sê-ri: <span translate="no">{{ $d->so_seri }}</span></span> @endif
                                @if ($d->bao_hanh_den) <span class="phu">Bảo hành đến {{ Carbon::parse($d->bao_hanh_den)->format('d/m/Y') }}</span> @endif
                            </div>
                            <span class="so">{{ $d->so_luong }} × {{ TienIch::tien($d->don_gia, $tienTe) }}</span>
                            <b class="so thanh-tien">{{ TienIch::tien($d->so_luong * $d->don_gia, $tienTe) }}</b>
                        </li>
                    @endforeach
                </ul>
                @if ($don->tien_giam_gia)
                    <p class="tong"><span>Giảm giá</span><span class="so">-{{ TienIch::tien($don->tien_giam_gia, $tienTe) }}</span></p>
                @endif
                @if ($don->tien_tru_diem)
                    <p class="tong"><span>Trừ bằng điểm</span><span class="so">-{{ TienIch::tien($don->tien_tru_diem, $tienTe) }}</span></p>
                @endif
                <p class="tong"><span>Tổng tiền</span><b class="so">{{ TienIch::tien($don->tong_tien, $tienTe) }}</b></p>
            </section>

            @if ($don->kenh === 'truc_tuyen' && (int) $don->nguoi_tao_id === auth()->id())
                <section class="the" aria-label="Người nhận">
                    <h2>Người nhận</h2>
                    <p><span translate="no">{{ $don->ten_nguoi_nhan }}</span> · <span class="so">{{ \App\Modules\Nen\Support\SoDienThoai::hien($don->so_dien_thoai_nhan) }}</span></p>
                    <p translate="no">{{ $don->dia_chi_giao }}</p>
                    @if ($don->ghi_chu) <p class="phu">Ghi chú: {{ $don->ghi_chu }}</p> @endif
                </section>
            @endif

            @if ($don->trang_thai === 'cho_xac_nhan' && $don->kenh === 'truc_tuyen' && (int) $don->nguoi_tao_id === auth()->id())
                {{-- Hai lan bam: mo khung roi moi xac nhan. --}}
                <details class="the bieu-mau huy-don" wire:ignore.self>
                    <summary>Hủy đơn</summary>
                    <form wire:submit="huy">
                        <p class="phu">Cửa hàng chưa xác nhận nên bạn hủy được. Hủy rồi thì không khôi phục được đơn.</p>
                        <label class="o">
                            <span>Lý do (không bắt buộc)</span>
                            <select wire:model="lyDo">
                                <option value="">Không nêu lý do</option>
                                @foreach (\App\Modules\DonTrucTuyen\Actions\XuLyDonHang::LY_DO_KHACH as $l)
                                    <option value="{{ $l }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="nut nut-vien" wire:loading.attr="disabled">Xác nhận hủy đơn</button>
                    </form>
                </details>
            @endif
        </div>
    </main>
</div>
