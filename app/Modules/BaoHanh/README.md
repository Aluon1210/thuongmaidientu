# Mô-đun: Bảo hành

Tiếp nhận máy còn hạn từ chứng từ bán, phân công kỹ thuật viên, xử lý và bàn giao lại cho khách. Không đổi tồn kho, thanh toán hay doanh thu. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `phieu_bao_hanh`.

## Mã

`Actions/XuLyBaoHanh` (mọi thao tác ghi), `Policies/PhieuBaoHanhPolicy`, màn hình `Filament/Resources/PhieuBaoHanhResource` (`/admin/bao-hanh`). `BanTaiQuay\Actions\TraHang` đọc `PhieuBaoHanh` để từ chối trả hàng khi máy còn đang giữ.
