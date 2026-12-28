<?php

namespace App\Modules\HoaDonVanHanh\Support;

/** Ket qua tra ve tu ben truyen cho moi lan goi gui/tra/thayThe. */
final readonly class KetQuaHoaDon
{
    public function __construct(
        public TrangThaiHoaDon $trangThai,
        public ?string $soHoaDon = null,
        public ?string $maTraCuu = null,
        public ?string $loi = null,
        public ?string $kyHieu = null,
    ) {}

    public static function thanhCong(string $soHoaDon, string $maTraCuu, ?string $kyHieu = null): self
    {
        return new self(TrangThaiHoaDon::ThanhCong, $soHoaDon, $maTraCuu, kyHieu: $kyHieu);
    }

    public static function loiMang(string $thongBao): self
    {
        return new self(TrangThaiHoaDon::LoiMang, loi: $thongBao);
    }

    public static function biTuChoi(string $thongBao): self
    {
        return new self(TrangThaiHoaDon::BiTuChoi, loi: $thongBao);
    }
}
