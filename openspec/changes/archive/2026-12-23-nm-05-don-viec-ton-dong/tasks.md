# Danh sách việc

## 1. Phân công

- [x] 1.1 Chặn gán mới và đổi vai trò tại đơn vị đã tắt trong `User::syncAssignments()`
- [x] 1.2 Giữ phân công cũ; biểu mẫu nhân viên ẩn đơn vị đã tắt, trừ nơi đang làm
- [x] 1.3 Kiểm thử cho hai mục trên, qua hàm nghiệp vụ và qua biểu mẫu

## 2. Cây tổ chức

- [x] 2.1 Kiểm thử quy tắc đặt đơn vị trong cây
- [x] 2.2 Bỏ `canHaveChildren`, `allowedChildren`

## 3. Nghiệm thu

- [x] 3.1 Thử trên `khoinghiep-con1.test` theo vai trò chủ, quản lý chuỗi, quản lý cửa hàng ở 375, 768, 1440px
- [x] 3.2 `composer ci:check`, `npm run build`, `openspec validate --all --strict`
- [x] 3.3 Cập nhật `docs/nghiep-vu.md`
