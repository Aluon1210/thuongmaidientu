## Why

Chủ cho biết ngày 30/12/2026 rằng hệ thống chạy ở hai nước, Việt Nam và Lào. Mã hiện tại chỉ tính cho Việt Nam: giá và mọi số tiền tính bằng đồng (`bien_the.gia_ban`, "một giá chung"), số điện thoại chỉ nhận dạng Việt Nam (`SoDienThoai::DANG`), bảng tổng quan cộng tiền của mọi cửa hàng, hóa đơn điện tử và SePay theo quy định Việt Nam. Cửa hàng, kho và nhân viên ở Lào vì vậy chưa quản lý được riêng, và tiền kíp sẽ bị cộng lẫn với tiền đồng.

## What Changes

**Tác nhân.** Chủ doanh nghiệp xem từng nước. Giám đốc nước (người được phân công ở đơn vị quốc gia) quản lý mọi chuỗi, cửa hàng, kho và nhân viên trong nước mình. Nhân viên cửa hàng và kho làm việc như hiện nay, với tiền và giá của nước mình. Khách trên trang web chọn nước để mua.

**Phạm vi (theo thứ tự làm):**

1. **Đơn vị quốc gia.** Thêm loại đơn vị "Quốc gia" ngay dưới doanh nghiệp. Chuỗi, vùng, tỉnh, cửa hàng và kho đều thuộc đúng một nước. Mỗi nước có mã (`VN`, `LA`), tiền tệ (VND, LAK) và đầu số điện thoại (+84, +856). Đơn vị đã có được đưa vào nước Việt Nam. Giới hạn quyền dùng lại cây đơn vị hiện có: giám đốc nước chỉ thấy đơn vị trong nước, mở thẳng đơn vị nước khác thì bị từ chối. Không cho chuyển một đơn vị sang nước khác.
2. **Tiền theo nước.** Mọi số tiền mang tiền tệ của nước nơi lập chứng từ, hiện kèm ký hiệu (₫, ₭). Bảng tổng quan, xếp hạng cửa hàng và báo cáo tính riêng từng nước, không bao giờ cộng lẫn hai đồng tiền. Không quy đổi tỷ giá.
3. **Giá bán theo nước.** **BREAKING:** bỏ quy tắc "một giá chung" và cột `bien_the.gia_ban`. Mỗi biến thể có một giá ở mỗi nước đang bán. Trong một nước vẫn là một giá chung cho mọi chuỗi và cửa hàng.
4. **Số điện thoại nhiều nước.** Nhận và kiểm tra số Việt Nam và số Lào. Số Việt Nam lưu như hiện nay. Số nước khác lưu kèm đầu số quốc tế để không lẫn với số Việt Nam. Khi hiện thì dùng dạng quen dùng trong nước.
5. **Trang bán hàng theo nước.** Khách chọn nước. Trang hiện giá bằng tiền của nước đó, chỉ cửa hàng và hàng còn ở nước đó, và có tiếng Lào (bản dịch tay, vì LibreTranslate không có tiếng Lào).
6. **Mô-đun theo nước.** Hóa đơn điện tử và đối soát chuyển khoản SePay chỉ chạy cho đơn vị ở Việt Nam. Cửa hàng ở Lào thu tiền mặt cho tới khi có quy định thật.
7. **Kho và tra cứu trong một nước.** Không cho chuyển kho giữa hai nước. Tra cứu còn hàng chỉ hiện cửa hàng cùng nước.

**Không làm trong thay đổi này:** hóa đơn và thuế của Lào; cách thu tiền không dùng tiền mặt ở Lào; quy đổi tỷ giá; xuất nhập khẩu hàng giữa hai nước; đặt máy chủ ở Lào. Các việc này chờ dữ kiện của chủ (xem câu hỏi còn mở trong `design.md`).

**Tiêu chí nghiệm thu:**

