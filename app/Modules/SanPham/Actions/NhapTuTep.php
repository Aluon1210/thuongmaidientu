<?php

namespace App\Modules\SanPham\Actions;

use App\Actions\NhapTonDauKy;
use App\Models\BienThe;
use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

/**
 * Nhap san pham va ton dau ky tu tep .xlsx: moi dong la mot bien the, cac dong cung nhom va ten la mot san pham.
 * Con mot dong sai thi khong ghi gi. Gioi han gia tri chep theo SanPhamForm.
 */
class NhapTuTep
{
    public const COT = [
        'nhom' => 'Nhóm hàng',
        'ten' => 'Tên sản phẩm',
        'ten_tt1' => 'Tên thuộc tính 1',
        'tt1' => 'Giá trị thuộc tính 1',
        'ten_tt2' => 'Tên thuộc tính 2',
        'tt2' => 'Giá trị thuộc tính 2',
        'ma_hang' => 'Mã hàng',
        'ma_vach' => 'Mã vạch',
        'gia_ban' => 'Giá bán',
        'thue_suat' => 'Thuế suất',
        'bao_hanh' => 'Số tháng bảo hành',
        'so_luong' => 'Số lượng tồn',
        'gia_von' => 'Giá vốn chưa thuế',
    ];

    public const TOI_DA_DONG = 2000;

    public function __construct(private NhapTonDauKy $tonDauKy) {}

    /** Ghi tep mau: trang dau chi co dong tieu de, trang hai huong dan. */
    public function mau(string $duongDan): void
    {
        $viet = new Writer;
        $viet->openToFile($duongDan);
        $viet->getCurrentSheet()->setName('Sản phẩm');
        $viet->addRow(Row::fromValues(array_values(self::COT)));
        $viet->addNewSheetAndMakeItCurrent()->setName('Hướng dẫn');

        foreach ([
            'Điền ở trang "Sản phẩm", mỗi dòng một biến thể. Tối đa '.self::TOI_DA_DONG.' dòng.',
            'Các dòng cùng nhóm hàng và tên là một sản phẩm: thuế suất, bảo hành, tên thuộc tính phải giống nhau.',
            'Bắt buộc: tên sản phẩm, mã hàng, giá bán, thuế suất. Số lượng tồn lớn hơn 0 thì phải có giá vốn.',
            'Nhóm hàng phải có sẵn trong hệ thống; ghi "Tên" hoặc "Nhóm cha › Nhóm con".',
            'Thuế suất: '.implode(', ', array_keys(SanPham::THUE_SUAT)).'.',
            'Giá và số lượng là số nguyên, không gõ dấu chấm hay phẩy.',
            'Định dạng cột mã hàng, mã vạch là "Văn bản" trước khi điền để không mất số 0 ở đầu.',
        ] as $cau) {
            $viet->addRow(Row::fromValues([$cau]));
        }

        $viet->close();
    }

