# Đề xuất

## Why

"Nhập sản phẩm từ tệp" không nhận mã hàng đã có. Mở cửa hàng thứ hai thì hàng đã có trong danh mục phải nhập tồn đầu kỳ từng sản phẩm một, và chỉ chủ làm được.

Tác nhân: chủ, quản lý của đơn vị nhận hàng. Mục tiêu: nhập tồn đầu kỳ cả cửa hàng hoặc kho bằng một tệp.

## What Changes

- Trang mới **Kho → Nhập tồn đầu kỳ**: tải tệp mẫu, chọn cửa hàng hoặc kho, tải tệp lên, xem trước số dòng, tổng số lượng, tổng giá trị và lỗi theo dòng, rồi mới ghi.
- Tệp `.xlsx` ba cột: mã hàng hoặc mã vạch, số lượng, giá vốn chưa thuế. Một dòng sai thì không ghi dòng nào.
- Chỉ nhận biến thể chưa có tồn và chưa có nhập xuất ở đơn vị đó.
- Người được nhập: theo `QuyTacDuyet` (chủ; người có quyền duyệt chứng từ ở chính đơn vị hoặc cấp trên). Thủ kho không được: tồn đầu kỳ định giá vốn và không có ai duyệt sau.

Ngoài phạm vi: nút nhập tồn đầu kỳ từng sản phẩm (giữ nguyên, chỉ chủ); sản phẩm mới (vẫn dùng "Nhập từ tệp"); sửa tồn đã ghi.

Nghiệm thu: tệp đúng thì tồn bằng sổ kho; sai mã, số âm, trùng dòng, hàng đã có tồn, ngoài phạm vi, không có quyền, nhập lần hai đều bị từ chối và không ghi gì; dùng được ở khổ 375px.

## Capabilities

### New Capabilities

- `nhap-ton-dau-ky-tu-tep`: nhập tồn đầu kỳ hàng loạt cho biến thể đã có.

### Modified Capabilities

Không có.

## Impact

Mô-đun `Kho` (lớp nghiệp vụ và trang mới), `AdminPanelProvider` (nạp trang của mô-đun `Kho`), lớp đọc tệp dùng chung ở `Nen` tách từ `NhapTuTep`. Không đổi cơ sở dữ liệu, không thêm quyền.
