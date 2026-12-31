<?php

namespace App\Modules\Nen\Support;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DichTuDong
{
    /** @return array<string, array{ten: string, nhan: string, ma_dich: string, dich_may?: bool}> */
    public function cauHinh(): array
    {
        return config('ngon-ngu.ngon_ngu');
    }

    /**
     * Bang dich chu giao dien cua mot ngon ngu; null khi ma la, la tieng Viet hoac chua co tep.
     *
     * @return array{noi_dung: string, bang: array<string, string>}|null
     */
    public function bang(string $ma): ?array
    {
        if ($ma === 'vi' || ! array_key_exists($ma, $this->cauHinh())) {
            return null;
        }
        $tep = config('ngon-ngu.thu_muc_bang').DIRECTORY_SEPARATOR.$ma.'.json';
        if (! is_file($tep)) {
            return null;
        }
        $noiDung = (string) file_get_contents($tep);
        $bang = json_decode($noiDung, true, 2, JSON_THROW_ON_ERROR);
        if (! is_array($bang) || ($bang !== [] && array_is_list($bang))) {
            throw new RuntimeException("Bang dich {$ma}.json phai la doi tuong chu tieng Viet -> ban dich.");
        }
        foreach ($bang as $goc => $dich) {
            if (! is_string($goc) || trim($goc) === '' || ! is_string($dich) || trim($dich) === '') {
                throw new RuntimeException("Bang dich {$ma}.json co muc rong hoac khong phai chu.");
            }
        }

        return ['noi_dung' => $noiDung, 'bang' => $bang];
    }

    /** @return array{san_sang: bool, ngon_ngu: list<array{ma: string, ten: string, nhan: string, dich_may: bool}>} */
    public function danhSach(): array
    {
        $cap = [];
        if (config('ngon-ngu.bat')) {
            try {
                $cap = $this->capNgonNgu();
            } catch (HttpException) {
                // Khong dua chi tiet ket noi noi bo ra trinh duyet.
            }
        }

        // Chon duoc khi co bang dich giao dien; thieu dich may chi lam doan dai giu tieng Viet.
        $ketQua = [];
        foreach ($this->cauHinh() as $ma => $ngonNgu) {
            $coBang = $ma !== 'vi' && config('ngon-ngu.bat') && is_file(config('ngon-ngu.thu_muc_bang').DIRECTORY_SEPARATOR.$ma.'.json');
            if ($ma === 'vi' || $coBang) {
                $ketQua[] = ['ma' => $ma, 'ten' => $ngonNgu['ten'], 'nhan' => $ngonNgu['nhan'],
                    'dich_may' => $ma !== 'vi' && $this->choDichMay($ma) && in_array($ngonNgu['ma_dich'], $cap['vi'] ?? [], true)];
            }
        }

        return ['san_sang' => count($ketQua) > 1, 'ngon_ngu' => $ketQua];
    }

    /**
     * @param  list<array{ma: string, noi_dung: string}>  $doan
     * @return list<array{ma: string, noi_dung: string}>
     */
    public function dich(array $doan, string $nguon, string $dich, string $nguCanh): array
    {
        // Ngon ngu chi co bang dich tay: tra ban goc, khong goi may dich.
        if ($nguon === $dich || ! $this->choDichMay($nguon) || ! $this->choDichMay($dich)) {
            return $doan;
        }

        abort_unless(config('ngon-ngu.bat'), 503, 'Chưa thể dịch nội dung. Vui lòng thử lại sau.');
        $cauHinh = $this->cauHinh();
        $maNguon = $cauHinh[$nguon]['ma_dich'];
        $maDich = $cauHinh[$dich]['ma_dich'];
        abort_unless(in_array($maDich, $this->capNgonNgu()[$maNguon] ?? [], true), 422, 'Ngôn ngữ này chưa sẵn sàng.');

        $banDich = [];
        $thieu = [];
        foreach ($doan as $dong) {
            $khoa = $this->khoa($nguon, $dich, $nguCanh, $dong['noi_dung']);
            $daLuu = Cache::get($khoa);
            if (is_string($daLuu)) {
                $banDich[$khoa] = $daLuu;
            } else {
                $thieu[$khoa] = $dong['noi_dung'];
            }
        }

        if ($thieu !== []) {
            $khoaDot = Cache::lock('dich:dot:'.hash('sha256', implode('|', array_keys($thieu))), 30);
            if (! $khoaDot->get()) {
                $this->baoBan();
            }
            try {
                // Kiem tra lai sau khi lay khoa de khong dich trung dot vua xong.
                foreach ($thieu as $khoa => $chu) {
                    $daLuu = Cache::get($khoa);
                    if (is_string($daLuu)) {
                        $banDich[$khoa] = $daLuu;
                        unset($thieu[$khoa]);
                    }
                }
                if ($thieu !== []) {
                    $cho = $this->layCho();
                    try {
                        $ketQua = $this->guiDich(array_values($thieu), $maNguon, $maDich);
                        foreach (array_keys($thieu) as $viTri => $khoa) {
                            $banDich[$khoa] = $ketQua[$viTri];
                            Cache::put($khoa, $ketQua[$viTri], (int) config('ngon-ngu.thoi_gian_dem'));
                        }
                    } finally {
                        $cho->release();
                    }
                }
            } finally {
                $khoaDot->release();
            }
        }

        return array_map(fn (array $dong): array => [
            'ma' => $dong['ma'],
            'noi_dung' => $banDich[$this->khoa($nguon, $dich, $nguCanh, $dong['noi_dung'])],
        ], $doan);
    }

