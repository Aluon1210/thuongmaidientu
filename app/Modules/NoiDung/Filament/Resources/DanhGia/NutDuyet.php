<?php

namespace App\Modules\NoiDung\Filament\Resources\DanhGia;

use Filament\Actions\Action;

/**
 * Nut tren dong gui kem trang thai luc ve bang. Filament doc lai ban ghi moi lan bam nen neu khong gui kem
 * thi khong biet nguoi bam dang thay gi, "Tu choi" se de len luot duyet cua nguoi khac.
 */
class NutDuyet extends Action
{
    public function getInvokedArguments(): ?array
    {
        $banGhi = $this->getRecord(withDefault: false);

        return is_object($banGhi) ? ['thay' => $banGhi->trang_thai] : parent::getInvokedArguments();
    }
}
