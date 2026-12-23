# Đề xuất: màn hình duyệt phiếu nhập (KHO-03)

## Why

Phần máy chủ đã chuyển phiếu vượt hạn mức sang chờ duyệt, nhưng chưa có nút duyệt, từ chối. Nút "Hoàn thành" vẫn báo "Đã nhập hàng vào kho" khi kho chưa tăng.

## What Changes

- Trang xem phiếu chờ duyệt có nút "Duyệt" và "Từ chối" (bắt buộc lý do).
- "Hoàn thành" nói đúng kết quả: nhập kho hay chờ duyệt.
- Người lập thấy lý do, người và giờ từ chối.
- Nhãn hạn mức ở Cài đặt ghi rõ tổng gồm thuế.

## Impact

`app/Filament/Resources/PhieuNhapHang/`, `ManageBusinessSettings`, `PhieuNhapManHinhTest`. Không đổi cơ sở dữ liệu, không đổi phần ghi nghiệp vụ. Không làm quyền cho vai trò Quản lý (KHO-05).
