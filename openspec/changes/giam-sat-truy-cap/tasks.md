## 1. Chuẩn bị
- [ ] 1.1 Ghi nhận xác nhận ở bước 6 và kiểm tra nguồn IP, danh sách bảo vệ, cách tắt khẩn cấp.
- [ ] 1.2 Tạo hai bảng, kiểm thử ràng buộc, dọn theo lô và quay lui.

## 2. Nghiệp vụ
- [ ] 2.1 Kiểm thử ghi một lần, lỗi 404 và 500, dữ liệu nhạy cảm, lỗi ghi, hiệu năng và ngoại lệ sức khỏe.
- [ ] 2.2 Kiểm thử chặn, gỡ, hết hạn, thao tác đồng thời, IP được bảo vệ, IPv6 và nguồn IP qua máy chủ trung gian.
- [ ] 2.3 Kiểm tra tổng hợp, phân trang, mốc thời gian và quyền khi gọi trực tiếp.

## 3. Giao diện và nghiệm thu
- [ ] 3.1 Tạo trang và kiểm tra luồng lọc → xem IP → chặn → gỡ bằng bàn phím trên màn hình rộng và hẹp, gồm trạng thái rỗng, lỗi và gửi lặp.
- [ ] 3.2 Kiểm tra bằng chủ, nhân viên và khách trên hai IP. Chạy kiểm thử mới cùng `SecurityTest`, `DashboardTest`, `TongQuanTest`, `OrgScopeTest`, `composer ci:check` và `npm run build` nếu đổi tài nguyên giao diện.
- [ ] 3.3 Ghi kết quả, cập nhật tài liệu nghiệp vụ, dữ liệu, vận hành và phục hồi. Lưu trữ hồ sơ rồi chạy `openspec validate --all --strict`.
