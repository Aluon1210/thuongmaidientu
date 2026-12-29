# Bản đồ phân hệ

**Lập ngày:** 24/12/2026, đối chiếu với mã ở `9de9e00` · **Dùng cùng:** [phiếu việc](phieu-viec.md), [phân công thẻ](phan-cong-the.md), [hợp đồng](api-contract.md)

Phân hệ (tiếng Anh: module) là một nhóm chức năng có dữ liệu riêng và một người phụ trách. Tệp này trả lời: một chức năng nằm ở đâu, bảng nào của ai, và muốn dùng phần của người khác thì gọi vào đâu.

**Trên Trello** công việc chia theo 16 module mà người dùng nhìn thấy (ADMIN · Dashboard, ADMIN · Kho, WEB · Mua hàng…), xem [phiếu việc](phieu-viec.md). Tệp này nói về ranh giới trong mã; một phân hệ có thể ứng với vài module, ví dụ BC gồm ADMIN · Dashboard và ADMIN · Doanh số và hoa hồng.

## 1. Ba luật ranh giới

1. **Ghi bảng của phân hệ khác thì phải gọi cửa vào của phân hệ đó.** Ví dụ: bán hàng muốn trừ tồn thì gọi `GhiKho`, không tự sửa `ton_kho`. Đọc bảng của nhau thì được.
2. **Nghiệp vụ không gọi giao diện.** Lớp trong `app/Actions`, `app/Support`, `app/Models` không dùng lớp trong `app/Filament`, không trả về nút hay màu. Giao diện gọi nghiệp vụ, không ngược lại.
3. **Hàm dùng chung không nằm trong lớp của một phân hệ.** Định dạng tiền, ngày, bỏ dấu, tính khoảng cách để ở phân hệ Nền.

**Thư mục (chủ chốt 25/12/2026):** mã chuyển dần vào `app/Modules/<TenMoDun>`, chín mô-đun theo [bộ ca sử dụng](ca-su-dung.md) và hai mô-đun dùng chung `XacThuc`, `ThanhToan`, xem [hướng dẫn](../app/Modules/README.md). Đã dời: `BanTaiQuay` (QUAY), `KhachHang` (KH). Phân hệ chưa dời thì mã vẫn ở `app/Actions`, `app/Models`, `app/Filament`… DON và WEB sẽ chung mô-đun `DonTrucTuyen`; HD và VH chung `HoaDonVanHanh`. Dời từng mô-đun một, lúc không ai mở nhánh chạm phần đó.

## 2. Sơ đồ

Mũi tên nghĩa là "gọi vào". Không có mũi tên thì không được gọi để ghi.

```mermaid
flowchart TD
    QUAY["QUAY · Bán tại quầy"] --> DON["DON · Đơn hàng"]
    WEB["WEB · Trang web bán hàng"] --> DON
    DON --> KHO["KHO · Kho và nhà cung cấp"]
    QUAY --> KH["KH · Khách hàng và điểm"]
    WEB --> KH
    KHO --> SP["SP · Sản phẩm và ảnh"]
    ND["ND · Bài viết, đánh giá"] --> SP
    DON -. "báo đơn đã xong, đã hủy" .-> KH
    DON -. "báo đơn đã xong, đã hủy" .-> HD["HD · Hóa đơn điện tử"]
    DON -. "báo đơn đã xong, đã hủy" .-> BC["BC · Báo cáo, hoa hồng"]
    NEN["NEN · Tổ chức, quyền, duyệt, cài đặt, hàm dùng chung"]
```

Mọi phân hệ đều được gọi NEN nên không vẽ mũi tên. Đường nét đứt là **sự kiện**: đơn hàng chỉ báo "đơn này đã xong", còn điểm, hoa hồng, hóa đơn tự nghe và tự làm phần mình. Nhờ vậy thêm hoặc bỏ hoa hồng không phải sửa mã bán hàng. Sự kiện chưa có trong mã, thẻ KH-02 tạo.

## 3. Từng phân hệ

"Cửa vào" là những lớp phân hệ khác được gọi. Lớp không có tên ở đó là việc nội bộ, muốn dùng thì hỏi người phụ trách.

### NEN · Tổ chức, quyền, duyệt, cài đặt

