<?php

namespace App\Modules\BaoCao\Support;

enum KieuHoaHong: string
{
    /** muc la phan van (muc/100 = phan tram), vd 250 = 2,50%. */
    case PhanTram = 'phan_tram';

    /** muc la so dong tren moi san pham ban ra. */
    case SoTien = 'so_tien';
}
