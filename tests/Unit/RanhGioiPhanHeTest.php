<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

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

    /**
     * Chi GhiKho doi so_luong/gia_von o ton_kho va ghi bien_dong_kho (qua ca DB::table lan model tinh
     * TonKho::/BienDongKho::). Ngoai le duy nhat: ChonSanPham (tao dong so luong 0, dat muc toi thieu).
     * Shortcut: chi bat goi tinh (TonKho::..., khong bat ->save()/->increment() tren bien da co san, vi
     * quet kieu bien can phan tich kieu, qua suc mot kiem thu regex.
     */
    public function test_chi_ghikho_duoc_doi_ton_kho_va_ghi_bien_dong_kho(): void
    {
        $choPhep = ['GhiKho.php', 'ChonSanPham.php'];
        $viPham = [];

        foreach (Finder::create()->files()->name('*.php')->in(dirname(__DIR__, 2).'/app') as $tep) {
            if (in_array($tep->getFilename(), $choPhep, true)) {
                continue;
            }

            foreach ($this->ghiThangTonKhoHayBienDong($tep) as $bang) {
                $viPham[] = "{$tep->getFilename()} ghi thang '{$bang}' (".$tep->getRelativePathname().')';
            }
        }

        $this->assertSame([], $viPham, "Chỉ GhiKho (và ChonSanPham cho tồn ban đầu) được đổi ton_kho/bien_dong_kho:\n".implode("\n", $viPham));
    }

    /** @return list<string> */
    private function ghiThangTonKhoHayBienDong(SplFileInfo $tep): array
    {
        $verb = 'insert|insertGetId|insertOrIgnore|upsert|update|delete|increment|decrement|create|save';
        $noiDung = $tep->getContents();
        $bang = [];

        foreach (['ton_kho', 'bien_dong_kho'] as $ten) {
            if (preg_match("/DB::table\(\\s*['\"]{$ten}['\"]\\s*\)[^;]{0,300}?->\\s*(?:{$verb})\\w*\\s*\(/s", $noiDung)) {
                $bang[] = $ten;
            }
        }
        if (preg_match("/\\bTonKho::[^;]{0,300}?(?:{$verb})\\w*\\s*\(/s", $noiDung)) {
            $bang[] = 'ton_kho (qua model TonKho)';
        }
        if (preg_match("/\\bBienDongKho::[^;]{0,300}?(?:{$verb})\\w*\\s*\(/s", $noiDung)) {
            $bang[] = 'bien_dong_kho (qua model BienDongKho)';
        }

        return $bang;
    }

    /**
     * Lop nghiep vu (Actions, Support, Models, ca o app/ lan trong mo-dun) khong duoc goi nguoc lop
     * man hinh (App\Filament, App\Modules\*\Filament). Chap nhan ba cho co san (the NM-09, ghi o
     * docs/phan-he.md): XuLyDonHang, ChoDuyet, NhacKiemKe goi Resource de lay dia chi trang cho chuong
     * bao; khong them cho moi.
     */
    public function test_nghiep_vu_khong_goi_nguoc_man_hinh(): void
    {
        $choPhep = ['XuLyDonHang.php', 'ChoDuyet.php', 'NhacKiemKe.php'];
        $viPham = [];

        foreach (Finder::create()->files()->name('*.php')->in(dirname(__DIR__, 2).'/app') as $tep) {
            if (in_array($tep->getFilename(), $choPhep, true)) {
                continue;
            }

            $duongDan = str_replace('\\', '/', $tep->getRelativePathname());
            if (! preg_match('#(^|/)(Actions|Support|Models)/#', $duongDan)) {
                continue;
            }

            if (preg_match('/App\\\\Filament\\\\|App\\\\Modules\\\\[A-Za-z]+\\\\Filament\\\\/', $tep->getContents())) {
                $viPham[] = $duongDan;
            }
        }

        $this->assertSame([], $viPham, "Lớp nghiệp vụ không được gọi ngược lớp màn hình:\n".implode("\n", $viPham));
    }
}
