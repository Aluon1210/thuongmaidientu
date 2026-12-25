@AGENTS.md

## Quy trình một thẻ

Áp dụng cho ba phiên làm song song theo thẻ Trello. Thứ tự thẻ và con phụ trách: [docs/phan-cong-the.md](docs/phan-cong-the.md). Hợp đồng giữa phần máy chủ và giao diện: [docs/api-contract.md](docs/api-contract.md).

- **a.** Cập nhật nhánh từ main. Chọn thẻ đầu tiên của mình chưa làm và không bị chặn. Mỗi lúc chỉ 1 thẻ.
- **b.** Đọc toàn bộ mô tả, checklist, bình luận của thẻ, tài liệu và code liên quan.
- **c.** Báo tôi: mục tiêu, việc sẽ làm, việc KHÔNG làm, file sẽ sửa, cách kiểm tra. Chờ tôi đồng ý, rồi kéo thẻ sang cột Đang làm.
- **d.** Thẻ Trello là phiếu việc, không viết thêm tệp `.md` cho thẻ (chủ dặn 25/12/2026). Chỉ tạo change OpenSpec theo mã thẻ, ví dụ `quay-05-in-hoa-don`, khi thẻ đổi cơ sở dữ liệu, quyền hoặc cách tính tiền, tồn, điểm. Nếu đã có thì dùng tiếp.
- **e.** Làm từng mục checklist: code, test, chạy thử, đạt rồi mới sang mục sau.
- **f.** Tự soát: trường hợp lỗi, dữ liệu trống, sai quyền, màn hình điện thoại (nếu có giao diện), code thừa, tiêu chí hoàn thành chung.
- **g.** Chạy toàn bộ test. Chỉ tick mục đã có bằng chứng chạy được.
- **h.** Commit trên nhánh của mình, ghi mã thẻ. Kéo thẻ sang cột Chờ nghiệm thu. Báo cáo rồi DỪNG. Không tự sang thẻ khác, không tự gộp main, không tự kéo thẻ sang Increment.

**CẤM:** làm trước thẻ khác, để TODO hoặc nút giả rồi báo xong, sửa lan ngoài phạm vi, tự quyết thay thẻ QĐ chưa chốt. Phát hiện việc mới thì ghi vào báo cáo.

Trên Trello chỉ được làm với thẻ của mình: tick checklist, bình luận kết quả, và kéo sang Đang làm, Đang vướng (kèm bình luận lý do) hoặc Chờ nghiệm thu. Thẻ cần nhiều con thì để ở Đang làm, con hoàn tất thẻ mới kéo sang Chờ nghiệm thu. Chỉ tôi kéo sang Increment. Không sửa mô tả, hạn, không xóa thẻ. Không mở được Trello thì dừng và báo tôi, không đoán nội dung.
