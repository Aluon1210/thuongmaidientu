<?php

namespace App\Modules\NoiDung\Filament\Resources\DanhGia;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

/**
 * Nut tren dong gui kem trang thai luc ve bang. Filament doc lai ban ghi moi lan bam nen neu khong gui kem
 * thi khong biet nguoi bam dang thay gi, "Tu choi" se de len luot duyet cua nguoi khac.
 */
class NutDuyet extends Action
{
    public function getInvokedArguments(): ?array
    {
        $banGhi = $this->getRecord(withDefault: false);

        return $banGhi instanceof Model ? ['thay' => $banGhi->getAttribute('trang_thai')] : parent::getInvokedArguments();
    }
}