| | |
|---|---|
| Lo việc | Cây đơn vị, tài khoản, vai trò, phân công, quy tắc duyệt, trang Cài đặt |
| Bảng | `org_units`, `users`, `roles`, `permissions`, `model_has_roles` (phân công nhân viên, mô hình `StaffAssignment`), `settings`, `notifications`, `activity_log`, `cham_cong` |
| Cửa vào | `QuyTacDuyet`, `ChoDuyet`, `BusinessSettings`, `OrgUnit::queryVisibleTo`, `User::activeUnit`, `SoDienThoai` |
| Lớp khác | `CreateNewUser`, `ResetUserPassword`, `SwitchActiveOrgUnitController`, `StaffAssignment`, `Role`, `OrgUnitPolicy`, `RolePolicy`, `UserPolicy` |
| Màn hình | `OrgUnits`, `Users`, `ManageBusinessSettings`, `PhieuChoDuyet`, trang hồ sơ trong `pages/settings` |
| Kiểm thử | `OrgScopeTest`, `QuyTacDuyetTest`, `ChoDuyetTest`, `PhanCongDonViTest`, `DatDonViTrongCayTest`, `SecurityTest` |

### SP · Sản phẩm và ảnh

| | |
|---|---|
| Lo việc | Nhóm hàng, sản phẩm, biến thể, giá, thuế suất, kho ảnh, in tem |
| Bảng | `nhom_hang`, `san_pham`, `bien_the`, `san_pham_anh`, `anh`, `album_anh`, `media` |
| Cửa vào | Mô hình `SanPham`, `BienThe`, `NhomHang`, `Anh` (chỉ đọc), `MoTaSanPham` |
| Lớp khác | `ToHopBienThe`, `AlbumAnh`, `SanPhamPolicy`, `NhomHangPolicy`, `DanhMucPolicy`, `AnhPolicy`, `AlbumAnhPolicy` |
| Màn hình | `SanPham` (có `InTem`), `NhomHang`, `Anh`, `AlbumAnh` |
| Kiểm thử | `ProductAdminTest`, `ThemSanPhamTest`, `InTemTest` |

### KHO · Kho và nhà cung cấp

| | |
|---|---|
| Lo việc | Tồn, sổ kho, giá vốn, phiếu nhập, chuyển, kiểm kê, công nợ nhà cung cấp |
| Bảng | `ton_kho`, `bien_dong_kho`, `phieu_nhap_hang`, `phieu_chuyen_kho`, `phieu_kiem_ke` và các bảng chi tiết, `nha_cung_cap`, `phieu_chi_nha_cung_cap` |
| Cửa vào | **`GhiKho`** (nơi duy nhất đổi số lượng và giá vốn), `NhapTonDauKy`, `TraCuuConHang` |
| Lớp khác | `NhapHang`, `ChuyenKho`, `KiemKe`, `ChonSanPham`, `ChiNhaCungCap`, `DoiSoatKho`, `NhacKiemKe`; mô hình `TonKho`, `BienDongKho`, `PhieuNhapHang`, `ChiTietPhieuNhapHang`, `PhieuChuyenKho`, `ChiTietPhieuChuyenKho`, `PhieuKiemKe`, `ChiTietPhieuKiemKe`, `NhaCungCap`, `PhieuChiNhaCungCap`; `PhieuNhapHangPolicy`, `PhieuChuyenKhoPolicy`, `PhieuKiemKePolicy`, `BienDongKhoPolicy`, `NhaCungCapPolicy`, `PhieuChiNhaCungCapPolicy` |
| Màn hình | `PhieuNhapHang`, `PhieuChuyenKho`, `PhieuKiemKe`, `SoKho`, `NhaCungCap`, `ChonHang`, `MucTonToiThieu`, `ConHang` |
| Kiểm thử | `GhiKhoTest`, `GhiKhoCungLucTest`, `NhapHangTest`, `ChuyenKhoTest`, `KiemKeTest`, `CongNoTest`, `DoiSoatKhoTest`, `QuyenKhoTest` |

### DON · Đơn hàng (phần lõi dùng chung cho quầy và trang web)

| | |
|---|---|
| Lo việc | Đơn, dòng đơn, thanh toán, hạn bảo hành, sê-ri, tra cứu hóa đơn |
| Bảng | `don_hang`, `chi_tiet_don_hang`, `thanh_toan` |
| Cửa vào | `TraCuuHoaDon`; `KhoCuaDon` (trừ tồn, cộng lại tồn, ghi hạn bảo hành của một đơn; nơi gọi tự kiểm quyền và mở giao dịch) |
| Lớp khác | Mô hình `DonHang`, `ChiTietDonHang`; `DonHangPolicy` |
| Màn hình | `TraCuuBaoHanh` |
| Kiểm thử | `TraCuuHoaDonTest`, `TraCuuHoaDonManHinhTest` |

