<?php

namespace App\Modules\Nen\Support;

use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Doc trang dau cua tep .xlsx thanh chuoi, giu nguyen so dong (ke ca dong trong) de bao loi.
 */
class DocTepXlsx
{
    /**
     * @param  int  $toiDaDong  doc du qua muc nay (gap doi) thi dung, de noi goi bao tep qua lon
     * @param  int|null  $cotPhanTram  cot ma o phan tram cua Excel (10% luu la 0.1) duoc doi lai thanh 10
     * @return array<int, array<int, string>> khoa la so dong trong tep
     */
    public static function dong(string $duongDan, int $toiDaDong, ?int $cotPhanTram = null): array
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
                        $o[$i] = self::chu($cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue(), $i === $cotPhanTram);
                    }
                    ksort($o);
                    $dong[$so] = $o === [] ? [] : array_replace(array_fill(0, array_key_last($o) + 1, ''), $o);

                    if (count($dong) > $toiDaDong * 2) {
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

    private static function chu(mixed $giaTri, bool $phanTram): string
    {
        if ($phanTram && is_float($giaTri) && $giaTri > 0 && $giaTri < 1) {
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
}
