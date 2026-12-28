## Quyết định

- Một cột JSON `nguoi_dem` trên `phieu_kiem_ke`. Không chọn `nguoi_dem_id` trên dòng phiếu vì người sau cộng vào cùng dòng sẽ ghi đè người trước. Không chọn bảng mới vì chỉ cần hỏi "người này đã đếm chưa". `bien_dong_kho`, nhật ký và thông báo không ghi việc đếm.
- Ghi trong cùng giao dịch ghi số đếm, dưới khóa dòng phiếu. Bỏ đếm, từ chối phiếu không xóa tên.
- `nguoi_sua_id` vẫn được xét, nên phiếu đang chờ từ trước khi có cột không bị nới quyền. Người đếm trước đó trên các phiếu cũ không khôi phục được.

## Cơ sở dữ liệu

Sửa tại chỗ tệp tạo bảng. Cơ sở dữ liệu đang chạy:

```sql
ALTER TABLE phieu_kiem_ke ADD nguoi_dem LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL CHECK (json_valid(nguoi_dem)) AFTER nguoi_sua_id;
```

Phục hồi: `ALTER TABLE phieu_kiem_ke DROP COLUMN nguoi_dem;`. Chạy câu `ALTER` trước khi đưa mã mới vào dùng.
