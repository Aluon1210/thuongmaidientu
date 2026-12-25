<?php

namespace App\Modules\NoiDung\Policies;

/** Cung cach kiem voi danh gia, quyen rieng. Viet tay, khong de Shield sinh lai. */
class BinhLuanPolicy extends DanhGiaPolicy
{
    protected const CHU_THE = 'BinhLuan';
}
