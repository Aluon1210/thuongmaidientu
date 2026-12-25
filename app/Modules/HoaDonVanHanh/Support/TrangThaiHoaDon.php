<?php

namespace App\Modules\HoaDonVanHanh\Support;

enum TrangThaiHoaDon: string
{
    case ThanhCong = 'thanh_cong';

    /** Lỗi tạm thời (mạng, bên truyền quá tải...): gửi lại được, nên gọi tra() trước khi gửi lại. */
    case LoiMang = 'loi_mang';

    /** Bên truyền từ chối (dữ liệu sai...): gửi lại y nguyên vô ích, phải sửa dữ liệu trước. */
    case BiTuChoi = 'bi_tu_choi';
}
