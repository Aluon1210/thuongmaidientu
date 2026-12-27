{{-- The thanh vien (the KH-04), dung o trang tai khoan va trang thanh vien. Phai nam trong thanh phan Livewire (nut "Thu lai"). --}}
@props(['chiTiet' => false])

@php
    ['loi' => $loi, 'diem' => $diem, 'hang' => $hang] = \App\Modules\KhachHang\Support\ThongTinThanhVien::tomTat(auth()->user());
    $so = fn (int $n): string => number_format($n, 0, ',', '.');
    $tien = fn (int $n): string => \App\Modules\Nen\Support\TienIch::tien($n);
@endphp

<section class="the" aria-labelledby="the-thanh-vien">
    <h2 id="the-thanh-vien">Thẻ thành viên</h2>

    @if ($loi)
        <p class="loi" role="alert">Chưa tải được điểm và hạng.</p>
        <div class="tk-lien-ket"><button type="button" class="nut nut-vien" wire:click="$refresh">Thử lại</button></div>
    @else
        @if (! $hang)
            <p>Chưa xác minh số điện thoại nên chưa có điểm và hạng.</p>
        @endif
        <dl class="tk-cv">
            <div><dt>Hạng</dt><dd>{{ $hang['ten'] ?? '—' }}</dd></div>
            <div><dt>Tổng điểm tích lũy</dt><dd class="so">{{ $diem === null ? '—' : $so($diem) }}</dd></div>
            <div><dt>Mua trong 12 tháng</dt><dd class="so">{{ $hang ? $tien($hang['chiTieu']) : '—' }}</dd></div>
        </dl>

        @if ($diem < 0)
            <small class="loi">Điểm đang âm vì bạn đã dùng điểm của đơn bị hủy hoặc hàng trả lại. Điểm tích sau sẽ bù vào.</small>
        @endif

        @if ($hang && $hang['hangKe'])
            @php $moc = max(1, $hang['chiTieu'] + $hang['conThieu']); @endphp
            <div>
                <p class="phu" id="tien-do-hang">Còn {{ $tien($hang['conThieu']) }} tới hạng {{ $hang['hangKe'] }}</p>
                <progress class="tk-tien-do" max="{{ $moc }}" value="{{ max(0, $hang['chiTieu']) }}" aria-labelledby="tien-do-hang"></progress>
            </div>
        @elseif ($hang)
            <p class="phu">Bạn đã đạt hạng cao nhất.</p>
        @endif

        <div class="tk-lien-ket">
            @if (! $hang)
                <a class="nut nut-chinh" href="{{ route('tai-khoan') }}#so-dien-thoai">Xác minh số điện thoại</a>
            @endif
            @unless ($chiTiet)
                <a class="nut nut-vien" href="{{ route('thanh-vien') }}">Xem chi tiết điểm và hạng</a>
            @endunless
        </div>
    @endif
</section>
