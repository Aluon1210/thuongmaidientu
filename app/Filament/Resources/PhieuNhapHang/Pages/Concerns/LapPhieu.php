<?php

namespace App\Filament\Resources\PhieuNhapHang\Pages\Concerns;

use App\Actions\NhapHang;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\BienThe;
use App\Models\PhieuNhapHang;
use App\Modules\Nen\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Phan chung cua trang lap va trang sua phieu nhap: quet hoac tim hang va luu qua NhapHang.
 */
trait LapPhieu
{
    /** @var array<int, string> Cac mat hang khop khi go ten. */
    public array $ketQua = [];

    /**
     * May quet go ma roi Enter: khop dung ma vach, roi ma hang; khong khop thi tim theo ten.
     * $luot chi de moi lan quet la mot loi goi rieng (xem quet.blade.php).
     */
    public function quetMa(string $ma, int $luot = 0): void
    {
        $ma = trim($ma);
        $this->ketQua = [];

        if ($ma === '') {
            return;
        }

        $hang = PhieuNhapHangResource::hangDangBan();
        $dung = (clone $hang)->where('ma_vach', $ma)->first() ?? (clone $hang)->where('ma_hang', $ma)->first();

        if ($dung !== null) {
            $this->chonHang($dung->id);

            return;
        }

        $khop = $hang->with('sanPham')
            ->where(fn (Builder $q): Builder => $q
                ->where('ma_hang', 'like', "%{$ma}%")
                ->orWhere('ma_vach', 'like', "%{$ma}%")
                ->orWhereHas('sanPham', fn (Builder $sp): Builder => $sp->where('ten', 'like', "%{$ma}%")))
            ->orderBy('id')
            ->limit(30)
            ->get();

        if ($khop->count() === 1) {
            $this->chonHang($khop->sole()->id);
        } elseif ($khop->isEmpty()) {
            Notification::make()->warning()->title("Không tìm thấy mặt hàng đang bán khớp \"{$ma}\".")->send();
        } else {
            $this->ketQua = $khop->mapWithKeys(fn (BienThe $b): array => [$b->id => PhieuNhapHangResource::tenHang($b)])->all();
        }
    }

    /** Them mot dong; mat hang da co thi tang so luong. */
    public function chonHang(int $bienTheId): void
    {
        $bienThe = PhieuNhapHangResource::hangDangBan()->with('sanPham')->find($bienTheId);
        $this->ketQua = [];
        $this->data['chon'] = null;

        if ($bienThe === null) {
            return;
        }

        foreach ($this->data['dong'] ?? [] as $khoa => $dong) {
            if ((int) ($dong['bien_the_id'] ?? 0) === $bienThe->id) {
                $this->data['dong'][$khoa]['so_luong'] = (int) ($dong['so_luong'] ?? 0) + 1;

                return;
            }
        }

        $this->data['dong'][(string) Str::uuid()] = [
            'bien_the_id' => $bienThe->id,
            'ten' => PhieuNhapHangResource::tenHang($bienThe),
            'so_luong' => 1,
            'gia_nhap' => null,
            'thue_suat' => $bienThe->sanPham?->getAttribute('thue_suat'),
        ];
    }

    /** @param array<string, mixed> $data */
    protected function luuPhieu(array $data, ?int $id = null): PhieuNhapHang
    {
        // getState danh so lai cac dong; giu khoa tren man hinh de loi cua may chu hien dung dong.
        $data['dong'] = array_combine(array_keys($this->data['dong'] ?? []), $data['dong'] ?? []);

        try {
            return app(NhapHang::class)->luu($this->nguoi(), $data, $id);
        } catch (ValidationException $loi) {
            Notification::make()->danger()->title($loi->validator->errors()->first())->send();

            $theoO = [];
            foreach ($loi->errors() as $khoa => $cau) {
                $theoO['data.'.preg_replace('/\.bien_the_id$/', '.ten', $khoa)] = $cau;
            }

            throw ValidationException::withMessages($theoO);
        }
    }

    protected function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
