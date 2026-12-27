## Khảo sát và tái sử dụng

`CaLamViec::duKien` là nơi duy nhất tính tiền trong két (đóng ca, màn hình ca); thêm phiếu vào đó. Dùng lại `QuyTacDuyet` (chỉ gọi; `duyetPhieu` đòi cột `nguoi_tao_id` nên không dùng), khóa dòng ca như `caDeBan`, bảng Filament `->records()` + `stackedOnMobile()` như trang Chờ duyệt, `openspout` sẵn có để xuất Excel. `codegraph` không kết nối được nên dò bằng tìm văn bản.

## Quyết định

- Người lập chọn **ca đang mở** của cửa hàng (quản lý không cần tự mở ca). Phiếu chỉ duyệt được khi ca đó còn mở, để số đã chốt lúc đóng ca không đổi.
- Chống bấm hai lần: cột `ma_lap` không trùng, sinh khi mở biểu mẫu.
- Tồn quỹ tính theo két của từng thu ngân: tồn đầu = tiền trong két lúc bắt đầu kỳ (tiền đầu ca của ca đầu trong kỳ); ca sau của cùng người có tiền đầu ca khác số ca trước phải còn thì ra một dòng điều chỉnh. Hai người bàn giao cùng một két trong ngày sẽ bị tính hai lần (hệ thống đang coi mỗi người một két).
- "Quản lý vùng duyệt" = đúng `QuyTacDuyet`: người có quyền duyệt bao trùm cửa hàng, không tự duyệt phiếu mình lập (trừ chủ). Chủ lập thì không phải chờ.
- Ngưỡng chỉ áp cho phiếu chi, không áp cho nộp về công ty.

## Quyền và trạng thái

Danh sách cửa hàng lấy từ `OrgUnit::queryVisibleTo`; cửa hàng lạ bị 403. `lap` kiểm quyền `Lap:PhieuThuChi` và phạm vi của ca; `duyet` kiểm `QuyTacDuyet`. Không có ca mở: báo "mở ca trước". Kỳ không có ca: bảng rỗng. Lỗi nhập giữ biểu mẫu mở.

## Phê duyệt

Chủ nhắn ở phiên điều phối ngày 27/12/2026: "tự động cho tôi , không cần tôi duyệt".
