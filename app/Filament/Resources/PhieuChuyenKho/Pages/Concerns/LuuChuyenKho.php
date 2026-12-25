<?php

namespace App\Filament\Resources\PhieuChuyenKho\Pages\Concerns;

use App\Actions\ChuyenKho;
use App\Models\PhieuChuyenKho;
use App\Modules\Nen\Models\User;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Luu nhap qua ChuyenKho, dua loi cua may chu ve dung o tren man hinh.
 */
trait LuuChuyenKho
{
    /** @param array<string, mixed> $data */
    protected function luuPhieu(array $data, ?int $id = null): PhieuChuyenKho
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();
        // getState danh so lai cac dong; giu khoa tren man hinh de loi hien dung dong.
        $data['dong'] = array_combine(array_keys($this->data['dong'] ?? []), array_values($data['dong'] ?? []));

        try {
            return app(ChuyenKho::class)->luu($nguoi, $data, $id);
        } catch (ValidationException $loi) {
            Notification::make()->danger()->title($loi->validator->errors()->first())->send();

            $theoO = [];
            foreach ($loi->errors() as $khoa => $cau) {
                $theoO['data.'.$khoa] = $cau;
            }

            throw ValidationException::withMessages($theoO);
        } catch (AuthorizationException $loi) {
            Notification::make()->danger()->title($loi->getMessage())->send();

            throw new Halt;
        }
    }
}
