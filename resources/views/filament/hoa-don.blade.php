{{-- Hoa don giay 80 mm, vung in 72 mm. Bien: HoaDon::duLieu(). --}}
@use('App\Modules\Nen\Support\TienIch')
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Hóa đơn {{ $don->ma() }}</title>
    <style>
        @page { margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { width: 80mm; padding: 3mm 4mm; font: 9pt/1.3 Arial, sans-serif; color: #000; background: #fff; overflow-wrap: anywhere; }
        header, footer { text-align: center; }
        h1 { font-size: 12pt; }
        .huy { margin: 2mm 0; padding: 1mm; border: .5mm solid #000; font-size: 14pt; font-weight: bold; text-transform: uppercase; }
        .khoi { margin-top: 2mm; padding-top: 2mm; border-top: .3mm dashed #000; }
        .dong { display: flex; justify-content: space-between; gap: 2mm; }
        .dong > :last-child { flex-shrink: 0; white-space: nowrap; }
        .mon { margin-bottom: 1.5mm; break-inside: avoid; }
        .tong { font-size: 12pt; font-weight: bold; }
        .vach { margin: 3mm auto 1mm; }
        .vach svg { display: block; width: 100%; height: 14mm; }
    </style>
</head>
<body data-hoa-don>
    <header>
        <h1>{{ $don->donVi->name }}</h1>
        @if ($don->donVi->address)<p>{{ $don->donVi->address }}</p>@endif
        @if ($don->donVi->phone)<p>Điện thoại: {{ $don->donVi->phone }}</p>@endif
        <p style="margin-top: 2mm; font-size: 11pt; font-weight: bold">HÓA ĐƠN BÁN HÀNG</p>
        <p>{{ $don->ma() }} · {{ TienIch::ngay($don->hoan_thanh_luc?->toDateTimeString()) }}</p>
        @if ($daHuy)
            <p class="huy">Đã hủy</p>
            <p>Hủy lúc {{ TienIch::ngay($don->huy_luc?->toDateTimeString()) }}</p>
        @endif
    </header>

    <div class="khoi">
        @foreach ($don->chiTiet as $mon)
            <div class="mon">
                <p>{{ $mon->ten_hang }}</p>
                @if ($mon->so_seri)<p>Sê-ri: {{ $mon->so_seri }}</p>@endif
                <p class="dong"><span>{{ $mon->so_luong }} × {{ TienIch::tien($mon->don_gia, $tienTe) }}</span><span>{{ TienIch::tien($mon->so_luong * $mon->don_gia, $tienTe) }}</span></p>
            </div>
        @endforeach
    </div>

    <div class="khoi">
        <p class="dong"><span>Tiền hàng</span><span>{{ TienIch::tien($don->tien_hang, $tienTe) }}</span></p>
        @if ($don->tien_giam_gia > 0)<p class="dong"><span>Giảm giá</span><span>-{{ TienIch::tien($don->tien_giam_gia, $tienTe) }}</span></p>@endif
        @if ($don->tien_tru_diem > 0)<p class="dong"><span>Trừ điểm</span><span>-{{ TienIch::tien($don->tien_tru_diem, $tienTe) }}</span></p>@endif
        <p class="dong tong"><span>Tổng cộng</span><span>{{ TienIch::tien($don->tong_tien, $tienTe) }}</span></p>
        <p>Trong đó:</p>
        @foreach ($thue as $t)
            <p class="dong"><span>{{ $t['ten'] }}</span><span>{{ $t['tien'] === null ? '' : TienIch::tien($t['tien'], $tienTe) }}</span></p>
        @endforeach
    </div>

    <div class="khoi">
        @foreach ($khoan as $k)
            <p class="dong"><span>{{ $k['ten'] }}</span><span>{{ TienIch::tien($k['so_tien'], $tienTe) }}</span></p>
        @endforeach
        @if ($dua !== null)
            <p class="dong"><span>Khách đưa</span><span>{{ TienIch::tien($dua, $tienTe) }}</span></p>
            <p class="dong"><span>Tiền thối</span><span>{{ TienIch::tien($thoi, $tienTe) }}</span></p>
        @endif
    </div>

    <footer>
        @if ($hoaDonDienTu?->trang_thai === 'da_gui')
            <p style="margin-top: 2mm">Hóa đơn điện tử số {{ $hoaDonDienTu->so_hoa_don }}</p>
            <p>Mã tra cứu: <strong>{{ $hoaDonDienTu->ma_tra_cuu }}</strong></p>
        @elseif (in_array($hoaDonDienTu?->trang_thai, ['cho_gui', 'loi'], true))
            <p style="margin-top: 2mm">Hóa đơn điện tử đang gửi</p>
        @endif
        <div class="vach" style="width: {{ $rong }}mm">{!! $svg !!}</div>
        <p>{{ $don->ma() }}</p>
    </footer>

    <script>
        // Giay cuon dai theo noi dung; @page khong nhan chieu cao "auto" nen do roi ghi vao.
        document.head.insertAdjacentHTML('beforeend', `<style>@page { size: 80mm ${Math.ceil(document.body.offsetHeight / 96 * 25.4) + 5}mm }</style>`)
    </script>
</body>
</html>