    /**
     * Doc va kiem tep, khong ghi gi.
     *
     * @return array{dong: array<int, array<string, mixed>>, loi: array<int, list<string>>} khoa la so dong trong tep; loi o khoa 0 la loi ca tep
     */
    public function doc(string $duongDan): array
    {
        try {
            $tho = $this->docTho($duongDan);
        } catch (Throwable) {
            return ['dong' => [], 'loi' => [0 => ['Không đọc được tệp. Hãy dùng tệp .xlsx theo mẫu.']]];
        }

        $tieuDe = array_map(mb_strtolower(...), array_slice($tho[1] ?? [], 0, count(self::COT)));
        if ($tieuDe !== array_map(mb_strtolower(...), array_values(self::COT))) {
            return ['dong' => [], 'loi' => [0 => ['Dòng đầu không đúng tiêu đề của tệp mẫu. Hãy tải mẫu mới.']]];
        }
        unset($tho[1]);
        $tho = array_filter($tho, fn (array $o): bool => implode('', $o) !== '');

        if ($tho === []) {
            return ['dong' => [], 'loi' => [0 => ['Tệp chưa có dòng nào.']]];
        }
        if (count($tho) > self::TOI_DA_DONG) {
            return ['dong' => [], 'loi' => [0 => ['Tệp quá '.self::TOI_DA_DONG.' dòng. Hãy chia nhỏ.']]];
        }

        $nhom = $this->nhomHang();
        $maCo = $this->daCo('ma_hang', $tho, 6);
        $vachCo = $this->daCo('ma_vach', $tho, 7);
        $dong = $loi = $sanPham = $trongTep = [];

        foreach ($tho as $so => $o) {
            $d = array_combine(array_keys(self::COT), array_pad(array_slice($o, 0, count(self::COT)), count(self::COT), ''));
            $l = [];

            foreach (['ten' => 255, 'ma_hang' => 50, 'ma_vach' => 50, 'ten_tt1' => 50, 'tt1' => 50, 'ten_tt2' => 50, 'tt2' => 50] as $cot => $dai) {
                if (mb_strlen($d[$cot]) > $dai) {
                    $l[] = self::COT[$cot]." dài quá {$dai} ký tự.";
                }
            }
            foreach (['ten', 'ma_hang', 'gia_ban', 'thue_suat'] as $cot) {
                if ($d[$cot] === '') {
                    $l[] = 'Thiếu '.mb_strtolower(self::COT[$cot]).'.';
                }
            }
            foreach ([1, 2] as $i) {
                if (($d["ten_tt{$i}"] === '') !== ($d["tt{$i}"] === '')) {
                    $l[] = "Thuộc tính {$i} cần cả tên và giá trị, hoặc để trống cả hai.";
                }
            }
            if ($d['ten_tt1'] === '' && $d['ten_tt2'] !== '') {
                $l[] = 'Có thuộc tính 2 thì phải có thuộc tính 1.';
            }

            foreach (['gia_ban' => 999_999_999_999, 'bao_hanh' => 600, 'so_luong' => 1_000_000, 'gia_von' => 999_999_999_999] as $cot => $toiDa) {
                if ($d[$cot] !== '' && (! ctype_digit($d[$cot]) || (int) $d[$cot] > $toiDa)) {
                    $l[] = self::COT[$cot]." phải là số nguyên từ 0 đến {$toiDa}.";
                }
            }
            if ((int) $d['so_luong'] > 0 && $d['gia_von'] === '') {
                $l[] = 'Có số lượng tồn thì phải có giá vốn (hàng tặng ghi 0).';
            }

            $d['thue_suat'] = mb_strtoupper(rtrim($d['thue_suat'], '%'));
            if ($d['thue_suat'] !== '' && ! array_key_exists($d['thue_suat'], SanPham::THUE_SUAT)) {
                $l[] = 'Thuế suất phải là một trong: '.implode(', ', array_keys(SanPham::THUE_SUAT)).'.';
            }

            $nhomId = null;
            if ($d['nhom'] !== '') {
                $khop = $nhom[$this->chuan($d['nhom'])] ?? [];
                if (count($khop) === 1) {
                    $nhomId = $khop[0];
                } else {
                    $l[] = $khop === [] ? "Không có nhóm hàng \"{$d['nhom']}\"." : "Có nhiều nhóm hàng tên \"{$d['nhom']}\"; hãy ghi \"Nhóm cha › Nhóm con\".";
                }
            }

            foreach (['ma_hang' => $maCo, 'ma_vach' => $vachCo] as $cot => $coSan) {
                $ma = mb_strtolower($d[$cot]);
                if ($ma === '') {
                    continue;
                }
                if (isset($coSan[$ma])) {
                    $l[] = self::COT[$cot]." \"{$d[$cot]}\" đã có trong hệ thống.";
                } elseif (isset($trongTep[$cot][$ma])) {
                    $l[] = self::COT[$cot]." \"{$d[$cot]}\" trùng với dòng {$trongTep[$cot][$ma]}.";
                } else {
                    $trongTep[$cot][$ma] = $so;
                }
            }

            $khoaSp = ($nhomId ?? $this->chuan($d['nhom'])).'|'.$this->chuan($d['ten']);
            if ($d['ten'] !== '') {
                $dau = $sanPham[$khoaSp] ??= ['so' => $so, 'dong' => $d, 'to_hop' => []];
                foreach (['thue_suat', 'bao_hanh', 'ten_tt1', 'ten_tt2'] as $cot) {
                    if ($this->chuan($dau['dong'][$cot]) !== $this->chuan($d[$cot])) {
                        $l[] = self::COT[$cot]." khác dòng {$dau['so']} của cùng sản phẩm.";
                    }
                }
                $toHop = $this->chuan($d['tt1']).'|'.$this->chuan($d['tt2']);
                if (isset($dau['to_hop'][$toHop])) {
                    $l[] = "Trùng sản phẩm và giá trị thuộc tính với dòng {$dau['to_hop'][$toHop]}.";
                }
                $sanPham[$khoaSp]['to_hop'][$toHop] ??= $so;
            }

            $dong[$so] = $d + ['nhom_hang_id' => $nhomId, 'khoa_sp' => $khoaSp];
            if ($l !== []) {
                $loi[$so] = $l;
            }
        }

        return ['dong' => $dong, 'loi' => $loi];
    }

