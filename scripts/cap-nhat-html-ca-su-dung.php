<?php

// Chep docs/ca-su-dung.md vao docs/ca-su-dung.html de trang xem truc quan khop tai lieu.
// Chay: php scripts/cap-nhat-html-ca-su-dung.php

$docs = dirname(__DIR__).'/docs/';
$md = trim((string) file_get_contents($docs.'ca-su-dung.md'));
$html = (string) file_get_contents($docs.'ca-su-dung.html');

$mo = '<script type="text/markdown" id="nguon">';
$dau = strpos($html, $mo);
$cuoi = $dau === false ? false : strpos($html, '</script>', $dau);

if ($md === '' || $cuoi === false || stripos($md, '</script') !== false) {
    fwrite(STDERR, "Khong cap nhat duoc: thieu tai lieu, thieu cho chen, hoac tai lieu co the dong script.\n");
    exit(1);
}

file_put_contents($docs.'ca-su-dung.html', substr($html, 0, $dau + strlen($mo))."\n".$md."\n".substr($html, $cuoi));
echo "Da cap nhat docs/ca-su-dung.html\n";