### QUAY · Bán tại quầy

| | |
|---|---|
| Lo việc | Ca làm, giỏ tại quầy, thu tiền, giảm giá, hủy, đổi trả, chốt két, in hóa đơn, mã QR |
| Bảng | `ca_lam` |
| Cửa vào | `CaLamViec` |
| Lớp khác | `HangTaiQuay`, mô hình `CaLam` |
| Màn hình | `BanHang`, `CaLamCuaToi` |
| Kiểm thử | `CaLamTest`, `CaLamManHinhTest`, `HangTaiQuayTest`, `BanHangManHinhTest` |

### WEB · Trang web bán hàng

| | |
|---|---|
| Lo việc | Trang chủ, danh mục, chi tiết sản phẩm, giỏ, đặt hàng, đơn đã mua, cửa hàng xử lý đơn trực tuyến |
| Bảng | Không có bảng riêng; ghi đơn qua DON |
| Cửa vào | `XuLyDonHang`, `DatHang` |
| Lớp khác | `DanhMucWeb`, `LocSanPham`, `GioHang`, `DonCuaKhach`, `TheSeo`, `TrangMuaHang`, `MayTimKiemController`. Định dạng tiền, ngày, mã đơn, tên biến thể, bỏ dấu, khoảng cách ở `App\Modules\Nen\Support\TienIch` (dùng chung, NM-09) |
| Màn hình | `pages/trang-chu`, `cua-hang`, `san-pham`, `gio-hang`, `don-hang`, `chi-tiet-don`; trong quản trị: `DonHang` |
| Kiểm thử | `StorefrontTest`, `TrangSanPhamTest`, `DatHangTest`, `XuLyDonHangTest`, `ChuyenDonTest`, `KhachHuyDonTest`, `DanhMucDemTest`, `TimKiemTest` |

### KH · Khách hàng và điểm

| | |
|---|---|
| Lo việc | Hồ sơ khách theo số điện thoại, xác minh số, lịch sử mua, điểm, hạng |
| Bảng | `khach_hang`, `lich_su_diem` |
| Cửa vào | Mô hình `KhachHang`; `KhachTheoSo` (tìm hoặc tạo khách theo số điện thoại đã chuẩn hóa) |
| Lớp khác | `XacMinhSoDienThoai`, `LichSuMua`, `KhachHangPolicy` |
| Màn hình | `KhachHang`; `pages/tai-khoan` |
| Kiểm thử | `KhachHangTest`, `KhachHangManHinhTest`, `TaiKhoanKhachTest` |

### ND · Bài viết, tin tức, đánh giá, bình luận

| | |
|---|---|
| Lo việc | Soạn bài, chuyên mục, trang tin, đánh giá sản phẩm, bình luận |
| Bảng | `bai_viet`, `chuyen_muc`, `bai_viet_chuyen_muc`, `danh_gia`, `binh_luan` |
| Cửa vào | `TinTuc`, `GuiDanhGia`, `GuiBinhLuan`, `KiemDuyetNoiDung`, `ChanGuiRac` |
| Lớp khác | Mô hình `BaiViet`, `ChuyenMuc`, `DanhGia`, `BinhLuan`; `BaiVietPolicy`, `ChuyenMucPolicy`, `DanhGiaPolicy`, `BinhLuanPolicy`; `TinTucController` |
| Màn hình | `BaiViet`, `ChuyenMuc`, `DanhGia`; `resources/views/tin-tuc`; phần "Đánh giá" của `pages/san-pham` |
| Kiểm thử | `BaiVietTest`, `ChuyenMucTest`, `TinTucTest`, `TrangTinTucTest`, `DanhGiaTest`, `DanhGiaManHinhTest` |

### BC · Báo cáo, chỉ tiêu, hoa hồng

| | |
|---|---|
| Lo việc | Bảng tổng quan, xếp hạng, doanh số theo người bán, chỉ tiêu, hoa hồng |
| Bảng | Chưa có. Bảng chỉ tiêu và hoa hồng do BC-02, BC-07, BC-08 tạo. Với đơn hàng và tồn kho thì chỉ đọc |
| Cửa vào | `BaoCaoBanHang` (nơi duy nhất định nghĩa doanh thu, doanh số theo người bán), `BangTongQuan` (ai thấy khối nào) |
| Màn hình | `TongQuan`, `XepHangCuaHang`, `DoanhSoCuaToi`, `app/Filament/Widgets` |
| Kiểm thử | `TongQuanTest`, `QuanLyTinhTest`, `DashboardTest`, `DoanhSoTheoNguoiBanTest` |