    /**
     * Doc lai tep, kiem lai va ghi tat ca trong mot giao dich.
     *
     * @return int so san pham da them
     */
    public function ghi(string $duongDan, ?OrgUnit $donVi, User $nguoi): int
    {
        Gate::forUser($nguoi)->authorize('create', SanPham::class);

        try {
            return DB::transaction(function () use ($duongDan, $donVi, $nguoi): int {
                ['dong' => $dong, 'loi' => $loi] = $this->doc($duongDan);

                if ($loi !== []) {
                    $so = array_key_first($loi);

                    throw ValidationException::withMessages(['tep' => ($so === 0 ? '' : "Dòng {$so}: ").$loi[$so][0]]);
                }

                if (collect($dong)->contains(fn (array $d): bool => (int) $d['so_luong'] > 0)) {
                    Gate::forUser($nguoi)->authorize('nhapTonDauKy', SanPham::class);
                    if ($donVi === null || ! $donVi->is_active) {
                        throw ValidationException::withMessages(['don_vi_id' => 'Chọn cửa hàng hoặc kho đang hoạt động để nhập tồn.']);
                    }
                }

                $ton = [];
                $nhomDong = collect($dong)->groupBy('khoa_sp');

                foreach ($nhomDong as $cacDong) {
                    $d = $cacDong->first();
                    $sanPham = SanPham::query()->create([
                        'nhom_hang_id' => $d['nhom_hang_id'],
                        'ten' => $d['ten'],
                        'duong_dan' => $this->duongDanTrong($d['ten']),
                        'ten_thuoc_tinh_1' => $d['ten_tt1'] ?: null,
                        'ten_thuoc_tinh_2' => $d['ten_tt2'] ?: null,
                        'thue_suat' => $d['thue_suat'],
                        'so_thang_bao_hanh' => (int) $d['bao_hanh'],
                    ]);

                    foreach ($cacDong as $d) {
                        $bienThe = $sanPham->bienThe()->create([
                            'ma_hang' => $d['ma_hang'],
                            'ma_vach' => $d['ma_vach'] ?: null,
                            'thuoc_tinh_1' => $d['tt1'] ?: null,
                            'thuoc_tinh_2' => $d['tt2'] ?: null,
                            'gia_ban' => (int) $d['gia_ban'],
                        ]);
                        if ((int) $d['so_luong'] > 0) {
                            $ton[$bienThe->id] = ['so_luong' => (int) $d['so_luong'], 'gia_von' => (int) $d['gia_von']];
                        }
                    }
                }

                if ($ton !== [] && $donVi !== null) {
                    $this->tonDauKy->handle($donVi, $ton, $nguoi, 'Tồn đầu kỳ (nhập từ tệp)');
                }

                return $nhomDong->count();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['tep' => 'Có mã hàng, mã vạch hoặc đường dẫn vừa được người khác dùng. Hãy tải tệp lên lại.']);
        }
    }

    /** @return array<int, array<int, string>> khoa la so dong trong tep */
    private function docTho(string $duongDan): array
    {
        $tuyChon = new Options;
        $tuyChon->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $doc = new Reader($tuyChon);
        $doc->open($duongDan);
        $dong = [];

        try {
            foreach ($doc->getSheetIterator() as $trang) {
                foreach ($trang->getRowIterator() as $so => $hang) {
                    $o = [];
                    foreach ($hang->getCells() as $i => $cell) {
                        $o[$i] = $this->chu($cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue(), $i);
                    }
                    ksort($o);
                    $dong[$so] = $o === [] ? [] : array_replace(array_fill(0, array_key_last($o) + 1, ''), $o);

                    // Chan tep qua lon: du de doc() bao loi.
                    if (count($dong) > self::TOI_DA_DONG * 2) {
                        break;
                    }
                }

                break;
            }
        } finally {
            $doc->close();
        }

        return $dong;
    }

    private function chu(mixed $giaTri, int $cot): string
    {
        // O phan tram cua Excel: 10% luu la 0.1.
        if (is_float($giaTri) && $giaTri > 0 && $giaTri < 1 && $cot === array_search('thue_suat', array_keys(self::COT), true)) {
            $giaTri = round($giaTri * 100, 4);
        }

        return match (true) {
            is_float($giaTri) && floor($giaTri) === $giaTri => number_format($giaTri, 0, '', ''),
            is_scalar($giaTri) => trim((string) $giaTri),
            $giaTri === null => '',
            // Ngay thang: de nguyen thanh chu sai cho kiem tra bat.
            default => '?',
        };
    }

    private function chuan(string $chu): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $chu)));
    }

    /** @return array<string, list<int>> ten va "cha › con" da chuan hoa => cac id khop */
    private function nhomHang(): array
    {
        $khoa = [];

        foreach (NhomHang::query()->with('cha')->get() as $nhom) {
            $khoa[$this->chuan($nhom->ten)][] = $nhom->id;
            if ($nhom->cha) {
                $khoa[$this->chuan($nhom->cha->ten.' › '.$nhom->ten)][] = $nhom->id;
            }
        }

        return $khoa;
    }

    /**
     * @param  array<int, array<int, string>>  $tho
     * @return array<string, string> ma (chu thuong) da co trong co so du lieu
     */
    private function daCo(string $cot, array $tho, int $viTri): array
    {
        $ma = array_values(array_unique(array_filter(array_map(fn (array $o): string => mb_strtolower($o[$viTri] ?? ''), $tho), fn (string $m): bool => $m !== '')));

        return BienThe::query()->whereIn(DB::raw($cot === 'ma_vach' ? 'lower(ma_vach)' : 'lower(ma_hang)'), $ma)->pluck($cot)
            ->mapWithKeys(fn (string $m): array => [mb_strtolower($m) => $m])->all();
    }

    private function duongDanTrong(string $ten): string
    {
        $goc = rtrim(Str::limit(Str::slug($ten), 240, ''), '-') ?: 'san-pham';

        for ($thu = $goc, $so = 2; SanPham::query()->where('duong_dan', $thu)->exists(); $so++) {
            $thu = $goc.'-'.$so;
        }

        return $thu;
    }
}
