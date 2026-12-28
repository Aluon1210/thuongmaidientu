<?php

// May chu trung gian tin cay (can cho tran so lan va chan IP). Laravel tu doc khoa nay.
// Dia chi hoac dai CIDR, cach nhau dau phay; de trong = khong tin ai.
return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