### BH · Bảo hành

| | |
|---|---|
| Lo việc | Tiếp nhận máy còn hạn, phân công kỹ thuật viên, xử lý, trả máy |
| Bảng | `phieu_bao_hanh` |
| Cửa vào | `XuLyBaoHanh` (mọi thao tác ghi) |
| Lớp khác | Mô hình `PhieuBaoHanh`; `PhieuBaoHanhPolicy` |
| Màn hình | `PhieuBaoHanhResource` (`/admin/bao-hanh`) |
| Kiểm thử | `BaoHanhCungLucTest`, `BaoHanhTest` |

### HD · Hóa đơn điện tử

Bảng `hoa_don_dien_tu`, mã ở `app/Modules/HoaDonVanHanh` (HD-02). Chỉ nghe sự kiện của DON, không để bán hàng chờ cơ quan thuế trả lời. Tự viết phần lập, lưu, gửi lại; đường gửi nằm sau một lớp nhỏ thay được (thẻ HD-01).

### VH · Vận hành

Không có mã nghiệp vụ. Gồm máy chủ, sao lưu, lịch chạy (`routes/console.php`), kiểm tra tự động (`.github/workflows`), dữ liệu công ty, tập huấn.

## 4. Chỗ đang lẫn ranh giới

Đo trên mã ngày 24/12/2026. Đây là những nơi sửa một phần dễ làm hỏng phần khác.

| Chỗ lẫn | Số liệu | Hậu quả | Xử lý |
|---|---|---|---|
| Nghiệp vụ gọi ngược giao diện Filament để lấy địa chỉ trang cho chuông báo | `XuLyDonHang`, `ChoDuyet`, `NhacKiemKe` | Đổi màn hình có thể làm hỏng nghiệp vụ | Chấp nhận ba chỗ này, không thêm chỗ mới. NM-09 có kiểm thử chặn |

Đã xử lý 25/12/2026 (NM-09 đợt 2): hàm in số tiền, ngày, mã đơn của `DonCuaKhach` và tên biến thể, bỏ dấu, khoảng cách của `DanhMucWeb` dời sang `App\Modules\Nen\Support\TienIch`, không còn lớp trang khách bị 27+22 tệp của phân hệ khác gọi vào.

## 5. Tệp nhiều người cùng chạm

Xung đột khi gộp nhánh thường nằm ở đây. Chỉ người giữ được sửa cấu trúc; người khác chỉ **thêm dòng của mình** và gộp `main` ngay trước khi sửa.

| Tệp | Số lần đổi từ 23/12 | Người giữ |
|---|---|---|
| `config/filament-shield.php` | 22 | NEN |
| `app/Providers/AppServiceProvider.php` | 10 | NEN |
| `database/seeders/RoleSeeder.php` | 6 | NEN |
| `app/Support/BangTongQuan.php`, `SoLieuTongQuan.php` | 5 | BC |
| `app/Modules/DonTrucTuyen/Support/DanhMucWeb.php`, `pages/san-pham`, `pages/trang-chu`, `cua-hang.css` | 4–5 | WEB |
| `app/Filament/Pages/BanHang.php` và giao diện của nó | mới | QUAY. Phân hệ khác muốn hiện gì ở quầy (điểm, hạng) thì giao dữ liệu qua hợp đồng, người giữ QUAY gắn vào |
| `database/migrations/*` | 3 | Người giữ bảng. Cơ sở dữ liệu dùng chung nên báo chủ trước khi dựng lại |

## 6. Khi thêm chức năng mới

1. Tìm phân hệ có bảng sẽ bị ghi: đó là phân hệ của chức năng. Ghi bảng của hai phân hệ thì chia thành hai phần việc.
2. Viết phiếu theo [mẫu](phieu-viec.md#2-mẫu-phiếu). Phiếu phải nêu tên phân hệ.
3. Phần người khác cần gọi thì ghi vào [hợp đồng](api-contract.md) trước khi viết mã.
4. Thêm bảng, lớp hoặc màn hình mới thì thêm vào mục 3 của tệp này trong cùng lần lưu phiên bản.
