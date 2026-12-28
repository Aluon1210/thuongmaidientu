<?php

// Tran so lan tu trang web (VH-05). Chi tinh lan thanh cong, nen go sai bieu mau khong bi khoa.
// Moi muc: so lan toi da trong bao nhieu phut.
return [
    // Don dat tren trang web. Tinh rieng theo tai khoan va theo so dien thoai nguoi nhan.
    'dat_don' => ['so_lan' => (int) env('GIOI_HAN_DAT_DON', 5), 'phut' => (int) env('GIOI_HAN_DAT_DON_PHUT', 10)],
    // Rong hon vi nhieu khach co the chung mot dia chi mang.
    'dat_don_ip' => ['so_lan' => (int) env('GIOI_HAN_DAT_DON_IP', 20), 'phut' => (int) env('GIOI_HAN_DAT_DON_IP_PHUT', 60)],
    // Tai khoan moi theo dia chi mang.
    'dang_ky_ip' => ['so_lan' => (int) env('GIOI_HAN_DANG_KY', 5), 'phut' => (int) env('GIOI_HAN_DANG_KY_PHUT', 60)],
];