    private function choDichMay(string $ma): bool
    {
        return $this->cauHinh()[$ma]['dich_may'] ?? true;
    }

    /** @return array<string, list<string>> */
    private function capNgonNgu(): array
    {
        $khoa = 'dich:cap:'.hash('sha256', config('ngon-ngu.dia_chi').config('ngon-ngu.phien_ban'));

        return Cache::remember($khoa, 60, function (): array {
            try {
                $phanHoi = $this->ketNoi()->get('/languages');
            } catch (ConnectionException) {
                abort(503, 'Chưa thể kết nối bộ dịch.');
            }
            abort_unless($phanHoi->successful(), 503, 'Bộ dịch chưa sẵn sàng.');
            $duLieu = $phanHoi->json();
            abort_unless(is_array($duLieu) && array_is_list($duLieu), 502, 'Bộ dịch trả về dữ liệu không hợp lệ.');
            $cap = [];
            foreach ($duLieu as $dong) {
                abort_unless(is_array($dong) && is_string($dong['code'] ?? null) && is_array($dong['targets'] ?? null), 502, 'Bộ dịch trả về dữ liệu không hợp lệ.');
                $cap[$dong['code']] = array_values(array_filter($dong['targets'], is_string(...)));
            }

            return $cap;
        });
    }

    /** @param list<string> $chu
     * @return list<string>
     */
    private function guiDich(array $chu, string $nguon, string $dich): array
    {
        try {
            $phanHoi = $this->ketNoi()->post('/translate', [
                'q' => $chu, 'source' => $nguon, 'target' => $dich, 'format' => 'text',
            ]);
        } catch (ConnectionException) {
            abort(503, 'Chưa thể dịch nội dung. Vui lòng thử lại sau.');
        }
        if ($phanHoi->status() === 429) {
            $this->baoBan();
        }
        abort_unless($phanHoi->successful(), 503, 'Bộ dịch chưa sẵn sàng.');
        $ketQua = $phanHoi->json('translatedText');
        abort_unless(is_array($ketQua) && array_is_list($ketQua) && count($ketQua) === count($chu), 502, 'Bản dịch chưa đầy đủ.');
        foreach ($ketQua as $dong) {
            abort_unless(is_string($dong) && trim($dong) !== '' && mb_strlen($dong) <= 10000, 502, 'Bản dịch không hợp lệ.');
        }

        return $ketQua;
    }

    private function ketNoi(): PendingRequest
    {
        $diaChi = (string) config('ngon-ngu.dia_chi');
        $url = parse_url($diaChi);
        $host = is_array($url) ? ($url['host'] ?? '') : '';
        $ip = trim($host, '[]');
        $noiBo = in_array($host, ['localhost', 'libretranslate'], true)
            || (filter_var($ip, FILTER_VALIDATE_IP) && ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE));
        abort_unless(is_array($url) && in_array($url['scheme'] ?? '', ['http', 'https'], true)
            && $noiBo && ! isset($url['user'], $url['pass']) && ! isset($url['query']) && ! isset($url['fragment']), 503, 'Chưa cấu hình bộ dịch nội bộ.');

        return Http::baseUrl(rtrim($diaChi, '/'))->acceptJson()->asJson()
            ->connectTimeout((int) config('ngon-ngu.cho_ket_noi'))
            ->timeout((int) config('ngon-ngu.cho_dich'))
            ->withoutRedirecting();
    }

    private function khoa(string $nguon, string $dich, string $nguCanh, string $chu): string
    {
        return 'dich:chu:'.hash('sha256', json_encode([config('ngon-ngu.phien_ban'), $nguon, $dich, $nguCanh, $chu], JSON_THROW_ON_ERROR));
    }

    private function layCho(): Lock
    {
        for ($i = 0; $i < (int) config('ngon-ngu.dong_thoi'); $i++) {
            $cho = Cache::lock('dich:cho:'.$i, 30);
            if ($cho->get()) {
                return $cho;
            }
        }
        $this->baoBan();
    }

    private function baoBan(): never
    {
        throw new HttpException(429, 'Bộ dịch đang bận. Vui lòng thử lại sau.', headers: ['Retry-After' => '5']);
    }
}
