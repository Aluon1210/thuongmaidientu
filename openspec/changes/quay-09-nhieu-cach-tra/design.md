## Decisions

- Khoản tiền mặt gửi lên là số khách đưa; máy chủ ghi phần còn phải trả sau các khoản khác. Thẻ, ví, chuyển khoản vượt số còn lại thì từ chối.
- Đơn phải trả 0đ ghi một dòng tiền mặt 0đ: danh sách đơn trong ca và hủy đơn tìm ca qua `thanh_toan`, tiền két không đổi.
- Tiền trong két = `tien_mat` và `thu_ho` (hằng `GhiThanhToan::TRONG_KET`), dùng cho chốt ca sau này.
