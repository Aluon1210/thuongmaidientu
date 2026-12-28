<?php

namespace App\Modules\Kho\Actions;

use App\Actions\NhapTonDauKy;
use App\Models\BienThe;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\DocTepXlsx;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

/**
 * Nhap ton dau ky hang loat tu tep .xlsx cho bien the da co. Con mot dong sai thi khong ghi gi.
 * Ai duoc nhap: theo QuyTacDuyet cua don vi nhan (chu, quan ly bao trum don vi do).
 */
class NhapTonTuTep
{
    public const COT = [
        'ma' => 'Mã hàng hoặc mã vạch',
        'so_luong' => 'Số lượng',
        'gia_von' => 'Giá vốn chưa thuế',
    ];

    public const TOI_DA_DONG = 2000;

    public function __construct(private NhapTonDauKy $tonDauKy, private QuyTacDuyet $quyTac) {}

    /** @return array<int, string> cua hang, kho dang hoat dong ma nguoi nay duoc nhap */
    public function noiNhap(User $nguoi): array
    {
        $query = OrgUnit::query()->whereIn('type', [OrgUnitType::Store, OrgUnitType::Warehouse])->where('is_active', true);

        return $this->quyTac->locDuyetDuoc($query, $nguoi, 'id', [])->orderBy('_lft')->pluck('name', 'id')->all();
    }

    /** Ghi tep mau: trang dau chi co dong tieu de, trang hai huong dan. */
    public function mau(string $duongDan): void
    {
        $viet = new Writer;
        $viet->openToFile($duongDan);
        $viet->getCurrentSheet()->setName('Tồn đầu kỳ');
        $viet->addRow(Row::fromValues(array_values(self::COT)));
        $viet->addNewSheetAndMakeItCurrent()->setName('Hướng dẫn');

        foreach ([
            'Điền ở trang "Tồn đầu kỳ", mỗi dòng một biến thể đã có trên hệ thống. Tối đa '.self::TOI_DA_DONG.' dòng.',
            'Số lượng lớn hơn 0. Dòng không nhập thì xóa đi. Giá vốn là giá một cái, hàng tặng ghi 0.',
            'Số và giá là số nguyên, không gõ dấu chấm hay phẩy.',
            'Định dạng cột mã là "Văn bản" trước khi điền để không mất số 0 ở đầu.',
        ] as $cau) {
            $viet->addRow(Row::fromValues([$cau]));
        }

        $viet->close();
    }

