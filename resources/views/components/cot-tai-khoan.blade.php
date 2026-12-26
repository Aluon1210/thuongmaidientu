{{-- Cot trai cua cac trang tai khoan. "muc" la muc dang xem; khong dung routeIs vi Livewire ve lai qua duong dan rieng. --}}
@props(['muc'])

@php
    $nguoi = auth()->user();
    $khach = \Illuminate\Support\Facades\DB::table('khach_hang')->where('tai_khoan_id', $nguoi->id)->first(['id', 'so_dien_thoai']);
    // Chi hien diem khi da co ghi nhan: he thong chua tich diem thi "0 diem" gay hieu lam.
    $diem = $khach ? \Illuminate\Support\Facades\DB::table('lich_su_diem')->where('khach_hang_id', $khach->id)->selectRaw('count(*) as so_lan, sum(so_diem) as tong')->first() : null;
    $so = $khach->so_dien_thoai ?? $nguoi->so_dien_thoai;
@endphp

<aside class="tk-cot the">
    <div>
        <h2 translate="no">{{ $nguoi->name }}</h2>
        @if ($so) <p class="so">{{ $so }}</p> @endif
        @if ($diem?->so_lan)
            <p class="tk-diem">Tổng điểm tích lũy: <b class="so">{{ number_format((int) $diem->tong, 0, ',', '.') }}</b> điểm</p>
            @if ($diem->tong < 0) <small class="loi">Điểm đang âm vì bạn đã dùng điểm của đơn bị hủy hoặc hàng trả lại. Điểm tích sau sẽ bù vào.</small> @endif
        @endif
    </div>
    <nav aria-label="Tài khoản">
        <a href="{{ route('don-hang') }}" @if ($muc === 'don-hang') aria-current="page" @endif><svg class="bt" aria-hidden="true"><use href="#i-tui"/></svg>Đơn hàng đã mua</a>
        <a href="{{ route('tai-khoan') }}" @if ($muc === 'tai-khoan') aria-current="page" @endif><svg class="bt" aria-hidden="true"><use href="#i-nguoi"/></svg>Thông tin của tôi</a>
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="tk-thoat">Đăng xuất</button>
    </form>
</aside>
