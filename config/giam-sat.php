<?php

// Giam sat truy cap (VH-11).
return [
    // Ghi mot dong cho moi yeu cau.
    'ghi' => (bool) env('GIAM_SAT_GHI', true),

    // Chan IP. Tat mac dinh: chi bat sau khi da khai bao may chu trung gian va kiem tra request->ip()
    // tra dung dia chi cua khach, neu khong chan mot IP la chan tat ca. Cung la cong tac tat khan cap.
    'bat_chan' => (bool) env('GIAM_SAT_BAT_CHAN', false),

    // Dia chi hoac dai CIDR khong bao gio chan duoc, cach nhau dau phay. Dia chi vong lap luon duoc bao ve.
    'ip_bao_ve' => array_values(array_filter(array_map('trim', explode(',', (string) env('GIAM_SAT_IP_BAO_VE', ''))))),
];
