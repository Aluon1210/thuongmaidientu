{{-- Cot trai cua cac trang tai khoan. "muc" la muc dang xem; khong dung routeIs vi Livewire ve lai qua duong dan rieng. --}}
@props(['muc'])

@php
    $nguoi = auth()->user();
    $khach = \Illuminate\Support\Facades\DB::table('khach_hang')->where('tai_khoan_id', $nguoi->id)->first(['so_dien_thoai']);
    $so = \App\Modules\Nen\Support\SoDienThoai::hien($khach->so_dien_thoai ?? $nguoi->so_dien_thoai);
@endphp

<aside class="tk-cot the">
    <div>
        <h2 translate="no">{{ $nguoi->name }}</h2>
        @if ($so) <p class="so">{{ $so }}</p> @endif
    </div>
    <nav aria-label="Tài khoản">
        <a href="{{ route('don-hang') }}" @if ($muc === 'don-hang') aria-current="page" @endif><svg class="bt" aria-hidden="true"><use href="#i-tui"/></svg>Đơn hàng đã mua</a>
        <a href="{{ route('tai-khoan') }}" @if ($muc === 'tai-khoan') aria-current="page" @endif><svg class="bt" aria-hidden="true"><use href="#i-nguoi"/></svg>Thông tin của tôi</a>
        <a href="{{ route('thanh-vien') }}" @if ($muc === 'thanh-vien') aria-current="page" @endif><svg class="bt" aria-hidden="true"><use href="#i-sao"/></svg>Thành viên và điểm</a>
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="tk-thoat">Đăng xuất</button>
    </form>
</aside>