    /**
     * Doc va kiem tep, khong ghi gi.
     *
     * @param  OrgUnit|null  $donVi  null thi chua kiem duoc hang da co ton
     * @return array{dong: array<int, array{ma: string, so_luong: string, gia_von: string, bien_the_id: int|null, ten: string}>, loi: array<int, list<string>>} khoa la so dong trong tep; loi o khoa 0 la loi ca tep
     */
    public function doc(string $duongDan, ?OrgUnit $donVi): array
    {
        $loiTep = fn (string $cau): array => ['dong' => [], 'loi' => [0 => [$cau]]];

        try {
            $tho = DocTepXlsx::dong($duongDan, self::TOI_DA_DONG);
        } catch (Throwable) {
            return $loiTep('Không đọc được tệp. Hãy dùng tệp .xlsx theo mẫu.');
        }

        $tieuDe = array_map(mb_strtolower(...), array_slice($tho[1] ?? [], 0, count(self::COT)));
        if ($tieuDe !== array_map(mb_strtolower(...), array_values(self::COT))) {
            return $loiTep('Dòng đầu không đúng tiêu đề của tệp mẫu. Hãy tải mẫu mới.');
        }
        unset($tho[1]);
        $tho = array_filter($tho, fn (array $o): bool => implode('', $o) !== '');

        if ($tho === []) {
            return $loiTep('Tệp chưa có dòng nào.');
        }
        if (count($tho) > self::TOI_DA_DONG) {
            return $loiTep('Tệp quá '.self::TOI_DA_DONG.' dòng. Hãy chia nhỏ.');
        }

        $ma = array_values(array_unique(array_map(fn (array $o): string => mb_strtolower($o[0] ?? ''), $tho)));
        $bienThe = BienThe::query()->with('sanPham')
            ->whereIn(DB::raw('lower(ma_hang)'), $ma)
            ->orWhereIn(DB::raw('lower(ma_vach)'), $ma)
            ->get();
        $theoMa = [];
        foreach ($bienThe as $mot) {
            foreach (array_filter([$mot->ma_hang, $mot->ma_vach]) as $m) {
                $theoMa[mb_strtolower($m)][$mot->id] = $mot;
            }
        }
        $daCoTon = $donVi === null ? [] : $this->daCoTon($donVi->id, $bienThe->modelKeys());

        $dong = $loi = $trongTep = [];

        foreach ($tho as $so => $o) {
            $d = array_combine(array_keys(self::COT), array_pad(array_slice($o, 0, count(self::COT)), count(self::COT), ''));
            $l = [];
            $khop = array_values($theoMa[mb_strtolower($d['ma'])] ?? []);
            $hang = count($khop) === 1 ? $khop[0] : null;

            if ($d['ma'] === '') {
                $l[] = 'Thiếu mã hàng hoặc mã vạch.';
            } elseif ($khop === []) {
                $l[] = "Không có mặt hàng mã \"{$d['ma']}\".";
            } elseif ($hang === null) {
                $l[] = "Mã \"{$d['ma']}\" khớp nhiều mặt hàng; hãy dùng mã khác của đúng món.";
            } elseif (isset($trongTep[$hang->id])) {
                $l[] = "Trùng mặt hàng với dòng {$trongTep[$hang->id]}.";
            } else {
                $trongTep[$hang->id] = $so;
                if (isset($daCoTon[$hang->id])) {
                    $l[] = 'Mặt hàng đã có tồn hoặc nhập xuất ở nơi này. Dùng phiếu nhập hoặc kiểm kê.';
                }
            }

            if (! ctype_digit($d['so_luong']) || (int) $d['so_luong'] < 1 || (int) $d['so_luong'] > 1_000_000) {
                $l[] = 'Số lượng phải là số nguyên từ 1 đến 1000000.';
            }
            if (! ctype_digit($d['gia_von']) || (int) $d['gia_von'] > 999_999_999_999) {
                $l[] = 'Giá vốn phải là số nguyên từ 0 đến 999999999999 (hàng tặng ghi 0).';
            }

            $dong[$so] = [
                'ma' => $d['ma'], 'so_luong' => $d['so_luong'], 'gia_von' => $d['gia_von'],
                'bien_the_id' => $hang?->id, 'ten' => $hang?->tenDayDu() ?? '',
            ];
            if ($l !== []) {
                $loi[$so] = $l;
            }
        }

        return ['dong' => $dong, 'loi' => $loi];
    }

    /**
     * Doc lai tep, kiem lai va ghi tat ca trong mot giao dich cua NhapTonDauKy.
     *
     * @return int so mat hang da nhap
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function ghi(string $duongDan, OrgUnit $donVi, User $nguoi): int
    {
        if (! $this->quyTac->duocDuyet($nguoi, $donVi)) {
            throw new AuthorizationException('Bạn không được nhập tồn đầu kỳ cho đơn vị này.');
        }
        if (! $donVi->is_active) {
            throw ValidationException::withMessages(['don_vi_id' => 'Đơn vị đã ngừng hoạt động.']);
        }

        ['dong' => $dong, 'loi' => $loi] = $this->doc($duongDan, $donVi);

        if ($loi !== []) {
            $so = array_key_first($loi);

            throw ValidationException::withMessages(['tep' => ($so === 0 ? '' : "Dòng {$so}: ").$loi[$so][0]]);
        }

        $ton = [];
        foreach ($dong as $d) {
            $ton[(int) $d['bien_the_id']] = ['so_luong' => (int) $d['so_luong'], 'gia_von' => (int) $d['gia_von']];
        }
        // NhapTonDauKy khoa ton roi kiem lai so kho, nen hai nguoi cung nhap chi mot nguoi ghi duoc.
        $this->tonDauKy->handle($donVi, $ton, $nguoi, 'Tồn đầu kỳ (nhập từ tệp)');

        return count($ton);
    }

    /**
     * @param  array<int, int|string>  $bienThe
     * @return array<int, true> khoa la id bien the da co nhap xuat hoac ton khac 0 o don vi
     */
    private function daCoTon(int $donVi, array $bienThe): array
    {
        $id = DB::table('bien_dong_kho')->where('don_vi_id', $donVi)->whereIn('bien_the_id', $bienThe)->pluck('bien_the_id')
            ->merge(DB::table('ton_kho')->where('don_vi_id', $donVi)->whereIn('bien_the_id', $bienThe)->where('so_luong', '!=', 0)->pluck('bien_the_id'));

        return array_fill_keys($id->map(intval(...))->all(), true);
    }
}
