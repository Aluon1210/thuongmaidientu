## 1. Chốt thiết kế

- [ ] 1.1 Chủ trả lời 5 câu hỏi trong `design.md`, cập nhật đặc tả và thiết kế theo câu trả lời
- [ ] 1.2 Ghi người duyệt và ngày duyệt vào mục Phê duyệt

## 2. Dữ liệu và quyền

- [ ] 2.1 Tệp tạo bảng `cham_cong` với các khóa ngoại và chỉ mục như thiết kế; khai bảng trong `app/Modules/Nen/README.md`
- [ ] 2.2 Mô hình `ChamCong` và quy tắc phân quyền viết tay trong `Nen`; thêm quyền `ChamCong:Sua` vào `RoleSeeder` cho Quản lý
- [ ] 2.3 Kiểm thử `DatabaseSchemaTest` và `RanhGioiPhanHeTest` đạt

## 3. Nghiệp vụ

- [ ] 3.1 `ChamCong::vao`, `ChamCong::ra` có khóa dòng `users`; kiểm thử: vào rồi tan, vào hai lần, hai yêu cầu cùng lúc, không có phân công, tài khoản bị khóa
- [ ] 3.2 `ChamCong::sua` có lý do, `ra > vao` và nhật ký; kiểm thử: đúng phạm vi, ngoài phạm vi, nhân viên tự sửa
- [ ] 3.3 `BangCong::thang`: tổng giờ, tổng ngày, lượt qua nửa đêm, lượt chưa tan; kiểm thử theo giờ Việt Nam

## 4. Giao diện

- [ ] 4.1 Nút "Vào làm" và "Tan làm" trong khối "Công việc của tôi" ở `/tai-khoan`, khóa nút khi gửi, báo lỗi dưới nút
- [ ] 4.2 Trang `/tai-khoan/cham-cong` chọn tháng, chỉ hiện công của chính mình, có dòng báo khi tháng trống
- [ ] 4.3 Trang `/admin/bang-cong` cho quản lý, kèm hộp thoại "Sửa giờ"
- [ ] 4.4 `npm run build` nếu đổi CSS

## 5. Nghiệm thu qua điểm vào thật

- [ ] 5.1 Trên điện thoại (375 px), thu ngân A01 vào rồi tan làm ở `/tai-khoan`, xem bảng công thấy đúng một dòng và đúng số giờ
- [ ] 5.2 Quản lý A01 sửa giờ về cho lượt quên tan làm; quản lý A01 mở thẳng lượt của nhân viên B02 thì nhận lỗi 403
- [ ] 5.3 `composer ci:check` đạt; cập nhật `docs/nghiep-vu.md` và `docs/ca-su-dung.md` phần chấm công
