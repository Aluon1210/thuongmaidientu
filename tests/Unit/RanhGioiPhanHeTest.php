<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use SplFileInfo;
use Symfony\Component\Finder\Finder;

/**
 * Moi mo-dun trong app/Modules chi duoc ghi thang (qua DB::table) vao cac bang README cua no khai o
 * dong "Bang duoc ghi"; ghi bang cua mo-dun khac la pham ranh gioi (the NM-09). Khong bat duoc ghi
 * qua Eloquent (vd TonKho::query()->decrement()), chi quet loi goi DB::table(...) truc tiep.
 */
final class RanhGioiPhanHeTest extends TestCase
{
    public function test_moi_mo_dun_chi_ghi_thang_bang_rieng_cua_minh(): void
    {
        $goc = dirname(__DIR__, 2).'/app/Modules';
        $viPham = [];

        foreach (Finder::create()->directories()->depth(0)->in($goc) as $moDun) {
            $tenModun = $moDun->getFilename();
            $duocGhi = $this->bangDuocGhi($moDun->getPathname().'/README.md');

            foreach (Finder::create()->files()->name('*.php')->in($moDun->getPathname()) as $tep) {
                foreach ($this->bangGhiThangTrongTep($tep) as $bang) {
                    if (! in_array($bang, $duocGhi, true)) {
                        $viPham[] = "{$tenModun} ghi thang bang '{$bang}' (".$tep->getRelativePathname().'), README không khai';
                    }
                }
            }
        }

        $this->assertSame([], $viPham, "Có mô-đun ghi thẳng bảng ngoài khai báo README:\n".implode("\n", $viPham));
    }

    /** @return list<string> */
    private function bangDuocGhi(string $duongDanReadme): array
    {
        if (! is_file($duongDanReadme)) {
            return [];
        }

        $noiDung = (string) file_get_contents($duongDanReadme);
        if (! preg_match('/\*\*Bảng được ghi:\*\*\s*(.+)/u', $noiDung, $dong)) {
            return [];
        }

        preg_match_all('/`([a-z_]+)`/', $dong[1], $ten);

        return $ten[1];
    }

    /** @return list<string> */
    private function bangGhiThangTrongTep(SplFileInfo $tep): array
    {
        $cacVerb = 'insert|insertGetId|insertOrIgnore|upsert|update|delete|increment|decrement';
        preg_match_all(
            '/DB::table\(\s*[\'"]([a-z_]+)[\'"]\s*\)[^;]{0,200}?->\s*(?:'.$cacVerb.')\w*\s*\(/s',
            $tep->getContents(),
            $khop,
        );

        return array_values(array_unique($khop[1]));
    }
}