- Giám đốc nước Lào chỉ thấy và mở được đơn vị, nhân viên, tồn, đơn và báo cáo ở Lào. Mở đường dẫn của một cửa hàng ở Việt Nam thì bị từ chối.
- Cùng một biến thể có giá bằng đồng ở Việt Nam và giá bằng kíp ở Lào. Quầy và trang web mỗi nước đọc đúng giá của nước mình.
- Bảng tổng quan của chủ không có ô nào cộng đồng với kíp.
- Đăng ký khách bằng số +856 20 xxxx xxxx được, số Việt Nam cũ vẫn dùng như trước.
- Lập phiếu chuyển kho từ kho Việt Nam sang kho Lào bị từ chối ở phía máy chủ.
- Toàn bộ kiểm thử hiện có vẫn đạt sau khi dữ liệu cũ được đưa vào nước Việt Nam.

**Luồng giao diện chịu tác động:**

- Trang quản trị: biểu mẫu đơn vị (thêm loại Quốc gia, chọn đơn vị cha theo nước), biểu mẫu sản phẩm (giá theo nước), bảng tổng quan và báo cáo (chọn nước), quầy bán hàng, chuyển kho, tra cứu còn hàng.
- Trang bán hàng: bộ chọn nước đặt cạnh bộ chọn ngôn ngữ ở đầu trang, trang chủ, danh mục, chi tiết sản phẩm, giỏ hàng và đặt hàng.

## Capabilities

### New Capabilities

- `quoc-gia`: đơn vị quốc gia trong cây tổ chức, thông số của mỗi nước, phạm vi theo nước, khóa nước của đơn vị và mô-đun chỉ bật cho một nước.
- `tien-te`: tiền tệ của chứng từ suy từ nước, hiện kèm ký hiệu, không cộng lẫn tiền tệ ở mọi chỗ tính tổng.
- `so-dien-thoai`: nhận, kiểm tra, lưu và hiện số điện thoại theo nước.
- `trang-web-theo-nuoc`: khách chọn nước trên trang bán hàng, kèm giá, cửa hàng, tồn và ngôn ngữ của nước đó.

### Modified Capabilities

- `danh-muc-san-pham`: bỏ "Một giá bán chung", thay bằng giá bán theo nước.
- `bang-tong-quan`: số liệu tiền tính trong một nước, chủ chọn nước để xem.
- `chuyen-kho`: không chuyển kho giữa hai nước.
- `tra-cuu-con-hang`: chỉ hiện cửa hàng cùng nước với người tra.
- `quan-ly-tinh`: tỉnh thuộc một nước, cửa hàng chỉ gắn với tỉnh cùng nước.

## Impact

- **Cơ sở dữ liệu:** `org_units` thêm loại `country`, cột `quoc_gia_id` và `ma_quoc_gia`. Bảng mới `gia_ban_theo_nuoc`, bỏ cột `bien_the.gia_ban`. Các cột số điện thoại giữ nguyên cấu trúc, số nước khác lưu kèm đầu số. Sửa thẳng tệp tạo bảng và dữ liệu mẫu, vì máy chủ thật chưa chạy.
- **Mã:** `OrgUnitType`, `OrgUnit` (`queryWithin`, `baoTrum`), `OrgUnitForm`, `SoDienThoai`, `TienIch::tien`, 21 tệp đọc `gia_ban`, các lớp báo cáo (`BaoCaoBanHang`, `SoLieuTongQuan`, xếp hạng cửa hàng), `ChuyenKho`, tra cứu còn hàng, `DanhMucWeb` và trang bán hàng, cấu hình ngôn ngữ (`config/ngon-ngu.php`, thêm `lang/giao-dien/lo.json`), mô-đun `HoaDonVanHanh` và `ThanhToan`.
- **Tệp cấu hình mới:** `config/quoc-gia.php` chứa thông số của mỗi nước.
- **Tài liệu:** `docs/nghiep-vu.md` (cơ cấu tổ chức, giá, tiền), `docs/co-so-du-lieu.md`.
- **Kiểm thử:** `OrgScopeTest` và các kiểm thử giới hạn quyền, giá, báo cáo, chuyển kho, số điện thoại. Thêm kiểm thử cho hai nước.
- Không thêm thư viện.
