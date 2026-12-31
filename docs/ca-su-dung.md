# Ca sử dụng (use case) của hệ thống Khởi Nghiệp

Lập ngày 24/12/2026, đối chiếu với mã ở bản lưu `9de9e00`.

Tài liệu này trả lời: **ai làm được việc gì trên hệ thống, làm từng bước ra sao, và hệ thống xử lý thế nào khi có trục trặc**. Lý do nghiệp vụ nằm ở [nghiep-vu.md](nghiep-vu.md), ranh giới mã ở [phan-he.md](phan-he.md), việc còn lại ở [phieu-viec.md](phieu-viec.md).

## Mục lục

1. [Cách đọc](#cach-doc)
2. [Tác nhân](#tac-nhan)
3. [Sơ đồ tổng thể](#so-do-tong)
4. [Danh mục ca sử dụng và sơ đồ từng nhóm](#danh-muc)
5. [Vai trò nào làm được ca nào](#ma-tran)
6. [Quy tắc dùng chung](#quy-tac-chung)
7. Đặc tả từng ca: [Nền](#nhom-1) · [Sản phẩm](#nhom-2) · [Kho](#nhom-3) · [Quầy](#nhom-4) · [Đơn trực tuyến](#nhom-5) · [Khách hàng](#nhom-6) · [Nội dung](#nhom-7) · [Báo cáo](#nhom-8) · [Hóa đơn và vận hành](#nhom-9)
8. [Vòng đời chứng từ](#vong-doi)
9. [Ba luồng đi qua nhiều người](#trinh-tu)
10. [Phát hiện khi đối chiếu và câu hỏi còn mở](#phat-hien)

<a id="cach-doc"></a>
## 1. Cách đọc

**Mã.** `UC-xyy`: `x` là nhóm, `yy` là số thứ tự. Mã thẻ Trello (`QUAY-03`, `WEB-06`…) ghi riêng để tra việc còn lại.

**Trạng thái.**

| Ghi | Nghĩa |
|---|---|
| **Đã có** | Chạy được trong mã hiện tại. Câu báo đặt trong “ngoặc cong” là nguyên văn trong mã. |
| **Một phần** | Có phần máy chủ hoặc có một đoạn của luồng; phần thiếu được ghi rõ. |
| **Chưa làm** | Luồng là **dự kiến**, dựng từ quyết định đã chốt và phiếu việc. Có thể đổi khi thiết kế thẻ đó. |
| **Đã bỏ** | Từng có hoặc từng định làm, chủ đã quyết định bỏ. Giữ số để liên kết cũ không hỏng. |

**Ký hiệu trong luồng.** Bước `3a` là nhánh rẽ ra từ bước 3. «gồm» nghĩa là luôn chạy ca kia. «mở rộng» nghĩa là chỉ chạy thêm khi đủ điều kiện.

**Từ dễ nhầm.** "Ca sử dụng" là một việc người dùng làm trên hệ thống. "Ca làm" là ca trực của thu ngân.

<a id="tac-nhan"></a>
## 2. Tác nhân

### 2.1 Người dùng

| Mã | Tác nhân | Là ai | Mục tiêu chính | Giới hạn |
|---|---|---|---|---|
| TN1 | Khách vãng lai | Người xem trang web, chưa đăng nhập | Tìm hàng, biết còn ở đâu, giá bao nhiêu | Bỏ giỏ được, chưa đặt được đơn |
| TN2 | Khách có tài khoản | Khách đã đăng ký; kế thừa TN1 | Đặt hàng, theo dõi đơn, xem bảo hành | Phải xác nhận email mới đặt được |
| TN3 | Nhân viên | Người đang làm việc và có ít nhất một phân công | Vào trang quản trị, chọn nơi đang làm | Chỉ thấy dữ liệu trong phạm vi nơi đang làm |
| TN4 | Thu ngân | Nhân viên giữ vai trò Thu ngân ở cửa hàng | Mở ca, bán hàng, xử lý đơn trực tuyến | Không xem doanh thu, không tự duyệt |
| TN5 | Thủ kho | Nhân viên giữ vai trò Thủ kho | Nhập, chuyển, nhận, kiểm kê | Không duyệt, không xem đơn hàng |
| TN6 | Kế toán | Nhân viên giữ vai trò Kế toán | Theo dõi công nợ, doanh thu, chứng từ | Hầu hết chỉ xem; ghi được nhà cung cấp và phiếu chi |
| TN7 | Quản lý | Quản lý chuỗi, vùng, tỉnh hoặc cửa hàng | Duyệt, giao việc, xem số liệu nơi mình quản | Có đủ quyền của TN4, TN5, TN6 trong phạm vi của mình |
| TN8 | Chủ doanh nghiệp | Vai trò `super_admin`, chỉ đặt ở đơn vị gốc | Cấu hình, danh mục hàng, phân quyền, xem toàn công ty | Mọi quyền; vẫn phải có phân công ở cửa hàng mới bán tại quầy |
| TN9 | Người soạn nội dung | Vai trò do chủ tự tạo, có quyền bài viết ở đơn vị gốc | Viết tin, trang tĩnh, duyệt đánh giá | Vai trò mẫu chưa có; hiện chủ làm việc này, riêng đánh giá thì Quản lý ở đơn vị gốc cũng duyệt được |

"Người giao", "người bán", "người lập phiếu", "người duyệt" là **vai trong một ca**, không phải tác nhân riêng. Ví dụ người giao là nhân viên của cửa hàng được chọn lúc xác nhận đơn.

### 2.2 Hệ thống bên ngoài và tác nhân tự động

| Mã | Tác nhân | Dùng để | Tình trạng |
|---|---|---|---|
| TN10 | Lịch tự động | Nhắc kiểm kê, sao lưu mỗi đêm | Đã có, cần bật lịch trên máy chủ |
| TN11 | Dịch vụ thư | Xác nhận email, đặt lại mật khẩu, báo tình trạng đơn | Chờ máy chủ thật (VH-01) |
| TN12 | Dịch vụ tin nhắn | Không dùng | Mã xác minh số gửi qua email (chủ chốt 25/12/2026) |
| TN13 | Nhà cung cấp QR | Tạo mã trả tiền, báo tiền về | Chưa chọn (QĐ-13) |
| TN14 | Nhà cung cấp hóa đơn điện tử | Phát hành, điều chỉnh hóa đơn | Chưa chọn (QĐ-14) |
| TN15 | Máy tìm kiếm | Đọc trang sản phẩm, tin tức | Đã có, chờ tên miền thật |

### 2.3 Quan hệ kế thừa

Mũi tên đi từ tác nhân con tới tác nhân cha: con làm được mọi việc của cha.

```mermaid
flowchart BT
    TN2{{"TN2 Khách có tài khoản"}} --> TN1{{"TN1 Khách vãng lai"}}
    TN4{{"TN4 Thu ngân"}} --> TN3{{"TN3 Nhân viên"}}
    TN5{{"TN5 Thủ kho"}} --> TN3
    TN6{{"TN6 Kế toán"}} --> TN3
    TN9{{"TN9 Người soạn nội dung"}} --> TN3
    TN7{{"TN7 Quản lý"}} --> TN4
    TN7 --> TN5
    TN7 --> TN6
    TN8{{"TN8 Chủ doanh nghiệp"}} --> TN7
    TN8 --> TN9
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class TN1,TN2,TN3,TN4,TN5,TN6,TN7,TN8,TN9 tn
```

Một tài khoản có thể vừa là nhân viên vừa mua hàng trên trang web như khách. Trang đăng nhập là một, sau khi đăng nhập ai cũng về trang chủ.

<a id="so-do-tong"></a>
## 3. Sơ đồ tổng thể

Mỗi ô là một nhóm ca sử dụng. Chi tiết từng nhóm ở mục 4.

```mermaid
flowchart LR
    TN1{{"Khách vãng lai"}}
    TN2{{"Khách có tài khoản"}}
    TN4{{"Thu ngân"}}
    TN5{{"Thủ kho"}}
    TN6{{"Kế toán"}}
    TN7{{"Quản lý"}}
    TN8{{"Chủ doanh nghiệp"}}

    subgraph HT["Hệ thống Khởi Nghiệp"]
        G5(["5 · Đơn trực tuyến"])
        G6(["6 · Khách hàng và điểm"])
        G7(["7 · Nội dung trang web"])
        G4(["4 · Bán tại quầy và ca làm"])
        G3(["3 · Kho"])
        G8(["8 · Báo cáo, chỉ tiêu, hoa hồng"])
        G2(["2 · Sản phẩm"])
        G1(["1 · Nền: tổ chức, tài khoản, quyền"])
        G9(["9 · Hóa đơn điện tử và vận hành"])
    end

    P1{{"Dịch vụ thư, tin nhắn"}}
    P2{{"Nhà cung cấp QR"}}
    P3{{"Nhà cung cấp hóa đơn điện tử"}}
    P4{{"Lịch tự động"}}

    TN1 --- G5
    TN1 --- G7
    TN2 --- G5
    TN2 --- G6
    TN4 --- G4
    TN4 --- G5
    TN5 --- G3
    TN6 --- G3
    TN6 --- G8
    TN6 --- G9
    TN7 --- G3
    TN7 --- G4
    TN7 --- G8
    TN7 --- G1
    TN8 --- G1
    TN8 --- G2
    TN8 --- G7
    TN8 --- G9
    G5 --- P1
    G6 --- P1
    G4 --- P2
    G5 --- P2
    G9 --- P3
    G3 --- P4
    G9 --- P4
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class TN1,TN2,TN4,TN5,TN6,TN7,TN8,P1,P2,P3,P4 tn
```

<a id="danh-muc"></a>
## 4. Danh mục ca sử dụng và sơ đồ từng nhóm

Tổng số **92 ca**: 63 đã có, 4 một phần, 25 chưa làm. Màu trong sơ đồ: xanh là đã có, vàng là một phần, xám nét đứt là chưa làm.

### Nhóm 1 · Nền: tổ chức, tài khoản, quyền

```mermaid
flowchart LR
    A{{"Mọi tài khoản"}}
    N{{"Nhân viên"}}
    Q{{"Quản lý"}}
    C{{"Chủ doanh nghiệp"}}
    T{{"Dịch vụ thư"}}
    subgraph S["Nền"]
        U101(["UC-101 Đăng nhập, đăng xuất"])
        U102(["UC-102 Đặt lại mật khẩu"])
        U103(["UC-103 Bảo mật tài khoản"])
        U112(["UC-112 Sửa thông tin của mình"])
        U113(["UC-113 Chấm công"])
        U104(["UC-104 Chọn nơi đang làm"])
        U105(["UC-105 Quản lý cây đơn vị"])
        U106(["UC-106 Gắn cửa hàng vào tỉnh"])
        U107(["UC-107 Quản lý nhân viên"])
        U108(["UC-108 Phân công nhân viên"])
        U109(["UC-109 Quản lý vai trò"])
        U111(["UC-111 Cài đặt vận hành"])
    end
    A --- U101
    A --- U102
    A --- U103
    A --- U112
    N --- U104
    Q --- U105
    Q --- U107
    C --- U106
    C --- U109
    C --- U111
    U102 --- T
    U106 -. "«mở rộng»" .-> U105
    U107 -. "«gồm»" .-> U108
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U101,U102,U103,U104,U105,U106,U107,U108,U109,U111,U112 co
    class A,N,Q,C,T tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-101](#uc-101) | Đăng nhập, đăng xuất | Mọi tài khoản | Đã có | |
| [UC-102](#uc-102) | Đặt lại mật khẩu | Mọi tài khoản | Đã có | VH-01 (thư thật) |
| [UC-103](#uc-103) | Bảo mật tài khoản | Mọi tài khoản | Đã có | |
| [UC-104](#uc-104) | Chọn nơi đang làm | Nhân viên | Đã có | |
| [UC-105](#uc-105) | Quản lý cây đơn vị | Quản lý, Chủ | Đã có | |
| [UC-106](#uc-106) | Gắn cửa hàng vào tỉnh | Chủ | Đã có | |
| [UC-107](#uc-107) | Quản lý nhân viên | Quản lý, Chủ | Đã có | |
| [UC-108](#uc-108) | Phân công nhân viên | Quản lý, Chủ | Đã có | |
| [UC-109](#uc-109) | Quản lý vai trò và quyền | Chủ | Đã có | |
| [UC-110](#uc-110) | Đặt mã PIN duyệt | Quản lý, Chủ | Đã bỏ | |
| [UC-111](#uc-111) | Cài đặt vận hành | Chủ | Đã có | |
| [UC-112](#uc-112) | Xem và sửa thông tin của mình | Mọi tài khoản | Đã có | |
| [UC-113](#uc-113) | Chấm công | Nhân viên, quản lý | Đã có | |

### Nhóm 2 · Sản phẩm

```mermaid
flowchart LR
    C{{"Chủ doanh nghiệp"}}
    N{{"Thủ kho, Quản lý"}}
    subgraph S["Sản phẩm"]
        U201(["UC-201 Quản lý nhóm hàng"])
        U202(["UC-202 Tạo sản phẩm và biến thể"])
        U203(["UC-203 Sửa, đăng, ngừng bán"])
        U204(["UC-204 Kho ảnh và album"])
        U205(["UC-205 In tem mã vạch"])
        U206(["UC-206 Nhập sản phẩm từ tệp"])
    end
    C --- U201
    C --- U202
    C --- U203
    C --- U204
    C --- U205
    C --- U206
    N --- U205
    U204 -. "«mở rộng»" .-> U202
    U201 -. "«mở rộng»" .-> U202
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef chua fill:#f3f4f6,stroke:#6b7280,color:#374151,stroke-dasharray:4 3
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U201,U202,U203,U204,U205 co
    class U206 chua
    class C,N tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-201](#uc-201) | Quản lý nhóm hàng | Chủ | Đã có | |
| [UC-202](#uc-202) | Tạo sản phẩm và biến thể | Chủ | Đã có | |
| [UC-203](#uc-203) | Sửa, đăng, hẹn giờ, ngừng bán | Chủ | Đã có | |
| [UC-204](#uc-204) | Quản lý kho ảnh và album | Chủ | Đã có | |
| [UC-205](#uc-205) | In tem mã vạch | Người xem được sản phẩm | Đã có | KHO-15 (thử máy thật) |
| [UC-206](#uc-206) | Nhập sản phẩm và tồn từ tệp | Người tạo được sản phẩm | Đã có | KHO-14 |

### Nhóm 3 · Kho

```mermaid
flowchart LR
    K{{"Thủ kho"}}
    T{{"Kế toán"}}
    Q{{"Quản lý"}}
    C{{"Chủ doanh nghiệp"}}
    N{{"Nhân viên"}}
    L{{"Lịch tự động"}}
    subgraph S["Kho"]
        U301(["UC-301 Chọn hàng cho cửa hàng"])
        U302(["UC-302 Mức tồn tối thiểu"])
        U303(["UC-303 Nhập tồn đầu kỳ"])
        U304(["UC-304 Quản lý nhà cung cấp"])
        U305(["UC-305 Lập phiếu nhập"])
        U306(["UC-306 Duyệt phiếu nhập"])
        U307(["UC-307 Công nợ, phiếu chi"])
        U308(["UC-308 Lập phiếu chuyển kho"])
        U309(["UC-309 Duyệt và xuất hàng"])
        U310(["UC-310 Nhận hàng chuyển"])
        U311(["UC-311 Kiểm kê"])
        U312(["UC-312 Duyệt chênh lệch"])
        U313(["UC-313 Sổ kho, đối soát"])
        U314(["UC-314 Còn hàng ở đâu"])
        U315(["UC-315 Nhắc kiểm kê"])
        U316(["UC-316 Danh sách chờ duyệt"])
    end
    K --- U305
    K --- U308
    K --- U310
    K --- U311
    K --- U313
    T --- U304
    T --- U307
    Q --- U301
    Q --- U302
    Q --- U316
    C --- U303
    N --- U314
    L --- U315
    U306 -. "«mở rộng»" .-> U305
    U312 -. "«mở rộng»" .-> U311
    U316 -. "«mở rộng»" .-> U306
    U316 -. "«mở rộng»" .-> U309
    U316 -. "«mở rộng»" .-> U312
    U309 --> U310
    U308 --> U309
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U301,U302,U303,U304,U305,U306,U307,U308,U309,U310,U311,U312,U313,U314,U315,U316 co
    class K,T,Q,C,N,L tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-301](#uc-301) | Chọn hàng cho cửa hàng | Quản lý | Đã có | |
| [UC-302](#uc-302) | Đặt mức tồn tối thiểu | Quản lý | Đã có | |
| [UC-303](#uc-303) | Nhập tồn đầu kỳ | Chủ, Quản lý | Đã có | |
| [UC-304](#uc-304) | Quản lý nhà cung cấp | Kế toán | Đã có | |
| [UC-305](#uc-305) | Lập phiếu nhập hàng | Thủ kho | Đã có | |
| [UC-306](#uc-306) | Duyệt phiếu nhập vượt hạn mức | Quản lý, Chủ | Đã có | |
| [UC-307](#uc-307) | Xem công nợ, ghi phiếu chi | Kế toán | Đã có | |
| [UC-308](#uc-308) | Lập và gửi phiếu chuyển kho | Thủ kho | Đã có | |
| [UC-309](#uc-309) | Duyệt phiếu chuyển và xuất hàng | Quản lý, Chủ | Đã có | |
| [UC-310](#uc-310) | Nhận hàng chuyển đến | Thủ kho nơi nhận | Đã có | |
| [UC-311](#uc-311) | Kiểm kê | Thủ kho | Đã có | |
| [UC-312](#uc-312) | Duyệt chênh lệch kiểm kê | Quản lý, Chủ | Đã có | |
| [UC-313](#uc-313) | Xem sổ kho và đối soát | Thủ kho, Kế toán | Đã có | |
| [UC-314](#uc-314) | Tra cứu còn hàng ở đâu | Nhân viên | Đã có | |
| [UC-315](#uc-315) | Nhắc kiểm kê | Lịch tự động | Đã có | |
| [UC-316](#uc-316) | Xem danh sách chờ duyệt | Quản lý, Chủ | Đã có | |

### Nhóm 4 · Bán tại quầy và ca làm

```mermaid
flowchart LR
    T{{"Thu ngân"}}
    Q{{"Quản lý"}}
    P{{"Nhà cung cấp QR"}}
    subgraph S["Quầy"]
        U401(["UC-401 Mở ca"])
        U402(["UC-402 Lập giỏ tại quầy"])
        U403(["UC-403 Thu tiền, hoàn thành đơn"])
        U404(["UC-404 Trả bằng nhiều cách"])
        U405(["UC-405 Trả bằng QR"])
        U406(["UC-406 Giảm giá"])
        U407(["UC-407 Báo quản lý xem lại"])
        U408(["UC-408 Hủy đơn đã thu tiền"])
        U409(["UC-409 Đổi, trả hàng"])
        U410(["UC-410 In hóa đơn, mở két"])
        U411(["UC-411 Tra hóa đơn, bảo hành"])
        U412(["UC-412 Đóng ca, đếm két"])
        U413(["UC-413 Nhận tiền thu hộ vào ca"])
    end
    T --- U401
    T --- U402
    T --- U403
    T --- U408
    T --- U409
    T --- U411
    T --- U412
    T --- U413
    Q --- U407
    Q --- U412
    U405 --- P
    U403 -. "«gồm»" .-> U402
    U404 -. "«mở rộng»" .-> U403
    U405 -. "«mở rộng»" .-> U404
    U406 -. "«mở rộng»" .-> U403
    U410 -. "«mở rộng»" .-> U403
    U407 -. "«mở rộng»" .-> U406
    U408 -. "«gồm»" .-> U407
    U409 -. "«gồm»" .-> U411
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef phan fill:#fef3c7,stroke:#b45309,color:#78350f
    classDef chua fill:#f3f4f6,stroke:#6b7280,color:#374151,stroke-dasharray:4 3
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U401,U402,U411 co
    class U412,U413 phan
    class U403,U404,U405,U406,U407,U408,U409,U410 chua
    class T,Q,P tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-401](#uc-401) | Mở ca làm | Thu ngân | Đã có | |
| [UC-402](#uc-402) | Lập giỏ tại quầy | Thu ngân | Đã có | QUAY-02 (thử máy thật) |
| [UC-403](#uc-403) | Thu tiền và hoàn thành đơn | Thu ngân | Đã có | |
| [UC-404](#uc-404) | Trả một đơn bằng nhiều cách | Thu ngân | Đã có | |
| [UC-405](#uc-405) | Trả bằng QR, tự nhận báo tiền | Thu ngân | Một phần | QUAY-15 (quét thử), QUAY-16 |
| [UC-406](#uc-406) | Giảm giá trên đơn | Thu ngân | Đã có | |
| [UC-407](#uc-407) | Báo quản lý xem lại hủy đơn | Quản lý | Đã có | |
| [UC-408](#uc-408) | Hủy đơn đã thu tiền trong ca | Thu ngân | Đã có | |
| [UC-409](#uc-409) | Đổi và trả hàng | Thu ngân | Đã có | |
| [UC-410](#uc-410) | In hóa đơn và mở két | Thu ngân | Một phần | QUAY-05 |
| [UC-411](#uc-411) | Tra cứu hóa đơn và bảo hành | Thu ngân, Quản lý | Đã có | |
| [UC-412](#uc-412) | Đóng ca, đếm két, xác nhận ca | Thu ngân, Quản lý | Đã có | |
| [UC-413](#uc-413) | Nhận tiền thu hộ vào ca | Thu ngân | Một phần | QUAY-13 |

### Nhóm 5 · Đơn trực tuyến

```mermaid
flowchart LR
    V{{"Khách vãng lai"}}
    K{{"Khách có tài khoản"}}
    N{{"Thu ngân, Quản lý"}}
    T{{"Kế toán"}}
    M{{"Dịch vụ thư"}}
    P{{"Nhà cung cấp QR"}}
    subgraph S["Đơn trực tuyến"]
        U501(["UC-501 Xem và lọc hàng"])
        U502(["UC-502 Xem một sản phẩm"])
        U503(["UC-503 Đăng ký tài khoản"])
        U504(["UC-504 Quản lý giỏ hàng"])
        U505(["UC-505 Đặt hàng thu hộ"])
        U506(["UC-506 Đặt hàng trả QR"])
        U507(["UC-507 Xem đơn đã mua"])
        U508(["UC-508 Khách tự hủy đơn"])
        U509(["UC-509 Xác nhận và giao"])
        U510(["UC-510 Đã giao, đã thu tiền"])
        U511(["UC-511 Giao không thành"])
        U512(["UC-512 Cửa hàng hủy đơn"])
        U513(["UC-513 Chuyển đơn"])
        U514(["UC-514 Gửi thư báo khách"])
        U515(["UC-515 Chọn vị trí giao"])
        U516(["UC-516 Hoàn tiền trả trước"])
        U517(["UC-517 Xem Recap 2026"])
    end
    V --- U501
    V --- U502
    V --- U503
    V --- U504
    V --- U517
    K --- U505
    K --- U507
    N --- U509
    N --- U510
    N --- U511
    N --- U512
    N --- U513
    T --- U516
    U514 --- M
    U506 --- P
    U505 -. "«gồm»" .-> U504
    U505 -. "«gồm»" .-> U515
    U506 -. "«mở rộng»" .-> U505
    U508 -. "«mở rộng»" .-> U507
    U516 -. "«mở rộng»" .-> U512
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef chua fill:#f3f4f6,stroke:#6b7280,color:#374151,stroke-dasharray:4 3
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U501,U502,U503,U504,U505,U507,U508,U509,U510,U511,U512,U513,U515,U517 co
    class U506,U514,U516 chua
    class V,K,N,T,M,P tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-501](#uc-501) | Xem, tìm và lọc hàng | Khách vãng lai | Đã có | |
| [UC-502](#uc-502) | Xem một sản phẩm | Khách vãng lai | Đã có | |
| [UC-503](#uc-503) | Đăng ký tài khoản | Khách vãng lai | Đã có | |
| [UC-504](#uc-504) | Quản lý giỏ hàng | Khách vãng lai | Đã có | |
| [UC-505](#uc-505) | Đặt hàng, trả khi nhận | Khách có tài khoản | Đã có | |
| [UC-506](#uc-506) | Đặt hàng, trả trước bằng QR | Khách có tài khoản | Chưa làm | WEB-03 |
| [UC-507](#uc-507) | Xem đơn đã mua và bảo hành | Khách có tài khoản | Đã có | |
| [UC-508](#uc-508) | Khách tự hủy đơn | Khách có tài khoản | Đã có | |
| [UC-509](#uc-509) | Xác nhận đơn và giao hàng | Thu ngân, Quản lý | Đã có | |
| [UC-510](#uc-510) | Ghi đã giao, đã thu tiền | Thu ngân, Quản lý | Đã có | |
| [UC-511](#uc-511) | Ghi giao không thành | Thu ngân, Quản lý | Đã có | |
| [UC-512](#uc-512) | Cửa hàng hủy đơn | Thu ngân, Quản lý | Đã có | |
| [UC-513](#uc-513) | Chuyển đơn sang cửa hàng khác | Thu ngân, Quản lý | Đã có | |
| [UC-514](#uc-514) | Gửi thư báo tình trạng đơn | Hệ thống | Đã có | WEB-06 |
| [UC-515](#uc-515) | Chọn vị trí giao hàng thật | Khách | Đã có | |
| [UC-516](#uc-516) | Hoàn tiền đơn đã trả trước | Kế toán, Quản lý | Chưa làm | WEB-03 mục 3 |
| [UC-517](#uc-517) | Xem Recap 2026 (theo mùa) | Khách vãng lai | Đã có | |

### Nhóm 6 · Khách hàng và điểm

```mermaid
flowchart LR
    K{{"Khách có tài khoản"}}
    T{{"Thu ngân"}}
    Q{{"Quản lý"}}
    C{{"Chủ doanh nghiệp"}}
    M{{"Dịch vụ thư"}}
    subgraph S["Khách hàng"]
        U601(["UC-601 Sửa thông tin nhận hàng"])
        U602(["UC-602 Xác minh số điện thoại"])
        U603(["UC-603 Xóa tài khoản"])
        U604(["UC-604 Tra và sửa hồ sơ khách"])
        U605(["UC-605 Tích và thu hồi điểm"])
        U606(["UC-606 Đổi điểm tại quầy"])
        U607(["UC-607 Xem hạng và điểm"])
    end
    K --- U601
    K --- U602
    K --- U603
    K --- U607
    Q --- U604
    C --- U604
    T --- U606
    U602 --- M
    U606 -. "«mở rộng»" .-> U605
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef phan fill:#fef3c7,stroke:#b45309,color:#78350f
    classDef chua fill:#f3f4f6,stroke:#6b7280,color:#374151,stroke-dasharray:4 3
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U601,U603,U604 co
    class U602,U607 phan
    class U605,U606 chua
    class K,T,Q,C,M tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-601](#uc-601) | Sửa thông tin nhận hàng | Khách có tài khoản | Đã có | |
| [UC-602](#uc-602) | Xác minh số điện thoại | Khách có tài khoản | Đã có | WEB-07 |
| [UC-603](#uc-603) | Tự xóa tài khoản | Khách có tài khoản | Đã có | |
| [UC-604](#uc-604) | Tra cứu, sửa hồ sơ khách | Quản lý, Chủ | Đã có | |
| [UC-605](#uc-605) | Tích điểm và thu hồi điểm | Hệ thống | Một phần | KH-02, KH-05 |
| [UC-606](#uc-606) | Đổi điểm thành tiền tại quầy | Thu ngân | Đã có | |
| [UC-607](#uc-607) | Xem hạng thành viên và điểm | Khách có tài khoản, Thu ngân | Đã có | KH-04 |

### Nhóm 7 · Nội dung trang web

```mermaid
flowchart LR
    V{{"Khách"}}
    B{{"Người soạn nội dung"}}
    G{{"Máy tìm kiếm"}}
    subgraph S["Nội dung"]
        U701(["UC-701 Soạn và đăng bài"])
        U702(["UC-702 Quản lý chuyên mục"])
        U703(["UC-703 Đọc tin tức"])
        U704(["UC-704 Gửi đánh giá"])
        U705(["UC-705 Duyệt, trả lời đánh giá"])
        U706(["UC-706 Bình luận tin tức"])
        U707(["UC-707 Đọc trang chính sách"])
        U708(["UC-708 Lập chỉ mục trang web"])
    end
    B --- U701
    B --- U702
    B --- U705
    V --- U703
    V --- U704
    V --- U706
    V --- U707
    G --- U708
    U704 --> U705
    U706 --> U705
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef phan fill:#fef3c7,stroke:#b45309,color:#78350f
    classDef chua fill:#f3f4f6,stroke:#6b7280,color:#374151,stroke-dasharray:4 3
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U701,U702,U703,U704,U705,U708,U706 co
    class U707 chua
    class V,B,G tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-701](#uc-701) | Soạn và đăng bài, trang tĩnh | Chủ, Người soạn nội dung | Đã có | |
| [UC-702](#uc-702) | Quản lý chuyên mục | Chủ, Người soạn nội dung | Đã có | |
| [UC-703](#uc-703) | Đọc tin tức | Khách | Đã có | |
| [UC-704](#uc-704) | Gửi đánh giá sản phẩm | Khách | Đã có | |
| [UC-705](#uc-705) | Duyệt và trả lời đánh giá | Chủ, Người soạn nội dung | Đã có | |
| [UC-706](#uc-706) | Bình luận dưới tin tức | Khách | Đã có | |
| [UC-707](#uc-707) | Đọc trang chính sách | Khách | Đã có | ND-04 |
| [UC-708](#uc-708) | Lập chỉ mục trang web | Máy tìm kiếm | Đã có | |

### Nhóm 8 · Báo cáo, chỉ tiêu, hoa hồng

```mermaid
flowchart LR
    N{{"Nhân viên"}}
    Q{{"Quản lý"}}
    T{{"Kế toán"}}
    C{{"Chủ doanh nghiệp"}}
    subgraph S["Báo cáo"]
        U801(["UC-801 Xem bảng tổng quan"])
        U802(["UC-802 Xếp hạng cửa hàng"])
        U803(["UC-803 Doanh số theo người bán"])
        U804(["UC-804 Chỉ tiêu tháng"])
        U805(["UC-805 Đổi người bán của đơn"])
        U806(["UC-806 Đặt quy tắc hoa hồng"])
        U807(["UC-807 Tính và xuất hoa hồng"])
        U808(["UC-808 Xem hoa hồng tạm tính"])
    end
    N --- U801
    N --- U803
    N --- U808
    Q --- U802
    Q --- U804
    Q --- U805
    T --- U807
    C --- U806
    U804 -. "«gồm»" .-> U803
    U807 -. "«gồm»" .-> U806
    U808 -. "«mở rộng»" .-> U803
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef chua fill:#f3f4f6,stroke:#6b7280,color:#374151,stroke-dasharray:4 3
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U801,U802 co
    class U803,U804,U805,U806,U807,U808 chua
    class N,Q,T,C tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-801](#uc-801) | Xem bảng tổng quan | Nhân viên | Đã có | BC-04, BC-06, QUAY-14 |
| [UC-802](#uc-802) | Xem xếp hạng cửa hàng | Quản lý, Kế toán, Chủ | Đã có | QUAY-14 |
| [UC-803](#uc-803) | Xem doanh số theo người bán | Nhân viên, Quản lý | Đã có | BC-01 |
| [UC-804](#uc-804) | Đặt và theo dõi chỉ tiêu tháng | Quản lý | Đã có | BC-02 |
| [UC-805](#uc-805) | Đổi người bán của đơn đã xong | Quản lý | Đã có | BC-03 |
| [UC-806](#uc-806) | Đặt quy tắc hoa hồng | Chủ | Chưa làm | BC-07 |
| [UC-807](#uc-807) | Tính và xuất bảng hoa hồng | Kế toán | Chưa làm | BC-08, BC-09 |
| [UC-808](#uc-808) | Xem hoa hồng tạm tính | Nhân viên | Chưa làm | BC-10 |

### Nhóm 9 · Hóa đơn điện tử và vận hành

```mermaid
flowchart LR
    T{{"Kế toán"}}
    C{{"Chủ doanh nghiệp"}}
    H{{"Nhà cung cấp hóa đơn điện tử"}}
    L{{"Lịch tự động"}}
    M{{"Dịch vụ thư"}}
    subgraph S["Hóa đơn và vận hành"]
        U901(["UC-901 Phát hành hóa đơn điện tử"])
        U902(["UC-902 Điều chỉnh hóa đơn"])
        U903(["UC-903 Sao lưu và khôi phục"])
        U904(["UC-904 Giám sát, chặn địa chỉ"])
        U905(["UC-905 Báo lỗi cho người trực"])
    end
    T --- U901
    T --- U902
    C --- U904
    L --- U903
    L --- U905
    U901 --- H
    U902 --- H
    U905 --- M
    U902 -. "«mở rộng»" .-> U901
    U905 -. "«mở rộng»" .-> U903
    classDef co fill:#dcfce7,stroke:#15803d,color:#14532d
    classDef chua fill:#f3f4f6,stroke:#6b7280,color:#374151,stroke-dasharray:4 3
    classDef tn fill:#e0e7ff,stroke:#4338ca,color:#312e81
    class U903 co
    class U901,U902,U904,U905 chua
    class T,C,H,L,M tn
```

| Mã | Ca sử dụng | Tác nhân chính | Trạng thái | Thẻ còn lại |
|---|---|---|---|---|
| [UC-901](#uc-901) | Phát hành hóa đơn điện tử | Hệ thống, Kế toán | Chưa làm | HD-01, HD-02 |
| [UC-902](#uc-902) | Điều chỉnh hóa đơn khi trả, hủy | Hệ thống, Kế toán | Chưa làm | HD-03 |
| [UC-903](#uc-903) | Sao lưu và khôi phục | Lịch tự động, Người trực | Đã có | VH-02 (nơi lưu ngoài) |
| [UC-904](#uc-904) | Giám sát truy cập, chặn địa chỉ mạng | Chủ | Chưa làm | VH-11 (đề xuất) |
| [UC-905](#uc-905) | Báo lỗi cho người trực | Lịch tự động | Chưa làm | VH-04 |

<a id="ma-tran"></a>
## 5. Vai trò nào làm được ca nào

Theo quyền của vai trò mẫu trong `RoleSeeder`. Chủ đổi được quyền từng vai trò ở [UC-109](#uc-109), nên bảng này là trạng thái ban đầu.

`●` làm được trong phạm vi nơi đang làm · `○` chỉ xem · `G` làm được nhưng phải đang làm ở đơn vị gốc · `CH` làm được nhưng phải đang làm ở một cửa hàng · trống là không được · chữ nghiêng là dự kiến.

| Ca sử dụng | Thu ngân | Thủ kho | Kế toán | Quản lý | Chủ |
|---|:-:|:-:|:-:|:-:|:-:|
| UC-104 Chọn nơi đang làm | ● | ● | ● | ● | ● |
| UC-105 Cây đơn vị | | | ○ | ● | ● |
| UC-106 Gắn cửa hàng vào tỉnh | | | | | ● |
| UC-107, 108 Nhân viên, phân công | | | ○ | ● | ● |
| UC-109 Vai trò | | | | | ● |
| UC-111 Cài đặt | | | | | ● |
| UC-201 đến 204 Nhóm hàng, sản phẩm, ảnh | | ○ sản phẩm | | ○ sản phẩm | G |
| UC-205 In tem | | ● | | ● | ● |
| UC-301, 302 Chọn hàng, mức tồn | | | | ● | ● |
| UC-303 Tồn đầu kỳ | | | | | G |
| UC-304 Nhà cung cấp | | ○ | G | G | G |
| UC-305 Phiếu nhập | | ● | ○ | ● | ● |
| UC-306, 309, 312, 316 Duyệt | | | | ● | ● |
| UC-307 Công nợ, phiếu chi | | | G | G | G, xóa được |
| UC-308, 310 Chuyển, nhận hàng | | ● | ○ | ● | ● |
| UC-311 Kiểm kê | | ● | ○ | ● | ● |
| UC-313 Sổ kho | | ○ | ○ | ○ | ○ |
| UC-314 Còn hàng ở đâu | ○ | ○ | ○ | ○ | ○ |
| UC-401, 402, 412 Ca làm, giỏ quầy | CH | | | CH | CH |
| UC-403 đến 406, 409, 410, 413 | *CH* | | | *CH* | *CH* |
| UC-407 Nhận báo hủy đơn | | | | *●* | *●* |
| UC-411 Tra hóa đơn | ○ | | | ○ | ○ |
| UC-509 đến 513 Xử lý đơn trực tuyến | ● | | ○ | ● | ● |
| UC-604 Hồ sơ khách | | | | ● | ●, xóa được |
| UC-701, 702, 705 Nội dung, đánh giá | | | | | G |
| UC-801 Bảng tổng quan | ○ đơn chờ | ○ hàng sắp hết | ○ đủ khối | ○ trừ so sánh chuỗi | ○ đủ khối |
| UC-802 Xếp hạng cửa hàng | | | ○ | ○ | ○ |

**Ba điều dễ gây ngạc nhiên:**

1. Chủ và quản lý cấp chuỗi, vùng, tỉnh **không bán tại quầy được** nếu chưa có phân công ở một cửa hàng cụ thể, vì nơi đang làm phải là cửa hàng.
2. Quản lý chuỗi không ghi được phiếu chi, vì công nợ là số toàn công ty và chỉ ghi ở đơn vị gốc.
3. Vai trò Kế toán mẫu **không xem được sản phẩm**.

<a id="quy-tac-chung"></a>
## 6. Quy tắc dùng chung

Các ca bên dưới dẫn tới những quy tắc này thay vì chép lại.

| Mã | Quy tắc | Nội dung |
|---|---|---|
| **QT1** | Phạm vi dữ liệu | Nhân viên thấy dữ liệu của **nơi đang làm và mọi đơn vị con**. Đơn vị tỉnh thấy các cửa hàng gắn tỉnh đó. Kiểm ở máy chủ, cả khi mở danh sách lẫn khi mở thẳng đường dẫn một bản ghi. |
| **QT2** | Hai lớp quyền | Làm được một việc khi vai trò có quyền đó **và** bản ghi nằm trong phạm vi. Thiếu một trong hai thì bị từ chối. |
| **QT3** | Không tự duyệt | Người lập phiếu không duyệt phiếu của mình: “Bạn không được tự duyệt phiếu mình lập.” Phiếu nhập tính cả người sửa cuối, phiếu kiểm kê tính cả người đếm cuối. Riêng chủ được tự duyệt. |
| **QT4** | Người duyệt hợp lệ | Có quyền `Duyet:ChungTu` ở một phân công bao trùm nơi của phiếu. Không có ai thì chuông báo cho chủ. |
| **QT5** | Một chỗ đổi tồn | Mọi thay đổi số lượng đi qua `GhiKho`: khóa dòng tồn, không cho âm, tính giá vốn bình quân, ghi một dòng sổ kho. Tồn luôn bằng tổng sổ kho. |
| **QT6** | Hai người bấm cùng lúc | Khóa bản ghi rồi kiểm lại trạng thái. Người thứ hai nhận câu “Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu.” hoặc “Đơn đã được xử lý. Xem lại trạng thái mới của đơn.” |
| **QT7** | Tất cả hoặc không gì | Một thao tác ghi nhiều bảng nằm trong một giao dịch cơ sở dữ liệu. Lỗi giữa chừng thì không dòng nào được ghi. |
| **QT8** | Giá và tiền | Một giá ở mọi cửa hàng, đã gồm thuế, tính bằng đồng nguyên. Máy chủ luôn đọc lại giá, không tin số gửi từ trình duyệt. |
| **QT9** | Không xóa lịch sử | Thứ đã có chứng từ thì không xóa được, chỉ tắt hoạt động. |
| **QT10** | Giờ | Lưu giờ quốc tế, hiển thị và cắt ngày theo giờ Việt Nam. |
| **QT11** | Chuông báo | Thông báo hiện ở biểu tượng chuông trong trang quản trị, kèm nút mở đúng phiếu hoặc đơn. |

## 7. Đặc tả từng ca

<a id="nhom-1"></a>
## Nhóm 1 · Nền: tổ chức, tài khoản, quyền

<a id="uc-101"></a>
### UC-101 · Đăng nhập, đăng xuất

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Mọi tài khoản: khách và nhân viên |
| **Vào từ** | `/login`; hoặc tự chuyển tới khi mở trang cần đăng nhập |
| **Điều kiện trước** | Có tài khoản đang hoạt động |
| **Kết quả** | Có phiên đăng nhập, về trang chủ hoặc trang đang định mở |
| **Khi thất bại** | Không có phiên nào được tạo |

**Luồng chính**

1. Người dùng nhập email và mật khẩu, có thể chọn ghi nhớ đăng nhập.
2. Hệ thống tìm tài khoản đang hoạt động có email đó và so mật khẩu.
3. Tài khoản không bật xác thực hai lớp thì được vào ngay.
4. Khách ở lại trang web. Nhân viên mở `/admin` để vào trang quản trị.
5. Khi xong việc, người dùng bấm đăng xuất; phiên bị hủy.

**Luồng khác và lỗi**

- **1a. Dùng khóa truy cập:** người dùng chọn khóa đã lưu trên máy thay cho mật khẩu, xác nhận bằng vân tay hoặc khuôn mặt, rồi sang bước 4.
- **2a. Sai email hoặc mật khẩu:** báo chung một câu, không cho biết email có tồn tại hay không.
- **2b. Tài khoản đã tắt:** xử lý như sai thông tin.
- **2c. Nhập sai quá 5 lần trong một phút** (tính theo email và địa chỉ mạng): phải chờ hết phút.
- **3a. Có bật hai lớp:** hệ thống hỏi mã 6 số từ ứng dụng xác thực hoặc một mã khôi phục. Tối đa 5 lần mỗi phút.
- **4a. Người không phải nhân viên mở `/admin`:** bị từ chối. Muốn vào phải đang làm việc và có ít nhất một phân công.
- **5a. Tài khoản bị tắt khi đang dùng:** lần bấm kế tiếp bị đăng xuất.

**Liên quan:** `FortifyServiceProvider`, `User::canAccessPanel`, `AppServiceProvider` (bỏ qua tài khoản đã tắt). Kiểm thử: `AuthenticationTest`, `TwoFactorChallengeTest`.

<a id="uc-102"></a>
### UC-102 · Đặt lại mật khẩu

| | |
|---|---|
| **Trạng thái** | Đã có. Gửi thư ra ngoài chờ máy chủ thật (VH-01) |
| **Tác nhân** | Mọi tài khoản; phụ: Dịch vụ thư |
| **Vào từ** | Liên kết quên mật khẩu ở trang đăng nhập |
| **Điều kiện trước** | Còn vào được hộp thư đã đăng ký |
| **Kết quả** | Mật khẩu mới có hiệu lực, mật khẩu cũ không dùng được |
| **Khi thất bại** | Mật khẩu cũ giữ nguyên |

**Luồng chính**

1. Người dùng nhập email.
2. Hệ thống gửi thư có liên kết đặt lại, dùng một lần và có hạn.
3. Người dùng mở liên kết, nhập mật khẩu mới hai lần.
4. Hệ thống lưu mật khẩu mới và đưa về trang đăng nhập.

**Luồng khác và lỗi**

- **3a. Liên kết hết hạn hoặc đã dùng:** báo lỗi, người dùng yêu cầu thư mới từ bước 1.
- **3b. Mật khẩu yếu hoặc hai lần nhập khác nhau:** báo ngay tại ô, chưa lưu.
- **Nhân viên không còn vào được email:** quản lý đặt mật khẩu mới ở [UC-107](#uc-107).

**Quy tắc:** trên máy chủ thật, mật khẩu tối thiểu 12 ký tự, có chữ hoa, chữ thường, số và ký hiệu.
**Liên quan:** `ResetUserPassword`. Kiểm thử: `PasswordResetTest`.

<a id="uc-103"></a>
### UC-103 · Bảo mật tài khoản

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Mọi tài khoản |
| **Vào từ** | `/settings/security` |
| **Điều kiện trước** | Đã đăng nhập; hệ thống hỏi lại mật khẩu trước các thao tác nhạy cảm |
| **Kết quả** | Mật khẩu, xác thực hai lớp hoặc khóa truy cập được đổi |
| **Khi thất bại** | Cấu hình bảo mật giữ nguyên |

**Luồng chính: đổi mật khẩu**

1. Người dùng nhập mật khẩu hiện tại và mật khẩu mới hai lần.
2. Hệ thống kiểm mật khẩu hiện tại, lưu mật khẩu mới.
3. Các máy khác đang đăng nhập bằng tài khoản này bị đăng xuất.

**Luồng khác và lỗi**

- **A. Bật xác thực hai lớp:** quét mã bằng ứng dụng xác thực, nhập mã 6 số để xác nhận, rồi cất các mã khôi phục. Chưa nhập đúng mã thì chưa có hiệu lực.
- **B. Tắt xác thực hai lớp:** nhập lại mật khẩu rồi tắt.
- **C. Thêm hoặc xóa khóa truy cập:** đặt tên cho khóa, xác nhận trên thiết bị. Tối đa 10 lần thử mỗi phút.
- **1a. Mật khẩu hiện tại sai:** báo tại ô, không đổi gì.

**Liên quan:** kiểm thử `Settings/SecurityTest`, `PasswordConfirmationTest`.

<a id="uc-104"></a>
### UC-104 · Chọn nơi đang làm

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Nhân viên |
| **Vào từ** | Ô "Đang làm ở" ở đầu trang quản trị |
| **Điều kiện trước** | Có từ hai phân công trở lên thì ô này mới có ý nghĩa |
| **Kết quả** | Phạm vi dữ liệu và quyền đổi theo nơi vừa chọn |
| **Khi thất bại** | Giữ nơi đang làm cũ |

**Luồng chính**

1. Vừa vào trang quản trị, hệ thống chọn sẵn phân công ở cấp cao nhất.
2. Nhân viên mở ô chọn, thấy các nơi mình được phân công.
3. Nhân viên chọn một nơi.
4. Hệ thống lưu nơi đó vào phiên đăng nhập, nạp lại vai trò tương ứng và về bảng tổng quan.

**Luồng khác và lỗi**

- **3a. Gửi mã một nơi không được phân công:** bị từ chối (mã lỗi 403).
- **Phân công bị gỡ khi đang làm:** lần mở trang kế tiếp, hệ thống tự chọn phân công còn lại; hết phân công thì không vào được trang quản trị.

**Quy tắc:** một người có thể là quản lý ở cửa hàng A và thu ngân ở cửa hàng B. Đổi nơi đang làm là đổi luôn vai trò. Xem QT1.
**Liên quan:** `POST admin/active-unit/{id}`, `SwitchActiveOrgUnitController`, `SetActiveOrgUnit`. Kiểm thử: `OrgScopeTest`.

<a id="uc-105"></a>
### UC-105 · Quản lý cây đơn vị

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý (trong phạm vi), Chủ; Kế toán chỉ xem |
| **Vào từ** | Tổ chức › Cơ cấu tổ chức (`/admin/org-units`) |
| **Điều kiện trước** | Có quyền đơn vị ở nơi đang làm |
| **Kết quả** | Đơn vị được thêm, sửa, tắt hoặc xóa trong cây |
| **Khi thất bại** | Cây đơn vị không đổi |

**Luồng chính: thêm đơn vị**

1. Người dùng chọn loại: chuỗi, vùng, tỉnh, cửa hàng hoặc kho.
2. Hệ thống chỉ liệt kê những đơn vị cha hợp lệ với loại đó và nằm trong phạm vi.
3. Người dùng chọn đơn vị cha, nhập tên, mã ngắn không trùng (ví dụ `A01`), điện thoại, địa chỉ.
4. Với cửa hàng, dán tọa độ lấy từ Google Maps để trang web tìm được cửa hàng gần khách.
5. Người dùng lưu. Đơn vị có mặt trong cây và trong ô "Thuộc đơn vị" của đơn vị khác.

**Luồng khác và lỗi**

- **2a. Đặt sai chỗ trong cây:** từ chối, báo loại này “không thể đặt dưới đơn vị này.”
- **3a. Mã trùng:** báo tại ô.
- **4a. Tọa độ sai dạng:** “Tọa độ phải có dạng "vĩ độ, kinh độ", ví dụ 21.0285, 105.8542.”
- **A. Sửa đơn vị:** đổi được mọi thứ trừ loại: “Không được đổi loại của đơn vị đã tạo.”
- **B. Tạo doanh nghiệp gốc thứ hai:** “Chỉ có một doanh nghiệp gốc.”
- **C. Ngừng hoạt động:** tắt "Đang hoạt động". Đơn vị không nhận phân công, phiếu hay đơn mới; lịch sử giữ nguyên.
- **D. Xóa đơn vị còn đơn vị con, nhân viên hoặc cửa hàng gắn:** “Không thể xóa đơn vị đang có đơn vị con, nhân viên hoặc cửa hàng gắn vào. Hãy tắt hoạt động thay vì xóa.”
- **E. Xóa đơn vị đã có tồn hoặc chứng từ:** “Không xóa được: đơn vị đã có tồn kho hoặc chứng từ. Hãy tắt "Đang hoạt động".”

**Quy tắc: loại cha hợp lệ**

| Loại | Được đặt dưới |
|---|---|
| Doanh nghiệp | Không có cha, chỉ một |
| Chuỗi, Tỉnh | Doanh nghiệp |
| Vùng, Cửa hàng, Kho | Doanh nghiệp, Chuỗi hoặc Vùng |

Quản lý tỉnh chỉ sửa được cửa hàng gắn tỉnh mình, không thêm hay xóa. Không ai xóa được nơi mình đang làm.
**Liên quan:** mở rộng bởi [UC-106](#uc-106). `OrgUnit`, `OrgUnitPolicy`. Kiểm thử: `DatDonViTrongCayTest`, `QuanLyTinhTest`.

<a id="uc-106"></a>
### UC-106 · Gắn cửa hàng vào tỉnh

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ |
| **Vào từ** | Ô "Tỉnh / Thành phố" ở màn hình sửa cửa hàng |
| **Điều kiện trước** | Đã có đơn vị loại Tỉnh |
| **Kết quả** | Quản lý tỉnh thấy cửa hàng đó, dù cửa hàng thuộc chuỗi nào |
| **Khi thất bại** | Cửa hàng giữ tỉnh cũ |

**Luồng chính**

1. Chủ mở cửa hàng, chọn tỉnh.
2. Chủ lưu. Quản lý tỉnh đó thấy cửa hàng ngay ở lần mở trang kế tiếp.

**Luồng khác và lỗi**

- **1a. Đơn vị không phải cửa hàng:** “Chỉ cửa hàng gắn được vào một đơn vị tỉnh.”
- **1b. Người khác chủ:** ô bị khóa. Nếu cho quản lý tự đổi tỉnh, họ có thể đẩy cửa hàng ra khỏi tầm nhìn của quản lý tỉnh.
- **1c. Bỏ trống tỉnh:** quản lý tỉnh không còn thấy cửa hàng này.

**Liên quan:** cột `province_id`. Kiểm thử: `QuanLyTinhTest`.

<a id="uc-107"></a>
### UC-107 · Quản lý nhân viên

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý (trong phạm vi), Chủ; Kế toán chỉ xem |
| **Vào từ** | Tổ chức › Nhân viên (`/admin/staff`) |
| **Điều kiện trước** | Quản lý được **mọi** phân công của nhân viên đó |
| **Kết quả** | Có tài khoản nhân viên kèm hồ sơ và phân công |
| **Khi thất bại** | Không tạo hoặc không đổi tài khoản |

**Luồng chính: thêm nhân viên**

1. Người quản lý nhập họ tên, email đăng nhập, mật khẩu ban đầu.
2. Hệ thống điền sẵn mã nhân viên kế tiếp (dạng `NV0007`), sửa được.
3. Người quản lý nhập số CCCD, ngày cấp, nơi cấp nếu có.
4. Người quản lý thêm ít nhất một phân công, xem [UC-108](#uc-108).
5. Người quản lý lưu. Nhân viên đăng nhập được ngay.

**Luồng khác và lỗi**

- **1a. Email đã dùng:** báo tại ô.
- **2a. Mã trùng:** “Mã nhân viên này đã được dùng.”
- **3a. CCCD sai:** “Số CCCD phải gồm đúng 12 chữ số.” Ngày cấp trong tương lai: “Ngày cấp không được sau hôm nay.”
- **A. Nhân viên nghỉ việc:** tắt "Đang làm việc". Người đó bị đăng xuất, lịch sử còn nguyên.
- **B. Xóa nhân viên đã có đơn hoặc phiếu:** “Không xóa được: nhân viên đã có đơn hàng hoặc chứng từ. Hãy tắt "Đang làm việc".”
- **C. Tự sửa phân công của mình:** “Không thể tự đổi phân công của chính mình.”
- **D. Nhân viên có một phân công ngoài phạm vi:** không sửa được cả hồ sơ, phải nhờ cấp trên bao trùm mọi nơi.

**Quy tắc:** số CCCD mã hóa khi lưu. Chỉ người sửa được nhân viên đó và chính nhân viên đó xem được.
**Liên quan:** gồm [UC-108](#uc-108). `UserResource`, `UserPolicy`. Kiểm thử: `StaffProfileTest`, `PhanCongDonViTest`.

<a id="uc-108"></a>
### UC-108 · Phân công nhân viên

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý, Chủ |
| **Vào từ** | Phần "Phân công" trong màn hình nhân viên |
| **Điều kiện trước** | Người phân công có quyền ở nơi đó |
| **Kết quả** | Nhân viên có một vai trò ở mỗi nơi được gán; nhật ký ghi "Đổi phân công" |
| **Khi thất bại** | Phân công cũ giữ nguyên |

**Luồng chính**

1. Người quản lý bấm "Thêm nơi làm".
2. Hệ thống chỉ hiện nơi làm trong phạm vi và vai trò người này được phép gán.
3. Người quản lý chọn nơi làm và vai trò, lưu.
4. Hệ thống kiểm lại ở máy chủ, ghi phân công và nhật ký ai đổi.

**Luồng khác và lỗi**

- **2a. Gán vai trò vượt quyền** (gửi thẳng dữ liệu): “Bạn không được phân công vai trò này tại đơn vị này.”
- **2b. Nơi đã ngừng hoạt động:** báo tên nơi đó “đã ngừng hoạt động nên không phân công thêm được.” Phân công cũ ở đó vẫn hiện, kèm chữ "(đã ngừng hoạt động)".
- **3a. Gán hai vai trò ở cùng một nơi:** không được, mỗi nơi một vai trò.

**Quy tắc: ai gán được gì**

- Chủ chỉ đặt ở đơn vị gốc, và chỉ chủ mới bổ nhiệm được chủ.
- Quyền của vai trò được gán phải nằm trong quyền của người gán. Thu ngân không thể tạo ra quản lý.
- Vai trò ngang mình chỉ gán được ở đơn vị con, không gán ở chính nơi mình đang quản lý.

**Liên quan:** `User::canAssign`, bảng `staff_assignments`. Kiểm thử: `PhanCongDonViTest`, `OrgScopeTest`.

<a id="uc-109"></a>
### UC-109 · Quản lý vai trò và quyền

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ |
| **Vào từ** | `/admin/shield/roles` |
| **Điều kiện trước** | Đăng nhập với vai trò chủ |
| **Kết quả** | Vai trò mới hoặc bộ quyền mới có hiệu lực cho mọi người giữ vai trò đó |
| **Khi thất bại** | Bộ quyền giữ nguyên |

**Luồng chính**

1. Chủ mở danh sách vai trò: Chủ doanh nghiệp, Quản lý, Thu ngân, Thủ kho, Kế toán và các vai trò tự tạo.
2. Chủ tạo vai trò mới hoặc mở một vai trò.
3. Chủ đánh dấu quyền theo từng màn hình và quyền riêng: xử lý đơn, tra cứu hóa đơn, duyệt chứng từ, chọn hàng, tồn đầu kỳ.
4. Chủ lưu. Quyền mới áp dụng từ lần mở trang kế tiếp.

**Luồng khác và lỗi**

- **A. Xóa vai trò đang có người giữ:** bị từ chối; phải chuyển người đó sang vai trò khác trước.
- **B. Cấp quyền soạn bài cho nhân viên:** họ còn phải có phân công ở đơn vị gốc mới sửa được danh mục và nội dung.
- **C. Bỏ quyền nền của Quản lý** (ví dụ quyền xử lý đơn): quản lý không còn bổ nhiệm được Thu ngân, vì quyền của vai trò được gán phải nằm trong quyền người gán.

**Quy tắc:** chạy lại `RoleSeeder` sẽ đưa vai trò mẫu về bộ quyền mặc định, nên thay đổi bằng tay trên vai trò mẫu cần ghi lại.
**Liên quan:** `RolePolicy`, `config/filament-shield.php`.

<a id="uc-110"></a>
### UC-110 · Đặt mã PIN duyệt

| | |
|---|---|
| **Trạng thái** | Đã bỏ (chủ chốt 25/12/2026) |

Mã PIN làm chậm việc bán hàng nên chủ bỏ. Giảm giá vượt ngưỡng và hủy đơn đã thu tiền không cần duyệt trước nữa, xem [UC-407](#uc-407).

<a id="uc-111"></a>
### UC-111 · Cài đặt vận hành

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ |
| **Vào từ** | Hệ thống › Cài đặt (`/admin/settings`) |
| **Điều kiện trước** | Có quyền `View:ManageBusinessSettings` |
| **Kết quả** | Mức mới áp dụng cho các thao tác từ lúc lưu |
| **Khi thất bại** | Mức cũ giữ nguyên |

**Luồng chính**

1. Chủ mở trang cài đặt, thấy năm nhóm: trang web bán hàng, tài khoản nhận chuyển khoản, ngưỡng cần duyệt, tích điểm, hạng thành viên.
2. Chủ sửa số và lưu.

**Quy tắc: giá trị mặc định và nơi dùng**

| Cài đặt | Mặc định | Dùng ở | Đang có tác dụng |
|---|---|---|---|
| Nhận đơn trên trang web | Tắt | [UC-504](#uc-504), [UC-505](#uc-505) | Có |
| Nhắc cửa hàng khi đơn chờ xác nhận quá | 60 phút | [UC-514](#uc-514) | Có |
| Tài khoản nhận chuyển khoản (chỉ chủ thấy và đổi, có nhật ký) | Trống | [UC-405](#uc-405) | Có |
| Thu ngân giảm giá vượt … phải ghi lý do và báo quản lý | 10% | [UC-406](#uc-406) | Chưa, chờ QUAY-07 |
| Phiếu nhập vượt … phải duyệt | 20.000.000đ | [UC-305](#uc-305) | Có |
| Số tiền mua được 1 điểm | 10.000đ | [UC-605](#uc-605) | Có |
| 1 điểm đổi được | 100đ | [UC-606](#uc-606) | Có |
| Mốc Bạc, Vàng, Kim cương | 5, 20, 50 triệu trong 12 tháng | [UC-607](#uc-607) | Có |

Đổi hạn mức phiếu nhập không tác động tới phiếu đã hoàn thành.
**Liên quan:** `ManageBusinessSettings`, `BusinessSettings`. Kiểm thử: `CongTacNhanDonTest`.

<a id="uc-112"></a>
### UC-112 · Xem và sửa thông tin của mình

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Mọi tài khoản |
| **Vào từ** | `/settings/profile`, `/settings/appearance` |
| **Điều kiện trước** | Đã đăng nhập |
| **Kết quả** | Tên, email hoặc giao diện sáng tối được đổi |
| **Khi thất bại** | Thông tin cũ giữ nguyên |

**Luồng chính**

1. Người dùng sửa họ tên hoặc email và lưu.
2. Nhân viên xem thêm mã nhân viên, số CCCD, ngày cấp, nơi cấp của chính mình, chỉ đọc: “Cần sửa thông tin này thì báo quản lý của bạn.”

**Luồng khác và lỗi**

- **1a. Đổi email:** phải nhập mật khẩu hiện tại, rồi xác nhận lại email mới. Lý do: ai giữ email thì lấy được tài khoản qua thư đặt lại mật khẩu.
- **1b. Email đã có người dùng:** báo tại ô.

**Liên quan:** khách sửa số điện thoại, địa chỉ ở [UC-601](#uc-601). Kiểm thử: `ProfileUpdateTest`, `EmailVerificationTest`.

<a id="uc-113"></a>
### UC-113 · Chấm công

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Mọi nhân viên có phân công; quản lý sửa giờ |
| **Vào từ** | `/tai-khoan`, `/tai-khoan/cham-cong`, `/admin/bang-cong` |
| **Điều kiện trước** | Tài khoản còn hoạt động, có phân công ở nơi đang làm |
| **Kết quả** | Một lượt có giờ vào, giờ về, nơi làm |
| **Khi thất bại** | Không ghi lượt nào, giờ cũ giữ nguyên |

**Luồng chính**

1. Nhân viên bấm "Vào làm" ở khối "Công việc của tôi". Hệ thống ghi giờ máy chủ, nơi đang làm và địa chỉ mạng.
2. Hết giờ, nhân viên bấm "Tan làm" và thấy số giờ của lượt.
3. Nhân viên xem bảng công tháng của mình.

**Luồng khác và lỗi**

- **1a. Đang có lượt chưa tan, kể cả bấm từ máy khác:** từ chối, nêu nơi và giờ của lượt đó.
- **2a. Quên tan làm:** quản lý mở `/admin/bang-cong`, bấm "Sửa giờ", nhập giờ và lý do. Giờ về phải sau giờ vào, không ở tương lai, không chồng lượt khác.
- **2b. Quản lý sửa giờ của mình hoặc của người ngoài phạm vi:** từ chối.

**Liên quan:** `ChamCong`, `BangCong`, quyền `ChamCong:Sua`, bảng `cham_cong`. Kiểm thử: `ChamCongTest`, `GhiKhoCungLucTest`.

<a id="nhom-2"></a>
## Nhóm 2 · Sản phẩm

<a id="uc-201"></a>
### UC-201 · Quản lý nhóm hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ, đang làm ở đơn vị gốc |
| **Vào từ** | Hàng hóa › Nhóm hàng (`/admin/nhom-hang`) |
| **Điều kiện trước** | Không có |
| **Kết quả** | Cây nhóm hàng đổi; trang web đổi theo |
| **Khi thất bại** | Cây nhóm giữ nguyên |

**Luồng chính**

1. Chủ nhập tên nhóm; đường dẫn tự sinh từ tên, bỏ dấu.
2. Chủ chọn nhóm cha hoặc để “Không có (nhóm cấp 1)”.
3. Chủ lưu.

**Luồng khác và lỗi**

- **1a. Đường dẫn trùng:** “Đường dẫn này đã được dùng.” Sai dạng: “Đường dẫn chỉ gồm chữ thường không dấu, số và gạch ngang.”
- **2a. Chọn chính nó hoặc nhóm con của nó làm cha:** không có trong danh sách chọn.
- **A. Xóa nhóm còn hàng hoặc nhóm con:** “Không xóa được: nhóm còn sản phẩm hoặc nhóm con.”

**Liên quan:** thêm nhanh nhóm mới ngay trong màn hình sản phẩm. `NhomHangResource`. Kiểm thử: `ProductAdminTest`.

<a id="uc-202"></a>
### UC-202 · Tạo sản phẩm và biến thể

| | |
|---|---|
| **Trạng thái** | Đã có, chờ chủ nghiệm thu |
| **Tác nhân** | Chủ, đang làm ở đơn vị gốc |
| **Vào từ** | Hàng hóa › Sản phẩm › thêm mới (`/admin/san-pham/create`) |
| **Điều kiện trước** | Có ít nhất một nhóm hàng, hoặc tạo ngay tại chỗ |
| **Kết quả** | Có sản phẩm và ít nhất một biến thể, mỗi biến thể một mã hàng, một giá |
| **Khi thất bại** | Không ghi sản phẩm lẫn biến thể nào |

**Luồng chính**

1. Chủ nhập tên. Đường dẫn trang web tự sinh từ tên.
2. Chủ soạn mô tả có định dạng, chèn ảnh.
3. Hàng một loại: điền đúng một dòng ở thẻ "Giá và biến thể" gồm mã hàng, mã vạch, giá bán.
4. Chủ chọn thuế suất (mặc định 10%, giá bán đã gồm thuế) và số tháng bảo hành (0 là không bảo hành).
5. Chủ chọn nhóm hàng, ảnh đại diện, bộ ảnh; kéo để sắp thứ tự.
6. Chủ xem trước cách hiển thị trên Google, sửa tiêu đề và mô tả nếu cần.
7. Chủ chọn cách lưu: "Lưu nháp", "Lưu chờ duyệt", "Đăng" hoặc "Hẹn giờ đăng".
8. Hệ thống kiểm toàn bộ và ghi trong một lần.

**Luồng khác và lỗi**

- **3a. Hàng nhiều màu, cỡ:** sang thẻ "Thuộc tính", nhập tối đa hai thuộc tính và các giá trị, giá chung, đầu mã hàng, rồi bấm "Tạo biến thể". Hệ thống tạo đủ tổ hợp, bỏ qua tổ hợp đã có, và sinh mã dạng `AT001-DO-M`.
- **3b. Thiếu giá trị:** “Nhập tên và ít nhất một giá trị cho thuộc tính 1.”
- **3c. Hai biến thể trùng tổ hợp:** “Có hai biến thể trùng tổ hợp thuộc tính.”
- **3d. Không có thuộc tính mà nhiều dòng:** “Sản phẩm không có thuộc tính chỉ được có một biến thể.”
- **3e. Mã trùng:** “Mã hàng này đã được dùng.” hoặc “Mã vạch này đã được dùng.”
- **5a. Chưa có ảnh trong kho:** tải lên ngay tại chỗ, ảnh vào kho ảnh chung ([UC-204](#uc-204)).
- **7a. Hẹn giờ:** chọn thời điểm tương lai; tới giờ trang web tự hiện, không cần ai bấm.

**Quy tắc**

- Thuế suất: 0%, 5%, 8%, 10%, không chịu thuế (`KCT`), không kê khai (`KKKNT`).
- Tạo sản phẩm chưa làm cửa hàng nào có hàng. Muốn bán phải có tồn qua [UC-303](#uc-303), [UC-305](#uc-305) hoặc [UC-301](#uc-301) rồi nhập hàng.

**Liên quan:** `SanPhamForm`, `LuuSanPham`, bảng `san_pham`, `bien_the`. Kiểm thử: `ThemSanPhamTest`, `ProductAdminTest`.

<a id="uc-203"></a>
### UC-203 · Sửa, đăng, hẹn giờ, ngừng bán

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ, đang làm ở đơn vị gốc |
| **Vào từ** | Mở một sản phẩm trong danh sách |
| **Điều kiện trước** | Sản phẩm đã có |
| **Kết quả** | Trang web và quầy đổi theo ngay |
| **Khi thất bại** | Sản phẩm giữ nguyên |

**Luồng chính**

1. Chủ tìm sản phẩm theo tên, nhóm, trạng thái.
2. Chủ sửa nội dung, giá hoặc biến thể rồi bấm "Cập nhật".
3. Hệ thống lưu và làm mới danh mục trang web.
4. Chủ bấm "Xem trên web" để kiểm tra.

**Luồng khác và lỗi**

- **2a. Đổi giá:** áp dụng cho lần bán sau. Đơn cũ giữ giá lúc đặt.
- **2b. Khách đang có món trong giỏ khi giá đổi:** tới lúc đặt sẽ được nhắc xem lại tổng tiền.
- **2c. Bỏ một biến thể đã lưu:** không xóa được, chỉ tắt "Đang bán".
- **A. Ngừng bán cả sản phẩm:** tắt "Còn kinh doanh". Sản phẩm ẩn ở cả quầy và trang web; tồn và lịch sử giữ nguyên.
- **B. Gỡ khỏi trang web nhưng vẫn bán tại quầy:** chuyển trạng thái về bản nháp.
- **C. Xóa sản phẩm đã có chứng từ:** “Không xóa được: sản phẩm đã có tồn kho hoặc chứng từ. Hãy tắt "Còn kinh doanh".”

**Quy tắc: hàng hiện trên trang web khi** trạng thái là "Đã đăng", thời điểm đăng đã tới, còn kinh doanh và có biến thể đang bán.
**Liên quan:** `DanhMucWeb::sanPhamDangBan`. Kiểm thử: `ProductAdminTest`, `StorefrontTest`, `DanhMucDemTest`.

<a id="uc-204"></a>
### UC-204 · Quản lý kho ảnh và album

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ, đang làm ở đơn vị gốc |
| **Vào từ** | Hàng hóa › Kho ảnh, Album ảnh |
| **Điều kiện trước** | Không có |
| **Kết quả** | Ảnh dùng lại được cho sản phẩm và bài viết |
| **Khi thất bại** | Không tệp nào được lưu |

**Luồng chính**

1. Chủ bấm "Tải ảnh lên", chọn một hoặc nhiều tệp, chọn album nếu muốn.
2. Hệ thống kiểm loại tệp, dung lượng, kích thước.
3. Hệ thống lưu ảnh và tạo bản thu nhỏ.
4. Chủ ghi chữ mô tả ảnh cho người không nhìn thấy ảnh.

**Luồng khác và lỗi**

- **2a. Sai loại tệp:** “Chỉ nhận ảnh JPG, PNG hoặc WebP.” Tệp đổi đuôi cũng bị phát hiện vì hệ thống đọc nội dung thật.
- **2b. Quá lớn:** tối đa 5 MB và 4096 điểm ảnh mỗi cạnh.
- **A. Xóa ảnh đang dùng:** “Không xóa được: ảnh đang dùng cho sản phẩm hoặc bài viết.”
- **B. Xóa album:** “Ảnh trong album vẫn được giữ trong kho.”

**Liên quan:** `AnhResource`, `AlbumAnhResource`.

<a id="uc-205"></a>
### UC-205 · In tem mã vạch

| | |
|---|---|
| **Trạng thái** | Đã có. Chờ thử với máy in tem và máy quét thật (KHO-15) |
| **Tác nhân** | Người xem được sản phẩm: Thủ kho, Quản lý, Chủ |
| **Vào từ** | Nút in tem ở sản phẩm (`/admin/san-pham/{id}/in-tem`) |
| **Điều kiện trước** | Sản phẩm có biến thể đã lưu |
| **Kết quả** | Trang in tem khổ 50×30 mm, mỗi tem có tên, giá, mã vạch |
| **Khi thất bại** | Không in tem sai |

**Luồng chính**

1. Hệ thống liệt kê các biến thể, lấy mã vạch; chưa có mã vạch thì dùng mã hàng.
2. Người dùng nhập số tem cho từng biến thể.
3. Hệ thống dựng tem theo chuẩn Code 128 và mở hộp in của trình duyệt.
4. Người dùng in, dán, quét thử một tem.

**Luồng khác và lỗi**

- **1a. Mã hàng trùng mã vạch của món khác:** “Mã hàng này trùng mã vạch của biến thể khác.” Biến thể đó không in được, vì quét sẽ ra sai món.
- **1b. Mã có dấu:** “Mã có chữ có dấu hoặc ký tự lạ, máy quét không gõ lại được.”
- **1c. Mã quá dài:** “Mã quá dài so với tem 50×30 mm.”

**Liên quan:** `InTem`. Kiểm thử: `InTemTest`.

<a id="uc-206"></a>
### UC-206 · Nhập sản phẩm và tồn từ tệp

| | |
|---|---|
| **Trạng thái** | Đã có (KHO-14). Mức thuế suất theo danh sách đang có; bảng của kế toán (QĐ-02) chưa chốt |
| **Tác nhân** | Người có quyền tạo sản phẩm; nhập tồn cần thêm quyền nhập tồn đầu kỳ ở đơn vị gốc |
| **Vào từ** | Hàng hóa → Sản phẩm → "Nhập từ tệp" |
| **Điều kiện trước** | Tệp `.xlsx` theo mẫu; nhóm hàng đã có; mã hàng, mã vạch chưa có trên hệ thống |
| **Kết quả** | Đủ sản phẩm (bản nháp), biến thể và tồn như trong tệp |
| **Khi thất bại** | **Không thêm dòng nào** |

**Luồng chính**

1. Chủ tải tệp mẫu về, điền: nhóm hàng, tên, tên và giá trị thuộc tính, mã hàng, mã vạch, giá bán, thuế suất, số tháng bảo hành, số lượng tồn, giá vốn chưa thuế.
2. Chủ tải tệp lên.
3. Hệ thống đọc và hiện bảng xem trước, chưa ghi gì.
4. Không còn lỗi thì nút "Nhập" bật.
5. Chủ xác nhận. Hệ thống ghi tất cả trong một giao dịch; tồn đi qua cùng cách ghi với [UC-303](#uc-303).

**Luồng khác và lỗi**

- **3a. Có dòng sai:** ghi rõ số dòng và lý do; nút "Nhập" vẫn khóa.
- **3b. Mã hàng đã có trên hệ thống:** báo lỗi dòng đó. Ca này không cập nhật sản phẩm cũ.
- **5a. Nhập lại cùng một tệp:** bị từ chối vì trùng mã hàng.

**Liên quan:** `NhapTuTep`, `NhapSanPhamTuTep`, `NhapTonDauKy`. Kiểm thử: `NhapTuTepTest`.

<a id="nhom-3"></a>
## Nhóm 3 · Kho

Mọi ca làm đổi tồn trong nhóm này theo QT5 (một chỗ đổi tồn), QT6 (hai người bấm cùng lúc) và QT7 (tất cả hoặc không gì).

<a id="uc-301"></a>
### UC-301 · Chọn hàng cho cửa hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý, Chủ (quyền `ChonHang:SanPham`) |
| **Vào từ** | Hàng hóa › Chọn hàng cho cửa hàng (`/admin/chon-hang`) |
| **Điều kiện trước** | Có cửa hàng đang hoạt động trong phạm vi |
| **Kết quả** | Cửa hàng có mặt hàng đó với tồn bằng 0, bán được khi hàng về |
| **Khi thất bại** | Không mặt hàng nào được đưa vào |

**Luồng chính**

1. Quản lý chọn cửa hàng. Hệ thống hiện danh mục công ty, đánh dấu "Đã chọn" và "Chưa chọn".
2. Quản lý lọc theo tên, nhóm, chọn nhiều mặt hàng.
3. Quản lý bấm "Đưa vào cửa hàng" và xác nhận.
4. Hệ thống tạo dòng tồn bằng 0 cho từng mặt hàng, báo số mặt hàng đã đưa vào.

**Luồng khác và lỗi**

- **2a. Chọn quá nhiều:** “Chọn từ 1 đến 500 mặt hàng.”
- **3a. Mặt hàng vừa ngừng bán:** “Có mặt hàng không còn bán. Tải lại trang rồi chọn lại.”
- **3b. Cửa hàng vừa bị tắt:** “Chỉ làm được với cửa hàng đang hoạt động.”
- **4a. Đã có sẵn cả:** “Các mặt hàng này đã có ở cửa hàng.”

**Quy tắc:** đưa vào rồi chưa bỏ ra được. Không bán tiếp thì để hết tồn và không nhập thêm.
**Liên quan:** `ChonSanPham`. Kiểm thử: `ChonSanPhamTest`, `ChonHangManHinhTest`.

<a id="uc-302"></a>
### UC-302 · Đặt mức tồn tối thiểu

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý, Chủ |
| **Vào từ** | Hàng hóa › Mức tồn tối thiểu (`/admin/muc-ton`) |
| **Điều kiện trước** | Mặt hàng đã được đưa vào cửa hàng |
| **Kết quả** | Hàng còn bằng hoặc dưới mức thì hiện "Sắp hết" ở đây và ở bảng tổng quan |
| **Khi thất bại** | **Không dòng nào được lưu**, màn hình giữ số vừa gõ |

**Luồng chính**

1. Quản lý chọn cửa hàng, thấy từng mặt hàng với số còn và mức hiện tại.
2. Quản lý gõ mức cho nhiều dòng; dòng đã sửa có chữ "Chưa lưu".
3. Quản lý bấm lưu một lần cho mọi dòng đã sửa.

**Luồng khác và lỗi**

- **2a. Số không hợp lệ:** “Mức tồn tối thiểu là số nguyên từ 0 đến 1.000.000.”
- **3a. Có dòng sai:** hệ thống nêu tên những dòng cần sửa, chưa lưu dòng nào.
- **3b. Chưa sửa gì:** “Chưa sửa dòng nào.”

**Quy tắc:** mức 0 là không cảnh báo.
**Liên quan:** `ChonSanPham`, cột `ton_toi_thieu`. Kiểm thử: `MucTonManHinhTest`.

<a id="uc-303"></a>
### UC-303 · Nhập tồn đầu kỳ

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ (từng sản phẩm, đang làm ở đơn vị gốc; hoặc từ tệp); quản lý của đơn vị hoặc cấp trên (từ tệp) |
| **Vào từ** | Nút "Nhập tồn đầu kỳ" ở trang sửa sản phẩm, hoặc **Kho → Nhập tồn đầu kỳ** (tệp `.xlsx`, `Kho/Actions/NhapTonTuTep`) |
| **Điều kiện trước** | Mặt hàng **chưa từng** nhập xuất ở nơi đó |
| **Kết quả** | Có tồn và giá vốn ban đầu, sổ kho có dòng đầu tiên |
| **Khi thất bại** | Không ghi tồn cho biến thể nào |

**Luồng chính**

1. Chủ chọn cửa hàng hoặc kho.
2. Hệ thống liệt kê những biến thể chưa có nhập xuất ở nơi đó.
3. Chủ nhập số lượng và giá vốn một cái, chưa thuế. Để 0 nếu không nhập.
4. Chủ bấm "Xác nhận ghi tồn".
5. Hệ thống lập một phiếu loại `ton_dau_ky` ở trạng thái hoàn thành và ghi tồn.

**Luồng khác và lỗi**

- **2a. Mọi biến thể đã có nhập xuất:** “Mọi biến thể đã có nhập xuất ở nơi này.” Muốn sửa số thì kiểm kê ([UC-311](#uc-311)).
- **3a. Thiếu giá vốn:** “Nhập số lượng lớn hơn 0 và giá vốn không âm.” Hàng tặng phải gõ rõ giá vốn 0.
- **4a. Vừa có người nhập trước:** “Có biến thể đã có nhập xuất ở đơn vị này, không nhập tồn đầu kỳ được nữa.”

**Quy tắc:** mỗi biến thể ở mỗi nơi chỉ một lần, vì giá vốn đầu kỳ là gốc của mọi lần tính bình quân về sau.
**Liên quan:** `NhapTonDauKy`, `GhiKho`. Kiểm thử: `ProductAdminTest`, `GhiKhoTest`.

<a id="uc-304"></a>
### UC-304 · Quản lý nhà cung cấp

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Kế toán, Chủ, đang làm ở đơn vị gốc; Thủ kho chỉ xem |
| **Vào từ** | Kho › Nhà cung cấp (`/admin/nha-cung-cap`) |
| **Điều kiện trước** | Không có |
| **Kết quả** | Nhà cung cấp chọn được khi lập phiếu nhập |
| **Khi thất bại** | Danh sách giữ nguyên |

**Luồng chính**

1. Kế toán nhập tên, số điện thoại, địa chỉ, mã số thuế, ghi chú.
2. Kế toán lưu.
3. Danh sách hiện cột "Còn nợ" cho người được xem công nợ.

**Luồng khác và lỗi**

- **A. Ngừng hợp tác:** tắt "Đang hoạt động". Phiếu nhập mới không chọn được nữa, công nợ cũ vẫn trả được.
- **B. Xóa nhà cung cấp đã có chứng từ** (chỉ chủ có nút xóa): “Không xóa được: nhà cung cấp đã có phiếu nhập hoặc phiếu chi. Hãy tắt "Đang hoạt động".”

**Quy tắc:** nhà cung cấp dùng chung toàn công ty nên chỉ thêm, sửa ở đơn vị gốc.
**Liên quan:** `NhaCungCapResource`, `NhaCungCapPolicy`. Kiểm thử: `NhaCungCapTest`.

<a id="uc-305"></a>
### UC-305 · Lập phiếu nhập hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thủ kho, Quản lý, Chủ |
| **Vào từ** | Kho › Phiếu nhập hàng › "Lập phiếu nhập" |
| **Điều kiện trước** | Có nhà cung cấp đang hoạt động; nơi nhận là cửa hàng hoặc kho đang hoạt động trong phạm vi |
| **Kết quả** | Hàng vào kho và nợ nhà cung cấp tăng; hoặc phiếu chờ duyệt |
| **Khi thất bại** | Tồn không đổi, phiếu giữ ở bản nháp |

**Luồng chính**

1. Thủ kho chọn nơi nhận và nhà cung cấp.
2. Thủ kho quét mã từng món. Quét lần nữa thì số lượng cộng 1.
3. Thủ kho sửa số lượng, nhập **giá chưa thuế**; thuế suất lấy sẵn từ sản phẩm.
4. Hệ thống tính tiền hàng, thuế, tổng tiền ngay trên màn hình.
5. Thủ kho bấm "Lưu nháp". Phiếu nằm ở `ban_nhap`, sửa thoải mái.
6. Thủ kho bấm "Hoàn thành" và xác nhận.
7. Hệ thống tính lại tổng ở máy chủ rồi so với hạn mức (mặc định 20.000.000đ, gồm thuế).
8. Không vượt hạn mức: cộng tồn, tính lại giá vốn bình quân, phiếu thành `hoan_thanh`: “Đã nhập hàng vào kho.”

**Luồng khác và lỗi**

- **2a. Quét không ra:** báo không tìm thấy mặt hàng đang bán khớp mã. Nhiều món cùng khớp thì hiện danh sách để chọn.
- **2b. Quét rất nhanh:** mọi lượt quét được xếp hàng và xử lý đủ, không rơi lượt nào.
- **3a. Hai dòng cùng một món:** “Mỗi mặt hàng chỉ một dòng, hãy gộp lại.”
- **5a. Không có dòng nào:** “Phiếu phải có ít nhất một dòng hàng.”
- **5b. Nhà cung cấp vừa ngừng:** “Nhà cung cấp không tồn tại hoặc đã ngừng hợp tác.”
- **7a. Vượt hạn mức:** phiếu thành `cho_duyet`, hàng **chưa** vào kho, chuông báo người duyệt: “Phiếu vượt hạn mức, đã chuyển chờ duyệt. Hàng chưa vào kho.” Tiếp ở [UC-306](#uc-306).
- **8a. Người khác vừa hoàn thành phiếu:** câu báo ở QT6, tồn chỉ cộng một lần.

**Quy tắc**

- Tối đa 500 dòng; số lượng 1 đến 1.000.000; giá 0 đến 1 tỷ.
- Giá vốn là giá chưa thuế. Thuế làm tròn theo từng nhóm thuế suất, đúng cách hóa đơn đỏ tính.
- Phiếu hoàn thành không sửa, không xóa. Nhập sai số thì kiểm kê; giao thiếu thì ghi theo số thực nhận.
- Chưa có cách hủy phiếu nháp lập nhầm, xem [mục 10](#phat-hien).

**Ví dụ:** đang có 10 cái giá vốn 100.000đ, nhập thêm 10 cái giá 120.000đ. Giá vốn mới là 110.000đ.
**Liên quan:** mở rộng bởi [UC-306](#uc-306). `NhapHang`, `GhiKho`, bảng `phieu_nhap_hang`. Kiểm thử: `NhapHangTest`, `PhieuNhapManHinhTest`, `GhiKhoCungLucTest`.

<a id="uc-306"></a>
### UC-306 · Duyệt phiếu nhập vượt hạn mức

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý, Chủ |
| **Vào từ** | Chuông báo, [UC-316](#uc-316) hoặc danh sách phiếu nhập |
| **Điều kiện trước** | Phiếu ở `cho_duyet`; người duyệt không phải người lập hay người sửa cuối (trừ chủ) |
| **Kết quả** | Hàng vào kho; hoặc phiếu về bản nháp kèm lý do |
| **Khi thất bại** | Phiếu vẫn chờ duyệt, tồn không đổi |

**Luồng chính**

1. Người duyệt mở phiếu, xem nhà cung cấp, từng dòng, tổng tiền.
2. Người duyệt bấm "Duyệt" và xác nhận.
3. Hệ thống kiểm lại quyền và trạng thái, cộng tồn, phiếu thành `hoan_thanh`: “Đã duyệt, hàng đã vào kho.”

**Luồng khác và lỗi**

- **2a. Từ chối:** nhập lý do bắt buộc, tối đa 255 ký tự. Phiếu về `ban_nhap`, lý do hiện trên phiếu để người lập sửa và gửi lại.
- **2b. Là người lập hoặc người sửa cuối:** “Bạn không được tự duyệt phiếu mình lập hoặc sửa.”
- **3a. Nơi nhận vừa ngừng hoạt động:** “Chỉ cửa hàng và kho đang hoạt động mới nhận hàng.”
- **3b. Hai người cùng duyệt:** một người được, người kia nhận câu báo ở QT6.

**Liên quan:** `NhapHang`, `QuyTacDuyet`. Kiểm thử: `QuyTacDuyetTest`, `NhapHangTest`.

<a id="uc-307"></a>
### UC-307 · Xem công nợ, ghi phiếu chi

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Kế toán, Chủ, đang làm ở đơn vị gốc |
| **Vào từ** | Nút "Công nợ" ở một nhà cung cấp |
| **Điều kiện trước** | Có quyền phiếu chi |
| **Kết quả** | Số còn nợ giảm đúng số đã chi |
| **Khi thất bại** | Công nợ giữ nguyên |

**Luồng chính**

1. Kế toán mở công nợ, thấy ba số: "Đã nhập (gồm thuế)", "Đã trả", "Còn nợ", cùng danh sách phiếu nhập và phiếu chi.
2. Kế toán bấm "Ghi phiếu chi", nhập số tiền, hình thức (tiền mặt hoặc chuyển khoản), ngày chi, ghi chú.
3. Hệ thống khóa nhà cung cấp, tính lại số nợ, ghi phiếu chi: “Đã ghi phiếu chi.”

**Luồng khác và lỗi**

- **2a. Chi quá số nợ:** báo “Chi quá số còn nợ (…” kèm số đang nợ.
- **2b. Ngày tương lai:** “Ngày chi không được ở tương lai.”
- **2c. Không có quyền hoặc không ở đơn vị gốc:** “Bạn không có quyền ghi phiếu chi.”
- **3a. Bấm hai lần:** trong 10 giây, phiếu giống hệt bị chặn: “Phiếu chi này vừa được gửi. Xem lịch sử chi trước khi ghi lại.”
- **A. Ghi sai:** phiếu chi không sửa được. Chủ xóa (có ghi nhật ký) rồi ghi lại; số nợ tăng trở lại.

**Quy tắc:** nợ = tổng phiếu nhập hoàn thành trừ tổng phiếu chi, tính lại mỗi lần xem, không lưu sẵn. Phiếu chi **không lấy tiền từ két** của cửa hàng (QĐ-05).
**Liên quan:** `ChiNhaCungCap`, `CongNoNhaCungCap`. Kiểm thử: `CongNoTest`, `CongNoManHinhTest`.

<a id="uc-308"></a>
### UC-308 · Lập và gửi phiếu chuyển kho

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thủ kho nơi gửi, Quản lý, Chủ |
| **Vào từ** | Kho › Chuyển kho › "Lập phiếu chuyển" |
| **Điều kiện trước** | Nơi gửi trong phạm vi; cả hai nơi là cửa hàng hoặc kho đang hoạt động |
| **Kết quả** | Phiếu ở `cho_duyet`, người duyệt nhận chuông. Tồn chưa đổi |
| **Khi thất bại** | Phiếu giữ ở bản nháp |

**Luồng chính**

1. Thủ kho chọn nơi gửi, rồi nơi nhận.
2. Thủ kho tìm món theo tên, mã hàng hoặc mã vạch, nhập số lượng.
3. Thủ kho bấm "Lưu nháp".
4. Thủ kho mở phiếu, bấm "Gửi duyệt": “Đã gửi, chờ duyệt.”

**Luồng khác và lỗi**

- **1a. Hai nơi trùng nhau:** “Nơi nhận phải khác nơi gửi.”
- **1b. Khác chuỗi:** người lập phải quản lý được cả hai nơi: “Chuyển sang chuỗi khác phải do người quản lý cả hai nơi lập.”
- **4a. Người khác sửa hoặc gửi hộ:** “Chỉ người lập mới sửa và gửi được phiếu này.”
- **A. Hủy phiếu:** được khi còn nháp hoặc đang chờ duyệt. “Phiếu hủy rồi không dùng lại được.”

**Quy tắc:** mọi phiếu chuyển đều phải duyệt, không có hạn mức miễn duyệt.
**Liên quan:** tiếp theo là [UC-309](#uc-309). `ChuyenKho`. Kiểm thử: `ChuyenKhoTest`, `ChuyenKhoManHinhTest`.

<a id="uc-309"></a>
### UC-309 · Duyệt phiếu chuyển và xuất hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý hoặc Chủ, duyệt được **nơi gửi** |
| **Vào từ** | Chuông báo, [UC-316](#uc-316) hoặc danh sách phiếu chuyển |
| **Điều kiện trước** | Phiếu ở `cho_duyet`; người duyệt không phải người lập (trừ chủ) |
| **Kết quả** | Tồn nơi gửi giảm ngay, phiếu ở `dang_chuyen` |
| **Khi thất bại** | Phiếu vẫn chờ duyệt, tồn không đổi |

**Luồng chính**

1. Người duyệt xem nơi gửi, nơi nhận, từng món.
2. Người duyệt bấm "Duyệt".
3. Hệ thống trừ tồn nơi gửi, chép giá vốn lúc xuất vào phiếu: “Đã duyệt, hàng đã xuất khỏi nơi gửi.”

**Luồng khác và lỗi**

- **2a. Từ chối:** phiếu về bản nháp để người lập sửa. Hiện **không** ghi được lý do, xem [mục 10](#phat-hien).
- **3a. Không đủ hàng:** nêu từng món dạng “X chỉ còn 3, không xuất được 5.” Không món nào bị trừ.

**Quy tắc:** hàng `dang_chuyen` không tính vào tồn của nơi nào.
**Liên quan:** tiếp theo là [UC-310](#uc-310). `ChuyenKho`, `GhiKho`. Kiểm thử: `ChuyenKhoTest`.

<a id="uc-310"></a>
### UC-310 · Nhận hàng chuyển đến

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thủ kho, Quản lý hoặc Chủ ở **nơi nhận** |
| **Vào từ** | Phiếu chuyển ở trạng thái `dang_chuyen` |
| **Điều kiện trước** | Nơi nhận nằm trong phạm vi |
| **Kết quả** | Tồn nơi nhận tăng đủ số trên phiếu, phiếu ở `da_nhan` |
| **Khi thất bại** | Phiếu vẫn `dang_chuyen` |

**Luồng chính**

1. Người nhận đếm hàng thật.
2. Người nhận mở phiếu, bấm "Nhận hàng".
3. Hệ thống cộng tồn nơi nhận theo giá vốn đã chép: “Đã nhận, hàng đã vào kho.”

**Luồng khác và lỗi**

- **1a. Hàng về thiếu:** vẫn nhận đủ theo phiếu, rồi kiểm kê ở nơi nhận để ghi phần thiếu (QĐ-06). Nhờ vậy có người duyệt chênh lệch.
- **2a. Không ở nơi nhận:** “Chỉ người ở nơi nhận mới nhận được hàng.”
- **3a. Hai người cùng nhận:** tồn chỉ cộng một lần.

**Quy tắc:** nơi nhận hiện chưa được chuông báo khi hàng lên đường, xem [mục 10](#phat-hien).
**Liên quan:** `ChuyenKho::nhan`. Kiểm thử: `ChuyenKhoTest`.

<a id="uc-311"></a>
### UC-311 · Kiểm kê

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thủ kho, Quản lý, Chủ |
| **Vào từ** | Kho › Kiểm kê › "Lập phiếu kiểm kê" |
| **Điều kiện trước** | Nơi kiểm kê đang hoạt động và **không** có phiếu nào chưa xong |
| **Kết quả** | Không lệch: phiếu hoàn thành ngay. Có lệch: phiếu chờ duyệt |
| **Khi thất bại** | Tồn không đổi; số đã đếm vẫn còn |

**Luồng chính**

1. Người kiểm chọn nơi, ghi chú, bấm "Bắt đầu đếm". Hệ thống chép danh sách mặt hàng và số trên máy.
2. Người kiểm quét từng cái; mỗi lần quét cộng 1. Có thể nhiều người đếm chung một phiếu bằng nhiều máy.
3. Món nhiều thì bấm "Nhập số" để ghi thẳng.
4. Người kiểm lọc "Chưa đếm" để rà sót, lọc "Lệch" để đếm lại.
5. Người kiểm bấm "Gửi", xem lại danh sách món lệch và số món chưa đếm.
6. Không món nào lệch: phiếu `hoan_thanh`. Có món lệch: phiếu `cho_duyet` và báo người duyệt.

**Luồng khác và lỗi**

- **1a. Đang có phiếu dở:** “Đơn vị này đang có phiếu kiểm kê chưa xong. Làm tiếp hoặc hủy phiếu đó.”
- **2a. Mã lạ:** báo không có mặt hàng nào mang mã đó.
- **2b. Món thật có nhưng không có trong phiếu:** quét mã sẽ thêm món đó vào phiếu.
- **3a. Người khác vừa đếm cùng món:** báo “vừa được người khác đếm. Tải lại phiếu rồi nhập lại.”
- **3b. Đếm nhầm món:** bấm "Bỏ đếm", món trở về "chưa đếm".
- **5a. Chưa đếm gì:** “Chưa đếm mặt hàng nào.”
- **5b. Hàng thừa chưa từng có giá vốn:** bị chặn; phải nhập bằng phiếu nhập hoặc tồn đầu kỳ trước.
- **5c. Danh sách lệch đổi trong lúc xem:** “Số đếm vừa đổi. Xem lại danh sách lệch rồi bấm lại.”
- **A. Hủy phiếu:** chỉ khi còn nháp; tồn giữ nguyên.

**Quy tắc**

- **"Chưa đếm" khác "đếm được 0".** Món chưa đếm giữ nguyên tồn; món đếm được 0 sẽ bị trừ hết.
- Chênh lệch = số đếm trừ số trên máy **tại lúc đếm món đó**, nên cửa hàng vẫn bán bình thường khi kiểm kê.

**Ví dụ:** lúc đếm máy ghi 10, đếm được 8, lệch −2. Trước khi duyệt bán thêm 1, máy còn 9. Duyệt xong còn 7, đúng số thật.
**Liên quan:** mở rộng bởi [UC-312](#uc-312). `KiemKe`. Kiểm thử: `KiemKeTest`, `KiemKeManHinhTest`.

<a id="uc-312"></a>
### UC-312 · Duyệt chênh lệch kiểm kê

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý, Chủ |
| **Vào từ** | Chuông báo, [UC-316](#uc-316) hoặc phiếu kiểm kê |
| **Điều kiện trước** | Phiếu ở `cho_duyet`; người duyệt không phải người lập hay người đếm cuối (trừ chủ) |
| **Kết quả** | Phần chênh được cộng hoặc trừ vào tồn, có dòng sổ kho |
| **Khi thất bại** | Tồn không đổi |

**Luồng chính**

1. Người duyệt xem danh sách món lệch: hệ thống, đếm được, chênh.
2. Người duyệt bấm "Duyệt".
3. Hệ thống ghi chênh lệch vào tồn: “Đã duyệt, tồn kho đã cập nhật.”

**Luồng khác và lỗi**

- **2a. Từ chối:** nhập lý do bắt buộc. Phiếu về bản nháp, **chỉ món lệch** bị xóa số đếm để đếm lại.
- **2b. Người lập hoặc người đếm tự duyệt:** “Bạn không được tự duyệt phiếu mình lập hoặc đếm.”
- **3a. Tồn hiện tại ít hơn số thiếu:** nêu món đó và khuyên từ chối phiếu để đếm lại.

**Liên quan:** `KiemKe::duyet`. Kiểm thử: `KiemKeTest`.

<a id="uc-313"></a>
### UC-313 · Xem sổ kho và đối soát

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thủ kho, Kế toán, Quản lý, Chủ |
| **Vào từ** | Kho › Sổ kho (`/admin/so-kho`) |
| **Điều kiện trước** | Có quyền xem sổ kho |
| **Kết quả** | Trả lời được: món này còn từng ấy vì sao |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Người xem lọc theo nơi, sản phẩm, khoảng ngày.
2. Hệ thống hiện từng lần tăng giảm: lúc ghi, nơi, món, số lượng, tồn sau, giá vốn (chỉ người có quyền xem giá vốn), chứng từ, người làm.
3. Người xem bấm vào chứng từ để mở phiếu hoặc đơn gốc.

**Luồng khác và lỗi**

- **2a. Tồn khác tổng sổ kho:** hiện khối “Cảnh báo: tồn lệch với sổ kho” với số chênh từng món. Bình thường khối này không bao giờ hiện; có thì đã có người sửa thẳng cơ sở dữ liệu.
- **3a. Không có quyền xem chứng từ đó:** vẫn thấy tên chứng từ nhưng không mở được.

**Quy tắc:** sổ kho chỉ thêm, không sửa, không xóa.
**Liên quan:** `BienDongKho`, `DoiSoatKho`. Kiểm thử: `SoKhoManHinhTest`, `DoiSoatKhoTest`.

<a id="uc-314"></a>
### UC-314 · Tra cứu còn hàng ở đâu

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Mọi nhân viên |
| **Vào từ** | Kho › Còn hàng ở đâu (`/admin/tra-cuu-con-hang`) |
| **Điều kiện trước** | Vào được trang quản trị |
| **Kết quả** | Biết cửa hàng gần nhất còn món đó, địa chỉ, điện thoại |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Khách hỏi món đang hết. Nhân viên quét mã hoặc gõ tên rồi nhấn Enter.
2. Hệ thống tìm theo mã vạch, rồi mã hàng, rồi tên.
3. Hệ thống liệt kê cửa hàng còn hàng, gần nơi đang làm trước, kèm số lượng, khoảng cách, điện thoại.

**Luồng khác và lỗi**

- **2a. Tên khớp nhiều món:** hiện tối đa 20 món để chọn.
- **2b. Không khớp:** báo không có mặt hàng nào khớp.
- **3a. Hết ở mọi nơi:** “Không cửa hàng nào còn mặt hàng này.”
- **3b. Nơi đang làm chưa có tọa độ:** “Nơi đang làm chưa có tọa độ nên danh sách xếp theo tên.”

**Quy tắc:** đây là ngoại lệ có chủ ý của QT1: thấy tồn của mọi cửa hàng, nhưng không thấy giá vốn hay doanh thu.
**Liên quan:** `TraCuuConHang`. Kiểm thử: `TraCuuConHangTest`, `ConHangManHinhTest`.

<a id="uc-315"></a>
### UC-315 · Nhắc kiểm kê

| | |
|---|---|
| **Trạng thái** | Đã có, cần bật lịch trên máy chủ |
| **Tác nhân** | Lịch tự động |
| **Vào từ** | Chạy lúc 08:00 ngày 15 và ngày cuối tháng, giờ Việt Nam |
| **Điều kiện trước** | Không có |
| **Kết quả** | Người lập được phiếu tại cửa hàng chưa kiểm kê nhận chuông |
| **Khi thất bại** | Bảng tổng quan vẫn hiện danh sách cửa hàng chưa kiểm kê |

**Luồng chính**

1. Hệ thống xác định kỳ: ngày 1 đến 15, hoặc 16 đến cuối tháng.
2. Hệ thống tìm cửa hàng đang hoạt động chưa có phiếu kiểm kê đã gửi trong kỳ.
3. Hệ thống báo chuông cho người lập được phiếu ở từng cửa hàng đó.

**Luồng khác và lỗi**

- **2a. Phiếu mới chỉ là bản nháp:** vẫn tính là chưa kiểm kê.
- **2b. Chỉ có phiếu tồn đầu kỳ:** không tính là kiểm kê.
- **3a. Quản lý cấp trên:** không nhận chuông, xem ở [UC-801](#uc-801).

**Liên quan:** `NhacKiemKe`, lệnh `kiem-ke:nhac`. Kiểm thử: `NhacKiemKeTest`.

<a id="uc-316"></a>
### UC-316 · Xem danh sách chờ duyệt

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý, Chủ |
| **Vào từ** | Kho › Chờ duyệt (`/admin/cho-duyet`), có số đếm trên menu; ô "Chờ duyệt" ở bảng tổng quan |
| **Điều kiện trước** | Có quyền duyệt chứng từ |
| **Kết quả** | Không bỏ sót phiếu nào chờ mình |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Người duyệt mở trang, thấy phiếu nhập, chuyển kho, kiểm kê đang chờ trong phạm vi, cũ nhất trước.
2. Người duyệt bấm "Xem và duyệt" để mở phiếu, rồi tiếp ở [UC-306](#uc-306), [UC-309](#uc-309) hoặc [UC-312](#uc-312).

**Luồng khác và lỗi**

- **1a. Không có phiếu:** “Không có phiếu nào chờ duyệt”.
- **1b. Phiếu của chính mình:** không nằm trong danh sách, trừ khi là chủ.

**Quy tắc:** không duyệt thẳng từ danh sách, để người duyệt buộc phải mở và đọc phiếu.
**Liên quan:** `ChoDuyet`, `PhieuChoDuyet`. Kiểm thử: `ChoDuyetTest`, `ChoDuyetManHinhTest`.

<a id="nhom-4"></a>
## Nhóm 4 · Bán tại quầy và ca làm

Mọi ca bán hàng trong nhóm này đòi **nơi đang làm là một cửa hàng đang hoạt động** và quyền `XuLy:DonHang` (sẽ tách thành quyền bán tại quầy riêng ở QUAY-04). Sai nơi thì báo “Bạn không được bán hàng ở đây. Chuyển sang cửa hàng bạn được phân công.”

<a id="uc-401"></a>
### UC-401 · Mở ca làm

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thu ngân, hoặc Quản lý trực quầy |
| **Vào từ** | Bán hàng › Ca làm (`/admin/ca-lam`) |
| **Điều kiện trước** | Chưa có ca nào đang mở, ở bất kỳ cửa hàng nào |
| **Kết quả** | Có ca đang mở, ghi cửa hàng, giờ mở, tiền đầu ca |
| **Khi thất bại** | Không có ca mới |

**Luồng chính**

1. Thu ngân đếm tiền lẻ trong két, nhập "Tiền đầu ca (đồng)".
2. Thu ngân bấm "Mở ca".
3. Hệ thống ghi ca, báo “Đã mở ca.”

**Luồng khác và lỗi**

- **1a. Két trống:** nhập 0.
- **1b. Số sai:** “Tiền đầu ca là số nguyên từ 0 đến 1.000.000.000 đồng.”
- **2a. Còn ca chưa đóng:** “Bạn đang có ca mở ở … từ … Đóng ca đó trước.”
- **2b. Bấm hai lần:** chỉ có một ca.

**Quy tắc:** mỗi người một ca đang mở. Hai thu ngân cùng cửa hàng có hai ca riêng, hai số tiền đầu ca riêng.
**Liên quan:** `CaLamViec::mo`, bảng `ca_lam`. Kiểm thử: `CaLamTest`, `CaLamManHinhTest`.

<a id="uc-402"></a>
### UC-402 · Lập giỏ tại quầy

| | |
|---|---|
| **Trạng thái** | Đã có. Chờ chủ thử với máy quét và máy tính bảng thật (QUAY-02) |
| **Tác nhân** | Thu ngân |
| **Vào từ** | Bán hàng › Bán hàng (`/admin/ban-hang`) |
| **Điều kiện trước** | Đang làm ở một cửa hàng đang hoạt động |
| **Kết quả** | Giỏ có đúng món, đúng số lượng, tổng tiền theo giá hiện tại |
| **Khi thất bại** | Giỏ giữ nguyên như trước lượt vừa rồi |

**Luồng chính**

1. Thu ngân quét mã trên hàng. Con trỏ luôn ở ô quét, không cần chạm màn hình.
2. Hệ thống tìm theo mã vạch, rồi mã hàng, và kiểm món còn bán, cửa hàng đã chọn, còn tồn.
3. Hệ thống thêm món vào giỏ hoặc cộng 1, báo tên món và số trong giỏ.
4. Thu ngân bấm cộng, trừ, gõ số lượng hoặc xóa dòng.
5. Hệ thống đọc lại giá và tồn, hiện tổng tiền.
6. Tiếp ở [UC-403](#uc-403).

**Luồng khác và lỗi**

- **1a. Mã vạch hỏng:** mở "Tìm theo tên (khi mã vạch hỏng)", gõ tên, chọn món. Hiện tối đa 20 món, kể cả món đã hết.
- **2a. Mã lạ:** “Không tìm thấy mã "…".”
- **2b. Ngừng bán:** tên món kèm “đã ngừng bán.”
- **2c. Chưa chọn cho cửa hàng:** “Cửa hàng chưa chọn bán …”; quản lý đưa vào ở [UC-301](#uc-301).
- **2d. Hết hoặc thiếu hàng:** tên món kèm “đã hết hàng.” hoặc “chỉ còn N.”
- **3a. Quá 200 mặt hàng:** “Một đơn tối đa 200 mặt hàng.”
- **4a. Số lượng sai:** “Số lượng là số nguyên từ 1 đến 10.000.”
- **5a. Món vừa bị ngừng bán khi đang trong giỏ:** tự bỏ khỏi giỏ và nêu tên món đã bỏ.
- **A. Lỡ tải lại trang:** giỏ còn nguyên trong một ngày, theo người và cửa hàng.
- **B. Chưa mở ca:** vẫn lập giỏ được, có dòng nhắc "Bạn chưa mở ca." kèm liên kết "Sang Ca làm".
- **C. Khách đổi ý:** bấm "Xóa cả giỏ" và xác nhận.

**Quy tắc:** lập giỏ **không giữ hàng**. Tồn chỉ trừ khi thu tiền xong.
**Liên quan:** `BanHang`, `HangTaiQuay`. Kiểm thử: `BanHangManHinhTest`, `HangTaiQuayTest`.

<a id="uc-403"></a>
### UC-403 · Thu tiền và hoàn thành đơn

| | |
|---|---|
| **Trạng thái** | Đã có (QUAY-03) |
| **Tác nhân** | Thu ngân |
| **Vào từ** | Nút "Thu tiền" dưới giỏ |
| **Điều kiện trước** | Giỏ hợp lệ; thu ngân đang mở ca **tại đúng cửa hàng này** |
| **Kết quả** | Đơn `hoan_thanh`, tồn giảm, tiền nằm trong ca, bảo hành bắt đầu tính |
| **Khi thất bại** | Không có đơn, tồn và ca không đổi, **giỏ còn nguyên** |

**Luồng chính**

1. Thu ngân bấm "Thu tiền". Hộp thu tiền hiện tổng phải trả.
2. Thu ngân chọn người bán nếu khác mình (QĐ-08). Mặc định là người lập đơn.
3. Thu ngân nhập số điện thoại khách nếu khách muốn tích điểm hoặc bảo hành.
4. Với hàng có bảo hành, thu ngân quét số sê-ri từng máy.
5. Thu ngân nhập tiền khách đưa; hệ thống hiện tiền thối.
6. Thu ngân xác nhận.
7. Trong một giao dịch, hệ thống lần lượt: kiểm ca đang mở, đọc lại giá, ghi đơn, trừ tồn, ghi tiền vào ca, ghi hạn bảo hành.
8. Màn hình hiện mã đơn, tiền thối và giỏ trống cho khách kế tiếp.

**Luồng khác và lỗi**

- **3a. Có hàng bảo hành mà thiếu số điện thoại:** bị chặn. Số điện thoại là cách tra bảo hành khi khách mất hóa đơn.
- **4a. Thiếu sê-ri:** bị chặn; mỗi máy một dòng, một sê-ri.
- **5a. Khách đưa thiếu:** chưa cho xác nhận.
- **7a. Chưa mở ca:** “Chưa mở ca. Mở ca trước khi bán hàng.”
- **7b. Ca mở ở cửa hàng khác:** “Ca đang mở ở … Đóng ca đó rồi mở ca ở đây.”
- **7c. Giá vừa đổi:** báo tổng mới, thu ngân nói lại với khách.
- **7d. Máy khác vừa bán cái cuối:** một máy bị từ chối vì không bán khi thiếu tồn (QĐ-09).
- **7e. Người bán không có phân công ở cửa hàng:** từ chối.
- **7f. Bấm hai lần hoặc mạng chậm:** chỉ ra một đơn.

**Ví dụ:** bán 2 áo và 1 điện thoại có bảo hành 12 tháng. Đơn có 2 dòng: áo số lượng 2; điện thoại số lượng 1 kèm sê-ri và ngày hết bảo hành.
**Liên quan:** gồm [UC-402](#uc-402); mở rộng bởi [UC-404](#uc-404), [UC-406](#uc-406), [UC-410](#uc-410), [UC-606](#uc-606); kéo theo [UC-605](#uc-605), [UC-901](#uc-901).

<a id="uc-404"></a>
### UC-404 · Trả một đơn bằng nhiều cách

| | |
|---|---|
| **Trạng thái** | Đã có (QUAY-09) |
| **Tác nhân** | Thu ngân |
| **Vào từ** | Hộp thu tiền của [UC-403](#uc-403) |
| **Điều kiện trước** | Đang thu tiền một đơn |
| **Kết quả** | Mỗi khoản trả là một dòng thanh toán gắn ca |
| **Khi thất bại** | Đơn chưa hoàn thành |

**Luồng chính**

1. Thu ngân thêm dòng trả tiền: tiền mặt, thẻ, ví hoặc chuyển khoản.
2. Thu ngân nhập số tiền từng dòng; hệ thống luôn hiện "còn thiếu".
3. Khi tổng bằng đúng số phải trả, thu ngân xác nhận.

**Luồng khác và lỗi**

- **2a. Tổng lệch dù chỉ 1đ:** chưa cho xác nhận.
- **2b. Tiền mặt đưa dư:** được, có tiền thối. Cách khác không được dư.
- **2c. Thẻ, chuyển khoản:** thu ngân tự nhìn máy cà thẻ hoặc tin báo rồi xác nhận.

**Quy tắc:** chỉ tiền mặt mới tính vào két. Đơn 500.000đ trả 200.000đ tiền mặt và 300.000đ thẻ thì két chỉ tăng 200.000đ.

<a id="uc-405"></a>
### UC-405 · Trả bằng QR, tự nhận báo tiền

| | |
|---|---|
| **Trạng thái** | Có mã QR (QUAY-15), xác nhận tiền bấm tay và đường dẫn nhận báo (QUAY-16). Đơn chỉ xong khi bấm "Thu tiền". Nguồn báo của ngân hàng thật chờ QĐ-13 |
| **Tác nhân** | Thu ngân; phụ: Nhà cung cấp QR |
| **Vào từ** | Thêm cách trả "Chuyển khoản" trong hộp thu tiền |
| **Điều kiện trước** | Có tài khoản nhận tiền của công ty đã cấu hình |
| **Kết quả** | Tiền về đúng tài khoản công ty, đơn tự hoàn thành |
| **Khi thất bại** | Đơn chưa hoàn thành; khách đổi cách trả được |

**Luồng chính (dự kiến)**

1. Hệ thống hiện mã QR có sẵn số tiền của khoản chuyển khoản và nội dung là mã tạm của giỏ (đơn chưa có mã lúc này).
2. Khách quét bằng ứng dụng ngân hàng và trả.
3. Nhà cung cấp gửi báo tiền về cho hệ thống.
4. Hệ thống kiểm chữ ký, tìm đơn, so số tiền, ghi khoản thu kèm mã giao dịch.
5. Màn hình thu ngân tự đổi sang "Đã nhận tiền".

**Luồng khác và lỗi**

- **1b. Chưa đặt tài khoản nhận tiền:** báo rõ, không có mã; các cách trả khác vẫn thu được.
- **3a. Báo về chậm:** thu ngân bấm "Kiểm tra lại".
- **4a. Báo giả, sai chữ ký:** từ chối.
- **4b. Cùng một giao dịch báo nhiều lần:** chỉ ghi một khoản, vì `ma_giao_dich` không trùng.
- **4c. Khách trả thiếu:** đơn không hoàn thành, hiện lý do.
- **1a. Mã hết hạn:** tạo mã mới.

**Quy tắc:** số tiền và tài khoản nhận do máy chủ quyết. Thu ngân không có ô nào để nhập tài khoản khác. Đây là cách chặn việc đưa mã QR cá nhân cho khách.

<a id="uc-406"></a>
### UC-406 · Giảm giá trên đơn

| | |
|---|---|
| **Trạng thái** | Đã có (QUAY-07) |
| **Tác nhân** | Thu ngân |
| **Vào từ** | Hộp thu tiền |
| **Điều kiện trước** | Giỏ hợp lệ |
| **Kết quả** | Đơn ghi số tiền giảm; vượt ngưỡng thì ghi thêm lý do và người duyệt |
| **Khi thất bại** | Đơn giữ giá gốc |

**Luồng chính**

1. Thu ngân nhập giảm theo % hoặc theo số tiền.
2. Hệ thống hiện tổng sau giảm.
3. Không vượt ngưỡng (mặc định 20% tiền hàng và 500.000đ): tiếp tục thu tiền.

**Luồng khác và lỗi**

- **3a. Vượt một trong hai ngưỡng dù 1đ:** thu ngân ghi lý do, gửi duyệt; chưa thu tiền, chưa trừ tồn. Người có quyền duyệt bấm Duyệt thì thu tiền được, Từ chối thì bỏ hoặc sửa giảm giá. Không tự duyệt, trừ chủ; chủ bán thì không phải chờ.
- **1a. Giảm quá tổng đơn:** từ chối.
- **3b. Vượt ngưỡng mà không ghi lý do:** từ chối, giỏ còn nguyên.

**Quy tắc:** giảm trên cả đơn, không giảm từng dòng, không có mã khuyến mãi. Ngoại lệ duy nhất: ba món quà năm mới trên trang web ([UC-517](#uc-517)).

<a id="uc-407"></a>
### UC-407 · Báo quản lý xem lại hủy đơn

| | |
|---|---|
| **Trạng thái** | Đã có (QUAY-07, QUAY-08) |
| **Tác nhân** | Quản lý, Chủ |
| **Vào từ** | [UC-408](#uc-408) |
| **Điều kiện trước** | Đơn đã hủy xong |
| **Kết quả** | Quản lý có một chuông kèm lý do |
| **Khi thất bại** | Đơn vẫn giữ kết quả đã làm; gửi chuông lỗi không hủy việc bán |

**Luồng chính**

1. Thu ngân hủy đơn, có ghi lý do. Việc đó có hiệu lực ngay.
2. Hệ thống gửi chuông cho người có quyền duyệt ở cửa hàng đó, trừ chính người làm.
3. Quản lý mở chuông, xem đơn, người làm và lý do.

**Luồng khác và lỗi**

- **2a. Không có ai có quyền duyệt:** báo chủ, như chuông phiếu kho.

**Quy tắc:** hủy đơn không dùng mã PIN và không duyệt trước (chủ chốt 25/12/2026), nên hủy sai chỉ phát hiện được sau.

<a id="uc-408"></a>
### UC-408 · Hủy đơn đã thu tiền trong ca

| | |
|---|---|
| **Trạng thái** | Đã có (QUAY-08) |
| **Tác nhân** | Thu ngân |
| **Vào từ** | Danh sách đơn của ca đang mở |
| **Điều kiện trước** | Đơn bán trong **ca còn đang mở** (QĐ-11) |
| **Kết quả** | Đơn `da_huy`, hàng về tồn, tiền ra khỏi ca |
| **Khi thất bại** | Đơn, tồn và ca giữ nguyên |

**Luồng chính**

1. Thu ngân chọn đơn, bấm "Hủy đơn", nhập lý do.
2. Hệ thống cộng lại tồn theo giá vốn đã xuất, ghi khoản tiền âm vào ca, đổi trạng thái, lưu người hủy và lý do.
3. Hệ thống báo quản lý xem lại ([UC-407](#uc-407)).

**Luồng khác và lỗi**

- **1a. Ca đã đóng:** từ chối và chỉ sang [UC-409](#uc-409). Hủy lúc này sẽ làm sai số tiền đã chốt.
- **1b. Không ghi lý do:** từ chối.
- **2a. Hủy lần hai:** từ chối.
- **2b. Đơn đã tích điểm:** điểm bị thu hồi ([UC-605](#uc-605)).

**Quy tắc:** hủy cả đơn, không hủy một phần. Muốn bớt món thì trả hàng.

<a id="uc-409"></a>
### UC-409 · Đổi và trả hàng

| | |
|---|---|
| **Trạng thái** | Đã có (QUAY-10) |
| **Tác nhân** | Thu ngân |
| **Vào từ** | Trang "Đổi, trả hàng" |
| **Điều kiện trước** | Đơn đã hoàn thành **tại cửa hàng này**, trong vòng **7 ngày**; thu ngân đang mở ca (QĐ-12) |
| **Kết quả** | Có đơn trả nối về đơn gốc, hàng về tồn, tiền hoàn ra khỏi ca đang mở |
| **Khi thất bại** | Đơn gốc và tồn giữ nguyên |

**Luồng chính**

1. Thu ngân tìm đơn bằng mã trên hóa đơn hoặc số điện thoại.
2. Hệ thống hiện từng món kèm số còn trả được (đã mua trừ đã trả).
3. Thu ngân chọn món, số lượng, nhập lý do, kiểm hàng thật và sê-ri.
4. Hệ thống tính tiền hoàn. Đơn có giảm giá thì phần giảm chia theo tỷ lệ.
5. Thu ngân xác nhận. Hệ thống ghi đơn trả với số tiền và số lượng âm.

**Luồng khác và lỗi**

- **2a. Quá 7 ngày hoặc cửa hàng khác bán:** từ chối, nêu lý do.
- **3a. Trả quá số đã mua:** mua 3, đã trả 2, trả thêm 2 thì bị từ chối.
- **4a. Trả nốt lần cuối:** nhận cả phần lẻ, để tổng hoàn bằng đúng số khách đã trả.
- **A. Đổi hàng:** làm đơn trả, rồi mở giỏ mới cho món thay thế ([UC-402](#uc-402)).
- **B. Đơn mua trên trang web:** quy tắc chưa chốt, xem [mục 10](#phat-hien).

**Liên quan:** gồm [UC-411](#uc-411); kéo theo [UC-605](#uc-605), [UC-807](#uc-807), [UC-902](#uc-902). Cột `don_goc_id`, `dong_goc_id`.

<a id="uc-410"></a>
### UC-410 · In hóa đơn và mở két

| | |
|---|---|
| **Trạng thái** | Một phần (QUAY-05): đã có mẫu 80 mm và nút in; in thử trên iPad, Android và mở két chờ mua máy in (QĐ-10) |
| **Tác nhân** | Thu ngân, quản lý |
| **Vào từ** | Nút "In hóa đơn" ở đơn vừa bán ([UC-403](#uc-403)); nút "In lại" ở [UC-411](#uc-411) |
| **Điều kiện trước** | Máy in mạng nội bộ, két cắm vào máy in |
| **Kết quả** | Có hóa đơn giấy; két mở khi đơn có tiền mặt |
| **Khi thất bại** | **Đơn vẫn được lưu**, in lại sau |

**Luồng chính**

1. Bấm nút in, trình duyệt mở hộp in với hóa đơn khổ 80 mm.
2. Hóa đơn có: cửa hàng, từng món, giảm giá, trừ điểm, tổng, thuế theo từng thuế suất, từng cách trả, mã vạch mã đơn. In ngay sau khi bán bằng tiền mặt thì có thêm tiền khách đưa và tiền thối.
3. Đơn có tiền mặt thì két mở (chưa làm).

**Luồng khác và lỗi**

- **1a. Máy in mất mạng, hết giấy:** thu ngân bán tiếp được, bấm "In lại" khi máy sẵn sàng.
- **1b. Đơn đã hủy:** hóa đơn ghi "Đã hủy", giờ hủy và khoản hoàn.
- **1c. Đơn của cửa hàng ngoài phạm vi:** không có nút, mở thẳng đường dẫn bị từ chối.
- **3a. Đơn chỉ trả thẻ hoặc QR:** két không mở.

**Quy tắc:** mọi số lấy từ đơn đã lưu, không theo giá hiện tại. Tiền khách đưa không lưu nên in lại không có. Mã vạch trên giấy dùng cho [UC-411](#uc-411) và [UC-409](#uc-409).

**Liên quan:** `HoaDon`, `HoaDonController`. Kiểm thử: `InHoaDonTest`.

<a id="uc-411"></a>
### UC-411 · Tra cứu hóa đơn và bảo hành

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thu ngân, Quản lý, Chủ (quyền `TraCuu:DonHang`) |
| **Vào từ** | Bán hàng › Tra cứu hóa đơn (`/admin/tra-cuu-hoa-don`) |
| **Điều kiện trước** | Không cần mở ca |
| **Kết quả** | Biết khách mua gì, ngày nào, ở đâu, còn bảo hành không |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Khách đưa một trong ba thứ: số điện thoại, mã hóa đơn (dạng `DH000123`) hoặc số sê-ri.
2. Nhân viên nhập đủ và nhấn Enter.
3. Hệ thống hiện từng hóa đơn: ngày mua, cửa hàng, món, sê-ri, số đã trả, ngày hết bảo hành.

**Luồng khác và lỗi**

- **2a. Gõ thiếu số:** không ra gợi ý gần đúng: “Không tìm thấy hóa đơn. Kiểm tra lại đúng số điện thoại, mã hóa đơn hoặc số sê-ri.”
- **3a. Nhiều hơn 50 hóa đơn:** hiện 50 đơn mới nhất và nói rõ còn đơn cũ hơn.
- **3b. Đơn chưa giao xong hoặc đã hủy:** không hiện, vì chưa có bảo hành.

**Quy tắc:** ngoại lệ có chủ ý của QT1: tra được đơn của **mọi cửa hàng**, vì khách mua một nơi có thể bảo hành nơi khác. Đổi lại phải khớp đúng, và không hiện giá, giá vốn hay thông tin cá nhân của khách. Ngày cuối bảo hành vẫn còn bảo hành.
**Liên quan:** `TraCuuHoaDon`, `TraCuuBaoHanh`. Kiểm thử: `TraCuuHoaDonTest`, `TraCuuHoaDonManHinhTest`.

<a id="uc-412"></a>
### UC-412 · Đóng ca, đếm két, xác nhận ca

| | |
|---|---|
| **Trạng thái** | Đã có (QUAY-12). Quản lý đóng hộ ca quên đóng chưa làm |
| **Tác nhân** | Thu ngân đóng ca; Quản lý xác nhận |
| **Vào từ** | Bán hàng › Ca làm; Bán hàng › Ca chờ xác nhận |
| **Điều kiện trước** | Có ca đang mở của chính mình |
| **Kết quả** | Ca đóng, có số dự kiến, số đếm, chênh lệch; sau đó có người xác nhận |
| **Khi thất bại** | Ca vẫn mở |

**Luồng chính**

1. Thu ngân xem số tiền phải có trong két = tiền đầu ca + tiền mặt + tiền thu hộ đã vào ca − tiền hoàn.
2. Thu ngân đếm tiền, nhập số đếm được và ghi chú; hệ thống hiện thừa, thiếu hay khớp.
3. Thu ngân bấm "Đóng ca" và xác nhận: “Đã đóng ca.” Số dự kiến được tính lại lúc chốt.
4. Quản lý mở "Ca chờ xác nhận", xem chênh lệch, xác nhận.

**Luồng khác và lỗi**

- **1a. Đóng ca của người khác:** “Bạn chỉ đóng được ca của mình.”
- **1b. Ca đã đóng ở máy khác:** “Ca này đã đóng.”
- **1c. Đang làm ở cửa hàng khác với ca đang mở:** vẫn đóng được, để không bị kẹt.
- **2a. Chưa nhập số đếm hoặc nhập sai:** ca vẫn mở.
- **4a. Tự xác nhận ca của mình:** từ chối, trừ chủ (QĐ-04).
- **4b. Ca ngoài phạm vi:** không hiện trong danh sách và bị từ chối.
- **4c. Hai người cùng xác nhận:** chỉ một người được.
- **4d. Ca đóng trước khi có đếm két:** hiện “Chưa đếm”, không tính là thiếu.
- **A. Quên đóng ca:** từ 0 giờ hôm sau ca đó không bán, không trả hàng, không hủy đơn được: “Ca mở từ ngày dd/mm chưa đóng. Đóng ca cũ rồi mở ca mới để bán tiếp.” Thu ngân đếm két, đóng ca rồi mở ca mới. Người duyệt thấy ca ghi “Quên đóng” ở “Ca chờ xác nhận”.

**Ví dụ:** đầu ca 1.000.000đ, thu tiền mặt 3.000.000đ, đếm được 3.950.000đ. Hệ thống ghi thiếu 50.000đ và chờ quản lý xác nhận.
**Liên quan:** `CaLamViec::dong`, `CaLamViec::xacNhan`. Kiểm thử: `DemKetTest`, `CaLamTest`, `CaLamManHinhTest`.

<a id="uc-413"></a>
### UC-413 · Nhận tiền thu hộ vào ca

| | |
|---|---|
| **Trạng thái** | Một phần. Người giao đang mở ca thì tiền tự vào ca; phần còn lại chưa có (QUAY-13) |
| **Tác nhân** | Thu ngân |
| **Vào từ** | *(Dự kiến)* Khối "Tiền thu hộ chưa vào ca" ở trang ca làm |
| **Điều kiện trước** | Đơn trực tuyến đã giao xong; người giao lúc đó không mở ca tại cửa hàng |
| **Kết quả** | Mọi khoản thu hộ đều nằm trong đúng một ca |
| **Khi thất bại** | Khoản tiền vẫn ở danh sách chưa vào ca |

**Luồng chính**

1. Người giao mang tiền về. [UC-510](#uc-510) ghi khoản thu hộ.
2. Người giao có ca đang mở tại cửa hàng của đơn: tiền tự vào ca đó. Hết.
3. *(Dự kiến)* Không có ca: khoản tiền hiện ở danh sách chưa vào ca của cửa hàng.
4. *(Dự kiến)* Thu ngân đang mở ca nhận tiền thật, bấm "Nhận vào ca".

**Luồng khác và lỗi**

- **4a. Hai thu ngân cùng bấm:** một người được.

**Quy tắc:** cho tới khi QUAY-13 xong, khoản thu hộ của người giao không mở ca **không nằm trong ca nào**, nên phải đối chiếu bằng tay.
**Liên quan:** `XuLyDonHang::hoanThanh`, cột `ca_lam_id` của `thanh_toan`.

<a id="nhom-5"></a>
## Nhóm 5 · Đơn trực tuyến

<a id="uc-501"></a>
### UC-501 · Xem, tìm và lọc hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách vãng lai |
| **Vào từ** | Trang chủ `/`, `/cua-hang` |
| **Điều kiện trước** | Không cần đăng nhập |
| **Kết quả** | Thấy hàng đang bán, xếp theo cửa hàng còn hàng gần nhất |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Khách chọn "Giao đến" ([UC-515](#uc-515)).
2. Khách mở một nhóm hàng hoặc gõ từ khóa ở ô tìm.
3. Khách lọc theo hãng, giá, thuộc tính, bảo hành, số sao, còn hàng; mỗi lựa chọn ghi rõ số sản phẩm.
4. Khách đổi cách sắp xếp: gần nhất, bán chạy, mới nhất, giá, đánh giá.
5. Khách cuộn xuống, trang tải thêm 12 sản phẩm một lần, sau 48 thì có nút "Xem thêm".

**Luồng khác và lỗi**

- **3a. Khoảng giá sai:** “Nhập số triệu đồng từ 0 đến 1000, ví dụ 5 hoặc 7,5.”
- **3b. Không còn sản phẩm nào khớp:** “Không có sản phẩm nào khớp các bộ lọc đang chọn.” kèm nút xóa bộ lọc.
- **A. Gửi đường dẫn cho người khác:** bộ lọc nằm trên đường dẫn nên người nhận thấy đúng danh sách đó.

**Quy tắc:** số còn hàng trên trang danh mục lấy từ bộ đệm, chậm tối đa 10 phút. Lúc đặt hàng luôn kiểm tồn thật.
**Liên quan:** `DanhMucWeb`, `LocSanPham`. Kiểm thử: `StorefrontTest`, `TimKiemTest`, `TrangChuTest`, `DanhMucDemTest`.

<a id="uc-502"></a>
### UC-502 · Xem một sản phẩm

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách vãng lai |
| **Vào từ** | `/san-pham/{đường dẫn}` |
| **Điều kiện trước** | Sản phẩm đang hiện trên trang web |
| **Kết quả** | Khách biết giá, cửa hàng nào còn, bảo hành bao lâu |
| **Khi thất bại** | Trang báo không tìm thấy |

**Luồng chính**

1. Khách xem bộ ảnh, tên, giá, điểm đánh giá, số đã bán.
2. Khách chọn màu, cỡ. Giá và tình trạng còn hàng đổi theo.
3. Khách xem khối còn ở đâu: từng cửa hàng, còn hay hết, khoảng cách, số điện thoại gọi được.
4. Khách bấm "Thêm vào giỏ" ([UC-504](#uc-504)).
5. Khách đọc mô tả, đánh giá đã duyệt, sản phẩm cùng nhóm.

**Luồng khác và lỗi**

- **1a. Sản phẩm chưa đăng, chưa tới giờ, hoặc ngừng bán:** báo không tìm thấy (mã lỗi 404).
- **3a. Hết quanh khu vực nhưng nơi khác còn:** nêu cửa hàng còn hàng.
- **3b. Hết ở mọi nơi:** “Tạm hết hàng ở mọi cửa hàng”.

**Quy tắc:** khách chỉ thấy còn hoặc hết, không thấy số lượng tồn.
**Liên quan:** kiểm thử `TrangSanPhamTest`, `DaBanTest`.

<a id="uc-503"></a>
### UC-503 · Đăng ký tài khoản

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách vãng lai; phụ: Dịch vụ thư |
| **Vào từ** | `/register`, hoặc khi bấm đặt hàng mà chưa có tài khoản |
| **Điều kiện trước** | Email chưa được dùng |
| **Kết quả** | Có tài khoản; xác nhận email xong thì đặt được hàng |
| **Khi thất bại** | Không tạo tài khoản |

**Luồng chính**

1. Khách nhập họ tên, email, số điện thoại, địa chỉ, mật khẩu hai lần.
2. Hệ thống tạo tài khoản, đăng nhập luôn, gửi thư xác nhận.
3. Khách bấm liên kết trong thư.
4. Hệ thống ghi email đã xác nhận, đưa khách về nơi đang làm dở, ví dụ giỏ hàng.

**Luồng khác và lỗi**

- **1a. Số điện thoại sai dạng:** cần 10 chữ số, bắt đầu bằng 0. Hệ thống tự bỏ khoảng trắng, dấu chấm và đổi `+84` thành `0`.
- **1b. Email đã dùng:** báo tại ô.
- **3a. Không thấy thư:** gửi lại thư từ trang xác nhận hoặc trang tài khoản.
- **3b. Chưa xác nhận:** vẫn xem hàng, bỏ giỏ được, chưa đặt hàng được.

**Quy tắc:** số điện thoại khai lúc đăng ký **chưa được tin** để xem đơn cũ; phải xác minh ở [UC-602](#uc-602).
**Liên quan:** `CreateNewUser`. Kiểm thử: `RegistrationTest`, `EmailVerificationTest`.

<a id="uc-504"></a>
### UC-504 · Quản lý giỏ hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách vãng lai |
| **Vào từ** | Nút thêm vào giỏ, `/gio-hang` |
| **Điều kiện trước** | Chủ đã bật nhận đơn trên trang web ([UC-111](#uc-111)) |
| **Kết quả** | Giỏ có món, số lượng, tạm tính theo giá hiện tại |
| **Khi thất bại** | Giỏ giữ nguyên |

**Luồng chính**

1. Khách bấm thêm vào giỏ, thấy tên món vừa thêm.
2. Khách mở giỏ, tăng giảm số lượng hoặc xóa món.
3. Hệ thống tính lại tạm tính.

**Luồng khác và lỗi**

- **1a. Đang tạm ngừng nhận đơn:** “Trang web đang tạm ngừng nhận đơn trực tuyến.” Khách vẫn xem hàng được.
- **1b. Đạt giới hạn:** “Không thêm được: món đã đạt số lượng tối đa, giỏ đã đầy hoặc món không còn bán.” Tối đa 10 cái mỗi món, 20 dòng mỗi giỏ.
- **2a. Món vừa ngừng bán:** tự bỏ khỏi giỏ và nói rõ số món đã bỏ.

**Quy tắc:** giỏ nằm trong phiên đăng nhập của trình duyệt, không theo tài khoản sang máy khác. Bỏ giỏ không giữ hàng.
**Liên quan:** `GioHang`, `TrangMuaHang`. Kiểm thử: `StorefrontTest`, `CongTacNhanDonTest`.

<a id="uc-505"></a>
### UC-505 · Đặt hàng, trả khi nhận

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách có tài khoản |
| **Vào từ** | Nút "Đặt hàng" ở `/gio-hang` |
| **Điều kiện trước** | Đã đăng nhập, đã xác nhận email; đang nhận đơn; giỏ có hàng |
| **Kết quả** | Đơn ở `cho_xac_nhan`, đã gắn một cửa hàng; cửa hàng nhận chuông |
| **Khi thất bại** | Không có đơn, giỏ còn nguyên |

**Luồng chính**

1. Khách chọn nơi giao ([UC-515](#uc-515)); tên, số điện thoại, địa chỉ điền sẵn từ tài khoản, sửa được.
2. Khách ghi chú nếu cần, xem tạm tính, bấm "Đặt hàng".
3. Hệ thống đọc lại giá, so với tổng khách đang thấy.
4. Hệ thống xếp cửa hàng theo khoảng cách tới nơi giao, lấy cửa hàng **gần nhất có đủ mọi món**.
5. Hệ thống ghi đơn, dòng đơn và khoản thu hộ chờ thu.
6. Hệ thống xóa giỏ, mở trang đơn: khách thấy cửa hàng nào giao và trả bao nhiêu khi nhận.
7. Nhân viên xử lý đơn của cửa hàng đó nhận chuông "Đơn mới". Không có ai thì chủ nhận.

**Luồng khác và lỗi**

- **2a. Chưa đăng nhập hoặc chưa xác nhận email:** được đưa đi làm việc đó, xong quay lại giỏ.
- **2b. Số điện thoại sai:** “Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.”
- **2c. Bấm hai lần:** “Đơn vừa được gửi. Xem lịch sử đơn hàng trước khi đặt lại.” Chỉ có một đơn.
- **3a. Giá hoặc giỏ vừa đổi:** “Giỏ hàng hoặc giá vừa thay đổi. Xem lại tổng tiền rồi bấm đặt hàng lại.”
- **3b. Có món vừa ngừng bán:** “Một món trong giỏ không còn bán. Kiểm tra lại giỏ rồi đặt lại.”
- **4a. Không cửa hàng nào đang nhận đơn trong bán kính giao đủ mọi món:** “Không cửa hàng nào giao được đến nơi này có đủ: …”, nêu đúng món thiếu của cửa hàng đáp ứng được nhiều nhất.
- **7a. Gửi chuông lỗi:** đơn vẫn được lưu, lỗi ghi vào nhật ký.

**Quy tắc**

- **Đặt hàng không trừ tồn.** Tồn chỉ trừ khi cửa hàng xác nhận ([UC-509](#uc-509)). Vì vậy đơn có thể bị thiếu hàng lúc xác nhận.
- Không tách một đơn cho nhiều cửa hàng.
- Hàng bảo hành mỗi máy một dòng, để ghi sê-ri riêng.
- Chưa chọn nơi giao thì không đặt được, dù trang đang tạm xếp hàng theo phường Cầu Giấy.

**Liên quan:** `DatHang`, `XuLyDonHang::baoCuaHang`. Kiểm thử: `DatHangTest`, `BaoDonMoiTest`, `CongTacNhanDonTest`.

<a id="uc-506"></a>
### UC-506 · Đặt hàng, trả trước bằng QR

| | |
|---|---|
| **Trạng thái** | Chưa làm (WEB-03), chờ QUAY-16 và nhà cung cấp QR (QĐ-13) |
| **Tác nhân** | Khách có tài khoản; phụ: Nhà cung cấp QR |
| **Vào từ** | Chọn cách trả ở giỏ hàng |
| **Điều kiện trước** | Như [UC-505](#uc-505) |
| **Kết quả** | Tiền về thì đơn mới tới cửa hàng |
| **Khi thất bại** | Đơn hết hiệu lực, không cửa hàng nào phải xử lý |

**Luồng chính (dự kiến)**

1. Khách chọn trả bằng QR và đặt hàng.
2. Hệ thống tạo đơn chờ trả tiền, **chưa báo cửa hàng**, hiện mã QR và đồng hồ đếm 15 phút.
3. Khách trả tiền.
4. Hệ thống nhận báo tiền như [UC-405](#uc-405), chuyển đơn sang chờ xác nhận và báo cửa hàng.

**Luồng khác và lỗi**

- **3a. Quá 15 phút:** đơn hết hiệu lực (QĐ-21).
- **4a. Tiền về sau khi hết hạn, hoặc lúc đó đã hết hàng:** báo văn phòng xử lý, tạo khoản cần hoàn ([UC-516](#uc-516)).
- **4b. Tiền về đúng lúc hết hạn:** chỉ một kết quả, không vừa hết hạn vừa đã trả.

**Quy tắc:** trong 15 phút chờ, hệ thống không giữ hàng cho khách.

<a id="uc-507"></a>
### UC-507 · Xem đơn đã mua và bảo hành

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách có tài khoản |
| **Vào từ** | `/tai-khoan/don-hang` |
| **Điều kiện trước** | Đã đăng nhập |
| **Kết quả** | Thấy tình trạng đơn, sê-ri, ngày hết bảo hành |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Khách mở danh sách đơn, mặc định 12 tháng gần nhất.
2. Khách lọc theo tab: "Tất cả", "Đang tiếp nhận", "Đang giao", "Đã giao", "Đã hủy", hoặc đổi khoảng ngày.
3. Khách mở một đơn: món, số lượng, giá, sê-ri, ngày hết bảo hành, người nhận, cửa hàng.

**Luồng khác và lỗi**

- **2a. Ngày kết thúc trước ngày bắt đầu:** “Ngày kết thúc phải từ ngày bắt đầu trở đi.”
- **3a. Mở đơn của người khác:** báo không tìm thấy, giống hệt đơn không tồn tại.
- **A. Muốn xem cả đơn mua tại cửa hàng:** xác minh số điện thoại ([UC-602](#uc-602)).

**Quy tắc:** thấy đơn tự đặt, cộng mọi đơn của số điện thoại **đã xác minh**.
**Liên quan:** `DonCuaKhach`; mở rộng bởi [UC-508](#uc-508). Kiểm thử: `TaiKhoanKhachTest`.

<a id="uc-508"></a>
### UC-508 · Khách tự hủy đơn

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách có tài khoản, đúng tài khoản đã đặt |
| **Vào từ** | Trang chi tiết đơn |
| **Điều kiện trước** | Đơn ở `cho_xac_nhan` |
| **Kết quả** | Đơn `da_huy`, cửa hàng nhận chuông "Khách hủy đơn" |
| **Khi thất bại** | Đơn giữ nguyên |

**Luồng chính**

1. Khách bấm "Hủy đơn", chọn lý do hoặc để "Không nêu lý do".
2. Khách bấm "Xác nhận hủy đơn".
3. Hệ thống khóa đơn, kiểm trạng thái, đổi sang đã hủy, bỏ khoản thu hộ.

**Luồng khác và lỗi**

- **3a. Cửa hàng vừa xác nhận:** “Cửa hàng đã xử lý đơn này nên không hủy được nữa.”
- **3b. Đơn vừa được chuyển sang cửa hàng khác:** vẫn hủy được, cửa hàng đang giữ đơn nhận chuông.
- **1a. Người chỉ thấy đơn nhờ trùng số điện thoại:** xem được, không hủy được.

**Quy tắc:** lý do có sẵn: “Đặt nhầm món hoặc số lượng”, “Muốn đổi địa chỉ hoặc người nhận”, “Không muốn mua nữa”. Tạm ngừng nhận đơn không cản việc hủy.
**Liên quan:** `XuLyDonHang::khachHuy`. Kiểm thử: `KhachHuyDonTest`.

<a id="uc-509"></a>
### UC-509 · Xác nhận đơn và giao hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thu ngân, Quản lý, Chủ, trong phạm vi của đơn |
| **Vào từ** | Chuông, hoặc Bán hàng › Đơn trực tuyến (`/admin/don-hang`) |
| **Điều kiện trước** | Đơn ở `cho_xac_nhan` |
| **Kết quả** | Đơn `dang_giao`, tồn đã trừ, có người giao |
| **Khi thất bại** | Đơn và tồn giữ nguyên |

**Luồng chính**

1. Nhân viên mở đơn, xem món, địa chỉ, và cột còn tại cửa hàng.
2. Nhân viên gọi khách nếu cần, soạn hàng.
3. Nhân viên bấm "Xác nhận và giao", chọn người giao, nhập sê-ri nếu đã có.
4. Hệ thống trừ tồn, chép giá vốn lúc xuất, ghi giờ bắt đầu giao: “Đã chuyển sang đang giao.”

**Luồng khác và lỗi**

- **3a. Người giao không thuộc cửa hàng:** “Người giao phải là nhân viên đang làm việc tại cửa hàng của đơn.”
- **4a. Không đủ hàng:** “Không đủ hàng trong kho: …” kèm số cần và số còn. Tiếp theo có hai lối: chuyển đơn ([UC-513](#uc-513)) hoặc hủy ([UC-512](#uc-512)).
- **4b. Khách vừa hủy:** “Đơn đã được xử lý. Xem lại trạng thái mới của đơn.”
- **4c. Đơn vừa được chuyển đi:** “Đơn đã được chuyển sang cửa hàng khác.”
- **4d. Hai nhân viên cùng xác nhận:** tồn chỉ trừ một lần.

**Liên quan:** `XuLyDonHang::xacNhan`, `GhiKho`. Kiểm thử: `XuLyDonHangTest`, `XacNhanDonCungLucTest`, `DonHangAdminTest`.

<a id="uc-510"></a>
### UC-510 · Ghi đã giao, đã thu tiền

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thu ngân, Quản lý, Chủ, trong phạm vi của đơn |
| **Vào từ** | Trang chi tiết đơn |
| **Điều kiện trước** | Đơn ở `dang_giao` |
| **Kết quả** | Đơn `hoan_thanh`, tiền đã thu, bảo hành bắt đầu |
| **Khi thất bại** | Đơn vẫn đang giao |

**Luồng chính**

1. Người giao về cửa hàng, nộp tiền.
2. Nhân viên bấm "Đã giao, đã thu tiền", bổ sung sê-ri còn thiếu, xác nhận đúng số tiền.
3. Hệ thống ghi khoản thu hộ đã thu, người thu là người giao, gắn ca đang mở của họ nếu có.
4. Hệ thống tính hạn bảo hành từng món, đơn thành hoàn thành: “Đơn đã hoàn thành.”

**Luồng khác và lỗi**

- **2a. Sê-ri quá dài:** “Số sê-ri dài tối đa 100 ký tự.”
- **3a. Người giao không mở ca:** khoản tiền chưa nằm trong ca nào, xem [UC-413](#uc-413).
- **4a. Đơn có hàng bảo hành mà không gắn khách:** “Đơn có hàng bảo hành phải gắn số điện thoại khách.”

**Quy tắc:** chỉ đơn hoàn thành mới tính doanh thu.
**Liên quan:** `XuLyDonHang::hoanThanh`; kéo theo [UC-605](#uc-605), [UC-901](#uc-901). Kiểm thử: `XuLyDonHangTest`.

<a id="uc-511"></a>
### UC-511 · Ghi giao không thành

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thu ngân, Quản lý, Chủ, trong phạm vi của đơn |
| **Vào từ** | Trang chi tiết đơn |
| **Điều kiện trước** | Đơn ở `dang_giao` và **hàng đã về tới cửa hàng** |
| **Kết quả** | Đơn `giao_that_bai`, tồn được cộng lại |
| **Khi thất bại** | Đơn vẫn đang giao |

**Luồng chính**

1. Người giao mang hàng về.
2. Nhân viên đếm hàng, bấm "Giao không thành", nhập lý do bắt buộc.
3. Hệ thống cộng lại tồn theo giá vốn đã xuất, bỏ khoản thu hộ: “Đã ghi giao không thành và nhập hàng về.”

**Luồng khác và lỗi**

- **2a. Thiếu lý do hoặc quá dài:** “Nhập lý do, tối đa 255 ký tự.”
- **2b. Hàng về bị hỏng:** vẫn ghi giao không thành, rồi xử lý hàng hỏng bằng kiểm kê.
- **A. Khách hẹn ngày khác:** để đơn ở đang giao. Đã ghi giao không thành thì khách phải đặt đơn mới.

**Liên quan:** `XuLyDonHang::giaoThatBai`. Kiểm thử: `XuLyDonHangTest`.

<a id="uc-512"></a>
### UC-512 · Cửa hàng hủy đơn

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thu ngân, Quản lý, Chủ, trong phạm vi của đơn |
| **Vào từ** | Trang chi tiết đơn |
| **Điều kiện trước** | Đơn ở `cho_xac_nhan` |
| **Kết quả** | Đơn `da_huy` kèm lý do, người hủy, giờ hủy |
| **Khi thất bại** | Đơn giữ nguyên |

**Luồng chính**

1. Nhân viên gọi khách, thống nhất hủy.
2. Nhân viên bấm "Hủy đơn", nhập lý do bắt buộc.
3. Hệ thống đổi trạng thái, bỏ khoản thu hộ: “Đã hủy đơn.”

**Luồng khác và lỗi**

- **2a. Đơn đang giao:** không hủy được; dùng [UC-511](#uc-511) khi hàng về.
- **2b. Đơn đã trả trước bằng QR:** *(dự kiến)* tạo khoản cần hoàn ([UC-516](#uc-516)).

**Quy tắc:** hủy lúc chờ xác nhận không đụng tới tồn, vì tồn chưa trừ. Khách thấy đơn đã hủy trên trang web; thư báo chờ [UC-514](#uc-514).
**Liên quan:** `XuLyDonHang::huy`. Kiểm thử: `XuLyDonHangTest`, `DonHangAdminTest`.

<a id="uc-513"></a>
### UC-513 · Chuyển đơn sang cửa hàng khác

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Thu ngân, Quản lý, Chủ, trong phạm vi của đơn |
| **Vào từ** | Nút "Chuyển cửa hàng khác" ở chi tiết đơn |
| **Điều kiện trước** | Đơn ở `cho_xac_nhan` |
| **Kết quả** | Đơn thuộc cửa hàng mới, vẫn chờ xác nhận; cửa hàng mới nhận chuông "Đơn chuyển đến" |
| **Khi thất bại** | Đơn ở nguyên cửa hàng cũ |

**Luồng chính**

1. Nhân viên thấy không đủ hàng, bấm chuyển.
2. Hệ thống liệt kê cửa hàng đang nhận đơn trực tuyến, đủ mọi món, trong bán kính giao quanh khách, gần nhất trước.
3. Nhân viên chọn, bấm "Chuyển đơn".
4. Hệ thống kiểm lại tồn, đổi cửa hàng, ghi nhật ký.

**Luồng khác và lỗi**

- **2a. Không nơi nào đủ:** “Không cửa hàng nào khác còn đủ hàng trong vùng giao.”
- **4a. Nơi nhận vừa hết hàng:** “Cửa hàng này không còn nhận được đơn. Chọn cửa hàng khác.”
- **4b. Sau khi chuyển, người chuyển không còn quyền xem đơn:** hệ thống đưa về danh sách.

**Quy tắc:** danh sách chỉ hiện tên và khoảng cách, không hiện số tồn, vì nơi nhận có thể ngoài phạm vi người chuyển.
**Liên quan:** `XuLyDonHang::cuaHangNhanDuoc`, `chuyen`. Kiểm thử: `ChuyenDonTest`, `ChuyenDonManHinhTest`.

<a id="uc-514"></a>
### UC-514 · Gửi thư báo tình trạng đơn

| | |
|---|---|
| **Trạng thái** | Đã có (WEB-06). Gửi ra ngoài chờ máy chủ thật (VH-01) |
| **Tác nhân** | Hệ thống; phụ: Dịch vụ thư |
| **Vào từ** | Tự chạy sau mỗi lần đổi trạng thái đơn |
| **Điều kiện trước** | Gửi được thư thật, tiến trình hàng đợi đang chạy |
| **Kết quả** | Khách nhận thư: đã đặt, đang giao, đã giao, đã hủy |
| **Khi thất bại** | Đơn vẫn xử lý bình thường, thư được gửi lại sau |

**Luồng chính**

1. Đơn trực tuyến do tài khoản khách đặt đổi trạng thái và giao dịch đã lưu xong.
2. Hệ thống đưa một thư vào hàng đợi.
3. Tiến trình hàng đợi gửi thư.

**Luồng khác và lỗi**

- **1a. Giao không thành, chuyển cửa hàng, đơn tại quầy:** không gửi.
- **1b. Khách tự hủy:** gửi cùng thư "Đã hủy đơn". Thư không nêu lý do hủy cửa hàng ghi.
- **2a. Hàng đợi hỏng:** ghi nhật ký, đơn vẫn xử lý; thư đó không gửi lại.
- **3a. Máy chủ thư hỏng:** thử lại tối đa 5 lần, không chặn cửa hàng làm việc.
- **A. Đơn chờ xác nhận quá lâu:** `don-hang:nhac-cho` chạy mỗi 5 phút, báo chuông cho cửa hàng. Mức đặt ở Cài đặt (mặc định 60 phút); mỗi đơn nhắc nhiều nhất một lần trong 24 giờ.

**Quy tắc:** mỗi lần đổi trạng thái đúng một thư. Không gửi thư quảng cáo.

<a id="uc-515"></a>
### UC-515 · Chọn vị trí giao hàng thật

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách |
| **Vào từ** | Ô "Giao đến" ở mọi trang bán hàng và giỏ |
| **Điều kiện trước** | Không có |
| **Kết quả** | Đơn về cửa hàng gần **phường khách chọn** nhất |
| **Khi thất bại** | Khách vẫn xem được hàng, chưa biết nơi giao |

**Luồng chính**

1. Khách chọn tỉnh rồi phường; hoặc bấm nút dùng vị trí của mình.
2. Hệ thống lấy tọa độ, xếp lại hàng theo cửa hàng gần.
3. Khách đặt hàng như [UC-505](#uc-505).

**Luồng khác và lỗi**

- **1a. Khách không cho biết vị trí:** chọn tỉnh, phường là đủ.
- **1b. Vị trí ngoài Việt Nam:** báo và giữ nơi đã chọn.
- **2a. Ngoài bán kính giao của mọi cửa hàng:** báo không giao được trước khi khách điền địa chỉ.

**Quy tắc:** không tính đường đi, không tính phí giao hàng. Dùng vị trí thì chỉ giữ phường gần nhất, không lưu vị trí thật.
**Liên quan:** `⚡noi-giao.blade.php`, `NoiGiao`, `TinhPhuong`. Kiểm thử: `NoiGiaoTest`, `TinhPhuongTest`, `DatHangTest`.

<a id="uc-516"></a>
### UC-516 · Hoàn tiền đơn đã trả trước

| | |
|---|---|
| **Trạng thái** | Chưa làm (WEB-03 mục 3) |
| **Tác nhân** | Kế toán chuyển tiền; người duyệt đánh dấu đã hoàn |
| **Vào từ** | Danh sách khoản cần hoàn (dự kiến) |
| **Điều kiện trước** | Đơn đã trả bằng QR rồi bị hủy, hết hàng, hoặc tiền về muộn |
| **Kết quả** | Khách nhận lại đủ tiền, có người chịu trách nhiệm |
| **Khi thất bại** | Khoản tiền vẫn nằm trong danh sách cần hoàn |

**Luồng chính (dự kiến)**

1. Hệ thống tạo khoản cần hoàn khi đơn đã trả bị hủy.
2. Kế toán chuyển khoản tay cho khách theo thông tin giao dịch gốc.
3. Người duyệt kiểm chứng từ, đánh dấu đã hoàn.

**Luồng khác và lỗi**

- **3a. Đánh dấu hai lần:** lần sau bị từ chối.

**Quy tắc:** không hoàn tự động (QĐ-21).

<a id="uc-517"></a>
### UC-517 · Xem Recap 2026

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách vãng lai, Khách có tài khoản |
| **Vào từ** | Mục "Recap 2026" ở đầu trang bán hàng, `/tong-ket-nam` |
| **Điều kiện trước** | Trong mùa: từ 31/12/2026 đến hết 05/02/2027 |
| **Kết quả** | Khách xem lại những món đã mua, năm món đắt nhất, tiền từng tháng và lời cảm ơn |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Khách bấm "Recap 2026". Cửa cung mở ra sân chầu mười hai linh thú, trang tự đi tới sân khấu.
2. Ngọ 2026 trao đèn cho Mùi 2027.
3. Khách kéo dây hoặc bấm "Kéo dây mở rèm": tiết mục theo nhịp trống giới thiệu các món đã mua và tổng tiền.
4. Khách xem các món theo tháng, năm món đắt nhất, mười hai cánh diều, bốn câu chuyện; chọn từng năm hoặc "Tất cả".
5. Khách đủ điều kiện mở ba hộp quà (bước 3 đến 6 dưới đây), rồi tới lời cảm ơn viết tay hiện từng nét.

**Mở hộp quà** (chỉ Việt Nam, công tắc quà bật, trang web đang nhận đơn, có đơn hoàn thành trước 01/01/2027): chạm hộp, máy chủ bốc một món và giữ lại; khách bấm "Thêm vào giỏ", một chiếc tính nửa giá khi đặt hàng. Không còn món phù hợp thì hộp vẫn đóng, không mất lượt. Món đã dùng ghi rõ ở đơn nào; hết hàng thì nút bị khóa, quà vẫn giữ tới 05/02/2027.

**Luồng khác và lỗi**

- **1a. Ngoài mùa:** mục "Recap 2026" ẩn, mở thẳng đường dẫn thì báo không tìm thấy.
- **3a. Khách bấm "Bỏ qua" hoặc tắt tiếng:** tới thẳng kết quả sau rèm, hoặc xem không có tiếng trống.
- **3b. Chưa đăng nhập:** sau rèm là lời chúc và nút "Đăng nhập để xem"; đăng nhập xong quay lại đúng chỗ, rèm đã mở.
- **3c. Chưa có đơn hoàn thành:** “Chưa có món nào để kể”, kèm liên kết xác minh số điện thoại ([UC-602](#uc-602)) và xem hàng.

**Quy tắc:** chỉ tính đơn khách thấy ở [UC-507](#uc-507), đã hoàn thành trước 01/01/2027, thuộc nước đang chọn; tiền là số thực trả, hàng trả trừ vào tháng đã mua.
**Liên quan:** `TongKetNam`, `QuaNamMoi`, `MoQuaNamMoi`, `config/tong-ket-nam.php`. Kiểm thử: `TongKetNamTest`, `QuaNamMoiTest`.

<a id="nhom-6"></a>
## Nhóm 6 · Khách hàng và điểm

<a id="uc-601"></a>
### UC-601 · Sửa thông tin nhận hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách có tài khoản |
| **Vào từ** | `/tai-khoan` |
| **Điều kiện trước** | Đã đăng nhập |
| **Kết quả** | Lần đặt sau điền sẵn thông tin mới |
| **Khi thất bại** | Thông tin cũ giữ nguyên |

**Luồng chính**

1. Khách sửa họ tên, email, số điện thoại nhận hàng, địa chỉ.
2. Khách bấm "Lưu": “Đã lưu thông tin.”

**Luồng khác và lỗi**

- **1a. Đổi email:** nhập mật khẩu hiện tại; email mới phải xác nhận lại rồi mới đặt hàng được.
- **1b. Số điện thoại sai dạng:** báo tại ô.

**Quy tắc:** số điện thoại nhận hàng và số **đã xác minh** là hai thứ khác nhau. Đổi số nhận hàng không đổi số đã xác minh.
**Liên quan:** kiểm thử `TaiKhoanKhachTest`.

<a id="uc-602"></a>
### UC-602 · Xác minh số điện thoại

| | |
|---|---|
| **Trạng thái** | Đã có (WEB-07). Máy chủ thật cần cấu hình gửi thư; quét mã cần hóa đơn in mã vạch (QUAY-05) |
| **Tác nhân** | Khách có tài khoản; phụ: Dịch vụ thư |
| **Vào từ** | Phần "Xác minh số điện thoại" ở `/tai-khoan` |
| **Điều kiện trước** | Đã đăng nhập |
| **Kết quả** | Tài khoản gắn với hồ sơ khách của số đó, thấy cả đơn mua tại quầy |
| **Khi thất bại** | Tài khoản chưa gắn số |

**Luồng chính**

1. Khách nhập số. Nếu số đã từng mua tại cửa hàng thì quét hoặc nhập thêm mã trên hóa đơn. Bấm "Gửi mã qua email".
2. Hệ thống gửi mã 6 số tới email của tài khoản: “Đã gửi mã tới … Mã có hiệu lực trong 5 phút.”
3. Khách nhập mã, bấm "Xác minh".
4. Hệ thống gắn tài khoản với hồ sơ khách của số đó, tạo hồ sơ nếu chưa có: “Đã xác minh số điện thoại.”

**Luồng khác và lỗi**

- **1a. Số đã có hồ sơ mà thiếu hoặc sai hóa đơn:** “Số này đã có hồ sơ mua hàng. Quét hoặc nhập đúng mã trên một hóa đơn mua tại cửa hàng bằng số này. Mất hóa đơn thì liên hệ cửa hàng.” Không cần hóa đơn khi nhân viên đã ghi đúng email của tài khoản vào hồ sơ, hoặc mọi đơn của số đó do chính tài khoản đặt.
- **1b. Gửi quá nhiều:** “Bạn vừa yêu cầu mã quá nhiều lần. Thử lại sau … phút.” Mỗi phút 1 lần, mỗi ngày 5 lần, tính cả theo tài khoản lẫn theo số; nhập sai hóa đơn cũng tính vào hạn mức ngày.
- **2a. Máy chủ thư lỗi:** “Chưa gửi được email. Vui lòng thử lại sau ít phút.”
- **3a. Mã sai:** “Mã không đúng. Kiểm tra lại email hoặc bấm "Gửi mã" để nhận mã mới.”
- **3b. Sai 5 lần:** “Sai quá nhiều lần nên mã đã bị hủy. Bấm "Gửi mã" để nhận mã mới.”
- **3c. Quá 5 phút:** “Mã đã hết hạn hoặc chưa được gửi. Bấm "Gửi mã" để nhận mã mới.”
- **4a. Số đã gắn tài khoản khác:** “Số này đang liên kết với tài khoản khác. Vui lòng liên hệ cửa hàng.”

**Quy tắc:** chỉ xác minh mới cho xem đơn cũ, để không ai xem được đơn của người khác bằng cách khai số của họ.
**Liên quan:** `XacMinhSoDienThoai`, `MaXacMinhSo`. Kiểm thử: `TaiKhoanKhachTest`.

<a id="uc-603"></a>
### UC-603 · Tự xóa tài khoản

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách có tài khoản |
| **Vào từ** | `/settings/profile` |
| **Điều kiện trước** | Không phải nhân viên |
| **Kết quả** | Mất tài khoản; đơn hàng và sổ sách còn nguyên |
| **Khi thất bại** | Tài khoản còn nguyên |

**Luồng chính**

1. Khách bấm xóa tài khoản, đọc cảnh báo.
2. Khách nhập mật khẩu và xác nhận.
3. Hệ thống xóa tài khoản, gỡ liên kết khỏi hồ sơ khách và đơn, đăng xuất.

**Luồng khác và lỗi**

- **1a. Là nhân viên:** không tự xóa được; quản lý tắt tài khoản ở [UC-107](#uc-107).
- **2a. Sai mật khẩu:** không xóa.

**Liên quan:** kiểm thử `ProfileUpdateTest`.

<a id="uc-604"></a>
### UC-604 · Tra cứu, sửa hồ sơ khách

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý (trong phạm vi), Chủ |
| **Vào từ** | Bán hàng › Khách hàng (`/admin/khach-hang`) |
| **Điều kiện trước** | Có quyền khách hàng |
| **Kết quả** | Biết khách mua gì; sửa được tên, số, địa chỉ, ghi chú |
| **Khi thất bại** | Hồ sơ giữ nguyên |

**Luồng chính**

1. Quản lý tìm theo số điện thoại hoặc tên.
2. Quản lý mở hồ sơ: thông tin, điểm, có tài khoản trang web hay chưa, lịch sử mua (tối đa 50 đơn).
3. Quản lý sửa thông tin và lưu.

**Luồng khác và lỗi**

- **1a. Khách chưa mua ở nơi mình quản:** “Không tìm thấy khách trong phạm vi của bạn.”
- **2a. Đơn ở cửa hàng ngoài phạm vi:** chỉ hiện món và bảo hành, và chỉ khi có quyền tra cứu hóa đơn.
- **3a. Số trùng khách khác:** “Số điện thoại này đã thuộc một khách khác.”
- **3b. Khách đã có tài khoản web:** “Khách đã có tài khoản trên trang web. Khách tự xác minh số mới trong tài khoản của mình.”
- **A. Xóa** (chỉ chủ): “Khách đã có đơn hàng nên không xóa được.” hoặc “Khách đã có lịch sử điểm nên không xóa được.”

**Quy tắc:** không tạo khách bằng tay. Hồ sơ sinh ra khi có đơn đầu tiên. Khách là của cả công ty, nhưng quản lý chỉ thấy khách từng mua trong phạm vi của mình.
**Liên quan:** `KhachHangResource`, `KhachHang`. Kiểm thử: `KhachHangTest`, `KhachHangManHinhTest`.

<a id="uc-605"></a>
### UC-605 · Tích điểm và thu hồi điểm

| | |
|---|---|
| **Trạng thái** | Một phần. Đã có tích điểm (KH-02) và thu hồi khi hủy đơn (KH-05); thu hồi khi trả hàng chưa có (KH-05) |
| **Tác nhân** | Hệ thống |
| **Vào từ** | Tự chạy khi đơn hoàn thành, bị trả hoặc bị hủy |
| **Điều kiện trước** | Đơn có gắn khách |
| **Kết quả** | Sổ điểm thêm một dòng |
| **Khi thất bại** | Đơn cũng không được ghi, vì nằm chung giao dịch |

**Luồng chính (dự kiến)**

1. Đơn quầy hoặc trực tuyến hoàn thành.
2. Hệ thống cộng điểm theo mức ở Cài đặt (mặc định 10.000đ được 1 điểm), bỏ phần lẻ.
3. Hệ thống ghi dòng `tich_diem` vào `lich_su_diem`.

**Luồng khác và lỗi**

- **1a. Đơn không có khách:** bỏ qua.
- **2a. Đơn xử lý hai lần:** chỉ cộng một lần.
- **A. Khách trả hàng:** trừ phần điểm đã tích của hàng trả, trả lại phần điểm khách đã dùng cho hàng đó.
- **B. Hủy đơn đã thu tiền:** điểm về đúng như trước khi mua, theo số đã ghi trong sổ điểm, bằng một dòng `huy_don`. Đơn trực tuyến chỉ hủy được trước khi hoàn thành nên không có điểm để thu.
- **C. Điểm về âm:** được phép và hiện rõ, vì khách đã tiêu điểm của hàng nay đem trả hoặc đơn đã hủy. Đang âm thì không đổi điểm được.
- **D. Đơn cũ trước khi có tính năng:** chạy `php artisan diem:cong-bu`, tính theo mức đang đặt; chạy lại không cộng thêm.
- **E. Đơn chưa đủ 1 điểm:** không ghi dòng nào.

**Ví dụ:** đơn 105.000đ được 10 điểm. Tích 50, dùng 20, trả hàng trừ 10, còn 20.
**Quy tắc:** điểm luôn là tổng của sổ điểm, không lưu số dư riêng.

<a id="uc-606"></a>
### UC-606 · Đổi điểm thành tiền tại quầy

| | |
|---|---|
| **Trạng thái** | Đã có (KH-03) |
| **Tác nhân** | Thu ngân, theo yêu cầu của khách |
| **Vào từ** | Ô dùng điểm trong hộp thu tiền |
| **Điều kiện trước** | Đã nhập số điện thoại; khách còn điểm |
| **Kết quả** | Số phải trả giảm, điểm giảm tương ứng |
| **Khi thất bại** | Điểm và đơn giữ nguyên |

**Luồng chính (dự kiến)**

1. Thu ngân nhập số điện thoại, thấy số điểm của khách.
2. Khách nói muốn dùng bao nhiêu điểm.
3. Hệ thống đổi theo mức ở Cài đặt (mặc định 1 điểm = 100đ), trừ vào tổng.
4. Đơn hoàn thành thì điểm bị trừ, trong cùng giao dịch.

**Luồng khác và lỗi**

- **3a. Dùng quá số điểm đang có:** từ chối.
- **3b. Tiền đổi lớn hơn số phải trả:** chỉ được dùng tới mức số phải trả. Phần lẻ dưới giá trị một điểm trả bằng tiền, không mất thêm điểm.
- **4a. Hai quầy cùng đổi điểm một khách:** khách có 60 điểm, hai nơi cùng đổi 50 thì một nơi bị từ chối.

**Quy tắc:** chỉ đổi tại quầy, không đổi trên trang web.

<a id="uc-607"></a>
### UC-607 · Xem hạng thành viên và điểm

| | |
|---|---|
| **Trạng thái** | Đã có (KH-04): hạng hiện ở hộp thu tiền, hồ sơ khách trong quản trị và trang tài khoản khách (`KhachHang::hang()`) |
| **Tác nhân** | Khách có tài khoản; Thu ngân lúc thu tiền |
| **Vào từ** | `/tai-khoan`, `/tai-khoan/thanh-vien`; hộp thu tiền |
| **Điều kiện trước** | Khách đã xác minh số điện thoại (với trang web) |
| **Kết quả** | Biết hạng, điểm, còn thiếu bao nhiêu để lên hạng |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Hệ thống cộng tiền các đơn hoàn thành trong 12 tháng gần nhất, trừ hàng trả.
2. Hệ thống so với mốc ở Cài đặt: Bạc 5 triệu, Vàng 20 triệu, Kim cương 50 triệu.
3. Khách thấy hạng, điểm, số tiền còn thiếu tới hạng kế.

**Luồng khác và lỗi**

- **1a. Chưa xác minh số:** mời xác minh ([UC-602](#uc-602)).
- **2a. Vừa đúng mốc:** 5.000.000đ là Bạc; 4.999.999đ thì chưa.

**Quy tắc:** hạng tính tại chỗ, không lưu. Hạng chưa kèm ưu đãi nào.

<a id="nhom-7"></a>
## Nhóm 7 · Nội dung trang web

<a id="uc-701"></a>
### UC-701 · Soạn và đăng bài, trang tĩnh

| | |
|---|---|
| **Trạng thái** | Đã có. Trang tĩnh hiện ở `/trang/{đường-dẫn}` ([UC-707](#uc-707)) |
| **Tác nhân** | Chủ, Người soạn nội dung, đang làm ở đơn vị gốc |
| **Vào từ** | Nội dung › Bài viết › "Soạn bài" (`/admin/bai-viet`) |
| **Điều kiện trước** | Có quyền bài viết |
| **Kết quả** | Tin tức hiện trên trang web khi tới giờ đăng |
| **Khi thất bại** | Bài giữ như lần lưu trước |

**Luồng chính**

1. Người soạn chọn loại "Tin tức" hoặc "Trang tĩnh", nhập tiêu đề; đường dẫn tự sinh.
2. Người soạn chọn chuyên mục (với tin tức), viết nội dung, chèn ảnh từ kho.
3. Người soạn chọn trạng thái: "Bản nháp", "Chờ duyệt" hoặc "Đã đăng", và thời điểm đăng.
4. Người soạn lưu.

**Luồng khác và lỗi**

- **1a. Đường dẫn trùng:** “Đường dẫn này đã được dùng, kể cả bài trong thùng rác.”
- **2a. Quá dài:** “Nội dung quá dài. Hãy tách thành nhiều bài.”
- **3a. Hẹn giờ:** chọn giờ tương lai; tới giờ bài tự hiện.
- **A. Gỡ bài:** "Bỏ vào thùng rác"; sau đó "Khôi phục" được. Không có nút xóa hẳn.

**Quy tắc:** ai sửa được bài đều đặt được trạng thái "Đã đăng"; chưa có quyền duyệt đăng riêng.
**Liên quan:** `BaiVietResource`, `BaiViet`. Kiểm thử: `BaiVietTest`, `BaiVietManHinhTest`.

<a id="uc-702"></a>
### UC-702 · Quản lý chuyên mục

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ, Người soạn nội dung, đang làm ở đơn vị gốc |
| **Vào từ** | Nội dung › Chuyên mục (`/admin/chuyen-muc`) |
| **Điều kiện trước** | Có quyền chuyên mục |
| **Kết quả** | Cây chuyên mục đổi |
| **Khi thất bại** | Cây chuyên mục giữ nguyên |

**Luồng chính**

1. Người soạn nhập tên, đường dẫn tự sinh, chọn chuyên mục cha nếu có.
2. Người soạn lưu.

**Luồng khác và lỗi**

- **1a. Chọn vòng:** “Không chọn được chính nó hay chuyên mục con của nó làm cha.”
- **A. Xóa chuyên mục còn chuyên mục con:** “Chuyên mục còn chuyên mục con.”
- **B. Xóa chuyên mục còn bài:** nêu số bài, tính cả bài trong thùng rác.

**Liên quan:** `ChuyenMucResource`. Kiểm thử: `ChuyenMucTest`.

<a id="uc-703"></a>
### UC-703 · Đọc tin tức

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách |
| **Vào từ** | `/tin-tuc`, `/tin-tuc/chuyen-muc/{đường dẫn}`, `/tin-tuc/{đường dẫn}` |
| **Điều kiện trước** | Không cần đăng nhập |
| **Kết quả** | Đọc được bài đã đăng |
| **Khi thất bại** | Trang báo không tìm thấy |

**Luồng chính**

1. Khách mở trang tin, thấy bài mới nhất trước.
2. Khách lọc theo chuyên mục.
3. Khách mở một bài.

**Luồng khác và lỗi**

- **3a. Bài nháp, chờ duyệt, chưa tới giờ hoặc trong thùng rác:** không tìm thấy (mã lỗi 404), kể cả khi biết đường dẫn.

**Liên quan:** `TinTucController`, `TinTuc`. Kiểm thử: `TinTucTest`, `TrangTinTucTest`.

<a id="uc-704"></a>
### UC-704 · Gửi đánh giá sản phẩm

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách vãng lai hoặc có tài khoản |
| **Vào từ** | Trang sản phẩm, phần "Đánh giá", bấm "Viết đánh giá" |
| **Điều kiện trước** | Sản phẩm đang hiện trên trang web |
| **Kết quả** | Đánh giá ở trạng thái chờ duyệt, chưa hiện |
| **Khi thất bại** | Không lưu gì |

**Luồng chính**

1. Khách chọn 1 đến 5 sao, viết nội dung tối đa 1000 ký tự.
2. Khách vãng lai nhập thêm họ tên, email. Khách có tài khoản thì lấy từ tài khoản.
3. Hệ thống kiểm và lưu ở trạng thái `cho_duyet`.
4. Trang báo “Đã nhận đánh giá, chờ duyệt.”

**Luồng khác và lỗi**

- **1a. Máy gửi tự động:** điền vào ô bẫy ẩn thì được trả lời như đã nhận nhưng không lưu.
- **3a. Gửi quá nhiều:** “Bạn gửi quá nhiều lần. Thử lại sau … phút.” Mỗi giờ 20 lần theo địa chỉ mạng, 5 lần theo tài khoản hoặc email.
- **3b. Khách có tài khoản đã đánh giá rồi:** “Bạn đã gửi đánh giá cho sản phẩm này rồi.”
- **3c. Khách vãng lai dùng lại email đã đánh giá:** trả lời như đã nhận, để không lộ email nào từng gửi.
- **3d. Sản phẩm vừa gỡ:** không lưu gì, trang báo không tìm thấy.

**Quy tắc:** không kiểm khách đã mua hay chưa. Email không bao giờ hiện ra trang web.
**Liên quan:** `⚡san-pham.blade.php`, `GuiDanhGia`, `ChanGuiRac`. Kiểm thử: `DanhGiaTest`, `DanhGiaManHinhTest`.

<a id="uc-705"></a>
### UC-705 · Duyệt và trả lời đánh giá

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Chủ, Quản lý, Người soạn nội dung, đang làm ở đơn vị gốc |
| **Vào từ** | Nội dung › Đánh giá, bình luận (`/admin/danh-gia`) |
| **Điều kiện trước** | Có quyền đánh giá |
| **Kết quả** | Đánh giá được duyệt hiện ở trang sản phẩm, điểm trung bình đổi |
| **Khi thất bại** | Trạng thái đánh giá giữ nguyên |

**Luồng chính**

1. Người duyệt mở màn hình, thẻ "Chờ duyệt" mở sẵn.
2. Người duyệt đọc, bấm "Duyệt" hoặc "Từ chối".
3. Với đánh giá đã duyệt, người duyệt bấm "Trả lời", viết tối đa 1000 ký tự.

**Luồng khác và lỗi**

- **2a. Người khác vừa xử lý:** “Nội dung đã được xử lý. Tải lại để xem trạng thái mới.”
- **2b. Đổi ý:** duyệt lại một đánh giá đã từ chối, hoặc từ chối cái đã duyệt, đều được.
- **3a. Trả lời lần hai:** “Nội dung này đã được trả lời.”
- **3b. Trả lời khi chưa duyệt:** “Chỉ trả lời nội dung đã duyệt.”

**Quy tắc:** nên duyệt cả đánh giá thấp sao, chỉ từ chối nội dung tục, sai sản phẩm hoặc quảng cáo.
**Liên quan:** `DanhGiaResource`, `KiemDuyetNoiDung`, `DanhGiaPolicy`. Kiểm thử: `DanhGiaTest`, `DanhGiaManHinhTest`.

<a id="uc-706"></a>
### UC-706 · Bình luận dưới tin tức

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Khách; người duyệt như [UC-705](#uc-705) |
| **Vào từ** | Cuối một bài tin tức |
| **Điều kiện trước** | Bài là tin tức và đang hiện |
| **Kết quả** | Bình luận chờ duyệt |
| **Khi thất bại** | Không lưu gì |

**Luồng chính**

1. Khách viết bình luận, nhập họ tên và email nếu chưa đăng nhập.
2. Hệ thống lưu ở trạng thái chờ duyệt, chặn gửi rác như [UC-704](#uc-704).
3. Người duyệt xử lý cùng chỗ với đánh giá, ở thẻ "Bình luận"; cần quyền bình luận riêng.

**Luồng khác và lỗi**

- **1a. Trang tĩnh:** không có ô bình luận; gửi thẳng cũng bị từ chối.

**Quy tắc:** một tầng, không trả lời lồng nhau, không có nút thích. Trang hiện 20 bình luận mới nhất.
**Liên quan:** `⚡binh-luan.blade.php`, `GuiBinhLuan`, `BinhLuanResource`. Kiểm thử: `BinhLuanTest`.

<a id="uc-707"></a>
### UC-707 · Đọc trang chính sách

| | |
|---|---|
| **Trạng thái** | Đã có (ND-04); chờ chủ gửi nội dung sáu trang |
| **Tác nhân** | Khách |
| **Vào từ** | Chân trang web |
| **Điều kiện trước** | Trang tĩnh đã đăng |
| **Kết quả** | Đọc được: giới thiệu, liên hệ, đổi trả, giao hàng, thanh toán, bảo vệ dữ liệu cá nhân |
| **Khi thất bại** | Trang báo không tìm thấy |

**Luồng chính**

1. Khách bấm một liên kết ở khối "Chính sách" tại chân trang.
2. Hệ thống hiện trang tĩnh đang đăng.

**Luồng khác và lỗi**

- **2a. Trang còn nháp:** báo không tìm thấy.

**Quy tắc:** phải có các trang này trước khi mở bán trực tuyến và trước khi gắn biểu tượng của cơ quan quản lý (WEB-02).

<a id="uc-708"></a>
### UC-708 · Lập chỉ mục trang web

| | |
|---|---|
| **Trạng thái** | Đã có, chờ tên miền thật |
| **Tác nhân** | Máy tìm kiếm |
| **Vào từ** | `/robots.txt`, `/sitemap.xml` |
| **Điều kiện trước** | Trang web đã công khai |
| **Kết quả** | Sản phẩm và tin tức xuất hiện trên máy tìm kiếm |
| **Khi thất bại** | Trang vẫn chạy, chỉ không được tìm thấy |

**Luồng chính**

1. Máy tìm kiếm đọc danh sách đường dẫn.
2. Máy tìm kiếm đọc từng trang: tiêu đề, mô tả, giá, tình trạng hàng, đánh giá ở dạng dữ liệu có cấu trúc.

**Luồng khác và lỗi**

- **2a. Trang riêng tư** (quản trị, tài khoản, giỏ hàng, đăng nhập): báo không lập chỉ mục. Chỉ trang chủ, trang cửa hàng, sản phẩm và ba loại trang tin được phép; trang mới thêm mặc định bị chặn.

**Liên quan:** `MayTimKiemController`, `ChanLapChiMuc`, `TheSeo`.

<a id="nhom-8"></a>
## Nhóm 8 · Báo cáo, chỉ tiêu, hoa hồng

<a id="uc-801"></a>
### UC-801 · Xem bảng tổng quan

| | |
|---|---|
| **Trạng thái** | Đã có. Còn thêm: tách thuế (BC-06), biểu đồ theo ngày (BC-04), kiểm số liệu quầy (QUAY-14) |
| **Tác nhân** | Mọi nhân viên, mỗi vai trò thấy khối khác nhau |
| **Vào từ** | Trang đầu của quản trị (`/admin/dashboard`) |
| **Điều kiện trước** | Đã chọn nơi đang làm |
| **Kết quả** | Biết hôm nay cần làm gì và tình hình kinh doanh |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Người xem chọn kỳ: tháng này, tháng trước hoặc khoảng ngày. Chọn thêm đơn vị nếu muốn thu hẹp.
2. Hệ thống hiện các khối theo vai trò.
3. Người xem bấm vào một khối để mở danh sách tương ứng.

**Quy tắc: ai thấy gì**

| Vai trò | Khối |
|---|---|
| Chủ, Kế toán | Đủ khối, có so sánh doanh thu theo chuỗi |
| Quản lý | Đủ khối trừ so sánh theo chuỗi; việc cần làm đứng trước, tiền đứng sau |
| Thu ngân | Đơn chờ và đang giao. Không có số tiền |
| Thủ kho | Hàng hết và sắp hết. Không có số tiền |
| Người duyệt được chứng từ (Chủ, Quản lý) | Thêm ô phiếu chờ duyệt, theo nơi đang làm, không theo bộ lọc |
| Người xem được phiếu kiểm kê | Thêm khối cửa hàng chưa kiểm kê trong kỳ |

**Luồng khác và lỗi**

- **2a. Vai trò không có khối nào:** “Chưa có số liệu nào cho tài khoản này ở nơi đang làm. Dùng menu để làm việc, hoặc nhờ chủ doanh nghiệp cấp quyền xem.”

**Quy tắc tính số**

- Doanh thu chỉ tính đơn đã hoàn thành trong kỳ, gồm thuế, đã trừ hàng trả.
- Lãi gộp đã tách thuế GTGT theo thuế suất từng dòng hàng lúc bán, cùng cơ sở chưa thuế với giá vốn (thẻ BC-06).
- Đơn trả làm giảm tiền, không làm giảm số đơn.

**Liên quan:** `BangTongQuan`, `BaoCaoBanHang`. Kiểm thử: `TongQuanTest`, `DashboardTest`.

<a id="uc-802"></a>
### UC-802 · Xem xếp hạng cửa hàng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý, Kế toán, Chủ |
| **Vào từ** | Báo cáo › Xếp hạng cửa hàng (`/admin/xep-hang-cua-hang`) |
| **Điều kiện trước** | Có quyền xem xếp hạng |
| **Kết quả** | Biết cửa hàng nào bán tốt trong phạm vi |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính**

1. Người xem chọn kỳ, lọc theo tỉnh nếu muốn.
2. Hệ thống xếp cửa hàng theo doanh thu, kèm chuỗi, tỉnh và số đơn.

**Luồng khác và lỗi**

- **2a. Cửa hàng chưa có đơn hoàn thành:** vẫn hiện với 0đ, không bị giấu.

**Quy tắc:** cùng cách tính với [UC-801](#uc-801), nên hai màn hình phải ra cùng một số.
**Liên quan:** `XepHangCuaHang`, `BaoCaoBanHang`.

<a id="uc-803"></a>
### UC-803 · Xem doanh số theo người bán

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Nhân viên xem của mình; Quản lý xem mọi người trong phạm vi |
| **Vào từ** | Trang "Doanh số của tôi"; trang "Doanh số nhân viên" |
| **Điều kiện trước** | Đơn quầy có ghi người bán |
| **Kết quả** | Biết mỗi người bán được bao nhiêu trong tháng |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính (dự kiến)**

1. Nhân viên mở trang, thấy doanh số tháng này của mình.
2. Quản lý mở bảng, thấy từng nhân viên trong phạm vi.

**Luồng khác và lỗi**

- **1a. Đổi mã người trên đường dẫn:** vẫn chỉ thấy số của mình.

**Quy tắc:** tính theo tiền thực thu sau giảm giá. Mỗi đơn một người bán. Hàng trả trừ vào người bán của đơn gốc, ở **tháng khách trả**. Đơn trực tuyến chỉ tính cho cửa hàng, không tính cho cá nhân.

<a id="uc-804"></a>
### UC-804 · Đặt và theo dõi chỉ tiêu tháng

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Cấp trên đặt cho cửa hàng; Quản lý chia cho nhân viên |
| **Vào từ** | Trang "Đặt chỉ tiêu cửa hàng"; trang "Chia chỉ tiêu nhân viên" |
| **Điều kiện trước** | Có doanh số theo người bán ([UC-803](#uc-803)) |
| **Kết quả** | Cửa hàng và từng người thấy phần trăm đạt |
| **Khi thất bại** | Chỉ tiêu cũ giữ nguyên |

**Luồng chính (dự kiến)**

1. Quản lý cấp trên chọn tháng, đặt số tiền cho từng cửa hàng.
2. Quản lý cửa hàng chia cho nhân viên.
3. Nhân viên thấy chỉ tiêu và phần trăm đạt ở trang doanh số của mình.

**Luồng khác và lỗi**

- **2a. Tổng chia vượt chỉ tiêu cửa hàng:** cảnh báo nhưng vẫn lưu, vì đặt dư là cách làm thường gặp.
- **3a. Nhân viên đổi cửa hàng giữa tháng:** doanh số cá nhân cộng dồn, mỗi cửa hàng giữ phần bán tại nơi mình.

<a id="uc-805"></a>
### UC-805 · Đổi người bán của đơn đã xong

| | |
|---|---|
| **Trạng thái** | Đã có |
| **Tác nhân** | Quản lý |
| **Vào từ** | Trang "Doanh số nhân viên", nút "Đổi người bán của đơn" |
| **Điều kiện trước** | Đơn tại quầy đã hoàn thành (không phải đơn trả), ghi nhầm người bán |
| **Kết quả** | Doanh số và hoa hồng chuyển sang người đúng ngay, có dấu vết |
| **Khi thất bại** | Người bán cũ giữ nguyên |

**Luồng chính**

1. Quản lý gõ mã đơn, hệ thống hiện cửa hàng, ngày, tổng tiền, người bán hiện tại (trong phạm vi quản lý mới hiện).
2. Quản lý chọn người bán mới trong số nhân viên đang có phân công ở cửa hàng của đơn.
3. Hệ thống kiểm quyền (`Duyet:ChungTu` theo `QuyTacDuyet`, cùng quy tắc với duyệt chứng từ kho), đổi và ghi nhật ký: ai đổi, lúc nào, từ ai sang ai.

**Luồng khác và lỗi**

- **1a. Đơn ngoài phạm vi hoặc không có:** báo "Không tìm thấy đơn.", không phân biệt hai trường hợp.
- **2a. Thu ngân gọi thẳng hàm, không qua trang:** từ chối, vì thiếu quyền `Duyet:ChungTu`.
- **2b. Người mới không có phân công ở cửa hàng của đơn, đã nghỉ, trùng người cũ, hoặc trùng người đang đổi (quản lý không tự chuyển về mình):** từ chối, nêu lý do.
- **2c. Đơn chưa hoàn thành, đã hủy, là đơn trực tuyến hoặc là đơn trả:** từ chối; đổi ở đơn gốc mới có hiệu lực, vì doanh số đơn trả luôn tính theo người bán của đơn gốc.

<a id="uc-806"></a>
### UC-806 · Đặt quy tắc hoa hồng

| | |
|---|---|
| **Trạng thái** | Chưa làm (BC-07) |
| **Tác nhân** | Chủ |
| **Vào từ** | Màn hình quy tắc hoa hồng (dự kiến) |
| **Điều kiện trước** | Có nhóm hàng |
| **Kết quả** | Đơn hoàn thành từ ngày áp dụng tính theo mức mới |
| **Khi thất bại** | Quy tắc cũ giữ nguyên |

**Luồng chính (dự kiến)**

1. Chủ đặt phần trăm cho một nhóm hàng, chọn ngày áp dụng.
2. Chủ đặt mức riêng cho sản phẩm cần đẩy: phần trăm hoặc số tiền mỗi cái.
3. Chủ xem mức đang áp dụng cho một sản phẩm bất kỳ.

**Quy tắc: chọn mức theo thứ tự** sản phẩm, rồi nhóm gần nhất, rồi nhóm cha; không có thì 0.

**Luồng khác và lỗi**

- **1a. Ngày áp dụng ở tương lai:** hôm nay vẫn dùng mức cũ.
- **1b. Đổi mức khi tháng đang chạy:** đơn đã xong giữ mức cũ, vì mức được chép lại lúc tính.

<a id="uc-807"></a>
### UC-807 · Tính và xuất bảng hoa hồng

| | |
|---|---|
| **Trạng thái** | Chưa làm (BC-08, BC-09) |
| **Tác nhân** | Hệ thống tính; Kế toán xuất |
| **Vào từ** | Tự chạy khi đơn hoàn thành; trang hoa hồng (dự kiến) |
| **Điều kiện trước** | Có quy tắc ([UC-806](#uc-806)) và có trả hàng ([UC-409](#uc-409)) |
| **Kết quả** | Có tệp bảng tính hoa hồng của tháng |
| **Khi thất bại** | Bán hàng vẫn chạy; tính bù được |

**Luồng chính (dự kiến)**

1. Đơn hoàn thành. Hệ thống ghi hoa hồng từng dòng, chép lại mức và người bán.
2. Cuối tháng, kế toán chọn tháng, xem bảng: nhân viên, cửa hàng, doanh số, hoa hồng, tổng.
3. Kế toán xuất tệp.

**Luồng khác và lỗi**

- **1a. Khách trả hàng:** ghi dòng âm theo mức đã chép, trừ vào tháng trả.
- **1b. Đổi người bán:** hoa hồng chuyển theo.
- **3a. Quản lý xuất:** chỉ được phạm vi của mình.

**Ví dụ:** đơn 1.000.000đ giảm 10%, mức 5%. Hoa hồng 45.000đ.
**Quy tắc:** phần mềm dừng ở bảng hoa hồng, không tính lương.

<a id="uc-808"></a>
### UC-808 · Xem hoa hồng tạm tính

| | |
|---|---|
| **Trạng thái** | Chưa làm (BC-10) |
| **Tác nhân** | Nhân viên |
| **Vào từ** | Trang "Doanh số của tôi" |
| **Điều kiện trước** | Đã có tính hoa hồng ([UC-807](#uc-807)) |
| **Kết quả** | Biết tháng này tạm được bao nhiêu |
| **Khi thất bại** | Không áp dụng, chỉ xem |

**Luồng chính (dự kiến)**

1. Nhân viên mở trang, thấy số tạm tính kèm câu "Có thể giảm khi khách trả hàng".

**Luồng khác và lỗi**

- **1a. Muốn xem của người khác hoặc xem quy tắc:** không được.

<a id="nhom-9"></a>
## Nhóm 9 · Hóa đơn điện tử và vận hành

<a id="uc-901"></a>
### UC-901 · Phát hành hóa đơn điện tử

| | |
|---|---|
| **Trạng thái** | Chưa làm (HD-01, HD-02), chờ kế toán (QĐ-01, QĐ-02) và nhà cung cấp (QĐ-14) |
| **Tác nhân** | Hệ thống phát hành; Kế toán xử lý hóa đơn lỗi |
| **Vào từ** | Tự chạy khi đơn hoàn thành |
| **Điều kiện trước** | Đơn hoàn thành, có thuế suất từng dòng |
| **Kết quả** | Mỗi đơn có đúng một hóa đơn, có số và mã tra cứu |
| **Khi thất bại** | **Đơn vẫn hoàn thành**; hóa đơn vào danh sách chưa gửi được |

**Luồng chính (dự kiến)**

1. Khách cần hóa đơn công ty đưa tên, mã số thuế, địa chỉ, email; thu ngân nhập lúc thu tiền.
2. Đơn hoàn thành và lưu xong. Hệ thống đưa việc phát hành vào hàng đợi.
3. Nhà cung cấp trả số hóa đơn và mã tra cứu. Hệ thống lưu lại.

**Luồng khác và lỗi**

- **3a. Nhà cung cấp hỏng:** thu ngân bán tiếp bình thường. Kế toán thấy hóa đơn ở danh sách lỗi, bấm "Gửi lại".
- **3b. Gửi lại nhiều lần:** chỉ ra một hóa đơn.

**Quy tắc:** cho tới khi QĐ-01 được trả lời, coi như mọi lần bán đều phải có hóa đơn.

<a id="uc-902"></a>
### UC-902 · Điều chỉnh hóa đơn khi trả, hủy

| | |
|---|---|
| **Trạng thái** | Chưa làm (HD-03), chờ kế toán viết ra cách điều chỉnh |
| **Tác nhân** | Hệ thống; Kế toán theo dõi |
| **Vào từ** | Tự chạy sau [UC-408](#uc-408), [UC-409](#uc-409) |
| **Điều kiện trước** | Đơn gốc đã có hóa đơn |
| **Kết quả** | Có hóa đơn điều chỉnh nối về hóa đơn gốc |
| **Khi thất bại** | Việc trả hàng vẫn xong; hóa đơn vào danh sách lỗi |

**Luồng chính (dự kiến)**

1. Khách trả hàng hoặc đơn bị hủy.
2. Hệ thống phát hành hóa đơn điều chỉnh cho đúng phần hàng đó.

**Luồng khác và lỗi**

- **1a. Trả hai lần trên một đơn:** hai hóa đơn điều chỉnh, cùng nối về một hóa đơn gốc.
- **2a. Hóa đơn gốc chưa phát hành được:** phải phát hành gốc trước.

<a id="uc-903"></a>
### UC-903 · Sao lưu và khôi phục

| | |
|---|---|
| **Trạng thái** | Đã có phần tự sao lưu. Bản sao **còn nằm trên chính máy chủ**; nơi lưu ngoài và khôi phục thử chờ VH-02 |
| **Tác nhân** | Lịch tự động; Người trực khi khôi phục |
| **Vào từ** | Lịch mỗi đêm |
| **Điều kiện trước** | Lịch trên máy chủ đang chạy |
| **Kết quả** | Có bản sao cơ sở dữ liệu và tệp đã tải lên |
| **Khi thất bại** | Người trực phải biết ([UC-905](#uc-905)) |

**Luồng chính**

1. 01:00 dọn bản sao cũ.
2. 01:30 sao lưu cơ sở dữ liệu và ảnh.
3. 03:00 kiểm bản sao gần nhất còn mới và không hỏng.

**Luồng khác và lỗi**

- **A. Máy chủ hỏng hẳn:** *(dự kiến)* lấy bản sao ở nhà cung cấp khác, khôi phục lên máy mới theo tài liệu.
- **B. Mất khóa ứng dụng `APP_KEY`:** số CCCD đã mã hóa không đọc lại được. Phải cất khóa ở nơi khác bản sao lưu.

**Quy tắc:** bản sao chưa từng khôi phục thử thì chưa được coi là bản sao.
**Liên quan:** `routes/console.php`, `config/backup.php`.

<a id="uc-904"></a>
### UC-904 · Giám sát truy cập, chặn địa chỉ mạng

| | |
|---|---|
| **Trạng thái** | Chưa làm. Có hồ sơ `giam-sat-truy-cap`, thẻ đề xuất VH-11 chưa được duyệt |
| **Tác nhân** | Chủ |
| **Vào từ** | Hệ thống › Giám sát truy cập (dự kiến) |
| **Điều kiện trước** | Có quyền của chủ |
| **Kết quả** | Biết đường dẫn nào lỗi hoặc chậm; chặn được địa chỉ phá hoại |
| **Khi thất bại** | Không ai bị chặn nhầm |

**Luồng chính (dự kiến)**

1. Chủ xem số lượt yêu cầu, thời gian phản hồi, lỗi theo thời gian.
2. Chủ bấm vào một đỉnh lỗi, xem các yêu cầu liên quan.
3. Chủ chọn một địa chỉ mạng, nhập lý do và thời hạn chặn.
4. Địa chỉ đó nhận từ chối (mã lỗi 403) cho tới khi hết hạn.

**Luồng khác và lỗi**

- **3a. Chặn chính địa chỉ đang dùng:** từ chối, để chủ không tự khóa mình ra ngoài.
- **4a. Chặn nhầm:** gỡ sớm; lịch sử chặn và gỡ vẫn còn.
- **A. Nhân viên mở thẳng đường dẫn:** bị từ chối.

**Quy tắc:** không tự động chặn.

<a id="uc-905"></a>
### UC-905 · Báo lỗi cho người trực

| | |
|---|---|
| **Trạng thái** | Chưa làm (VH-04), chờ máy chủ thật |
| **Tác nhân** | Lịch tự động; phụ: Dịch vụ thư |
| **Vào từ** | Tự chạy khi có lỗi |
| **Điều kiện trước** | Có địa chỉ thư của người trực |
| **Kết quả** | Người trực biết trước khi cửa hàng gọi |
| **Khi thất bại** | Lỗi vẫn nằm trong nhật ký máy chủ |

**Luồng chính (dự kiến)**

1. Có một trong ba việc: máy chủ báo lỗi, sao lưu hỏng, hàng đợi dừng.
2. Hệ thống gửi thư cho người trực, nêu việc gì, lúc nào.

**Luồng khác và lỗi**

- **1a. Một lỗi lặp lại 100 lần:** gộp lại, không gửi 100 thư.

**Quy tắc:** thư không chứa mật khẩu, số CCCD hay dữ liệu khách.

<a id="vong-doi"></a>
## 8. Vòng đời chứng từ

Mỗi mũi tên ghi ca sử dụng gây ra thay đổi. Không có mũi tên nghĩa là hệ thống từ chối.

### 8.1 Đơn trực tuyến

```mermaid
stateDiagram-v2
    [*] --> cho_xac_nhan : UC-505 khách đặt
    cho_xac_nhan --> cho_xac_nhan : UC-513 chuyển cửa hàng
    cho_xac_nhan --> dang_giao : UC-509 xác nhận, trừ tồn
    cho_xac_nhan --> da_huy : UC-508 khách hủy, UC-512 cửa hàng hủy
    dang_giao --> hoan_thanh : UC-510 đã giao, thu tiền
    dang_giao --> giao_that_bai : UC-511 cộng lại tồn
    hoan_thanh --> [*]
    da_huy --> [*]
    giao_that_bai --> [*]
```

### 8.2 Đơn tại quầy (dự kiến)

```mermaid
stateDiagram-v2
    [*] --> hoan_thanh : UC-403 thu tiền, trừ tồn
    hoan_thanh --> da_huy : UC-408 trong ca, có lý do
    hoan_thanh --> hoan_thanh : UC-409 thêm một đơn trả riêng
    da_huy --> [*]
```

Trả hàng không đổi trạng thái đơn gốc. Nó tạo một đơn mới có số âm nối về đơn gốc.

### 8.3 Phiếu nhập hàng

```mermaid
stateDiagram-v2
    [*] --> ban_nhap : UC-305 lưu nháp
    ban_nhap --> hoan_thanh : trong hạn mức, cộng tồn
    ban_nhap --> cho_duyet : vượt hạn mức
    cho_duyet --> hoan_thanh : UC-306 duyệt, cộng tồn
    cho_duyet --> ban_nhap : UC-306 từ chối, có lý do
    hoan_thanh --> [*]
```

### 8.4 Phiếu chuyển kho

```mermaid
stateDiagram-v2
    [*] --> ban_nhap : UC-308 lưu nháp
    ban_nhap --> cho_duyet : UC-308 gửi duyệt
    cho_duyet --> dang_chuyen : UC-309 duyệt, trừ tồn nơi gửi
    cho_duyet --> ban_nhap : UC-309 từ chối
    dang_chuyen --> da_nhan : UC-310 cộng tồn nơi nhận
    ban_nhap --> da_huy : hủy
    cho_duyet --> da_huy : hủy
    da_nhan --> [*]
    da_huy --> [*]
```

### 8.5 Phiếu kiểm kê

```mermaid
stateDiagram-v2
    [*] --> ban_nhap : UC-311 bắt đầu đếm
    ban_nhap --> hoan_thanh : không lệch
    ban_nhap --> cho_duyet : có lệch
    cho_duyet --> hoan_thanh : UC-312 duyệt, ghi chênh lệch
    cho_duyet --> ban_nhap : UC-312 từ chối, xóa số đếm món lệch
    ban_nhap --> da_huy : hủy
    hoan_thanh --> [*]
    da_huy --> [*]
```

### 8.6 Ca làm, đánh giá, bài viết

```mermaid
stateDiagram-v2
    state "Ca làm" as ca {
        [*] --> dang_mo : UC-401 mở ca
        dang_mo --> da_dong : UC-412 đóng ca
        da_dong --> da_xac_nhan : UC-412 quản lý xác nhận
    }
    state "Đánh giá" as dg {
        [*] --> dg_cho_duyet : UC-704 khách gửi
        dg_cho_duyet --> dg_da_duyet : UC-705 duyệt
        dg_cho_duyet --> dg_tu_choi : UC-705 từ chối
        dg_da_duyet --> dg_tu_choi : bỏ duyệt
        dg_tu_choi --> dg_da_duyet : duyệt lại
    }
```

Trạng thái ca làm suy ra từ giờ mở, giờ đóng và người xác nhận, không phải một cột riêng. Bài viết và sản phẩm có ba trạng thái `ban_nhap`, `cho_duyet`, `da_dang`, đổi qua lại tự do; chỉ hiện trên trang web khi `da_dang` và đã tới giờ đăng.

<a id="trinh-tu"></a>
## 9. Ba luồng đi qua nhiều người

### 9.1 Một đơn trực tuyến từ lúc đặt tới lúc thu tiền

```mermaid
sequenceDiagram
    actor K as Khách
    participant W as Trang web
    participant H as Hệ thống
    actor N as Nhân viên cửa hàng
    actor G as Người giao
    K->>W: Chọn khu vực, bấm Đặt hàng
    W->>H: Giỏ, người nhận, tổng tiền đang thấy
    H->>H: Đọc lại giá, tìm cửa hàng gần nhất đủ mọi món
    alt Giá đổi hoặc không nơi nào đủ hàng
        H-->>K: Báo lý do, giỏ còn nguyên
    else Đặt được
        H-->>K: Trang đơn, chờ xác nhận
        H-->>N: Chuông Đơn mới
    end
    N->>H: Xác nhận và giao, chọn người giao
    alt Cửa hàng vừa bán hết
        H-->>N: Không đủ hàng, tồn không đổi
        N->>H: Chuyển đơn hoặc hủy đơn
    else Đủ hàng
        H->>H: Trừ tồn, chép giá vốn
        N->>G: Giao hàng thật
    end
    G->>K: Giao hàng, thu tiền
    G->>N: Nộp tiền
    N->>H: Đã giao, đã thu tiền
    H->>H: Ghi khoản thu hộ, tính hạn bảo hành
    K->>W: Xem đơn, thấy ngày hết bảo hành
```

### 9.2 Một phiếu nhập vượt hạn mức

```mermaid
sequenceDiagram
    actor T as Thủ kho
    participant H as Hệ thống
    actor Q as Quản lý
    actor KT as Kế toán
    T->>H: Quét hàng, nhập giá, Hoàn thành
    H->>H: Tính tổng gồm thuế, so hạn mức 20 triệu
    H-->>T: Vượt hạn mức, chuyển chờ duyệt
    H-->>Q: Chuông chờ duyệt
    alt Từ chối
        Q->>H: Từ chối kèm lý do
        H-->>T: Phiếu về bản nháp, hiện lý do
        T->>H: Sửa rồi gửi lại
    else Duyệt
        Q->>H: Duyệt
        H->>H: Cộng tồn, tính giá vốn bình quân, ghi sổ kho
        H-->>KT: Nợ nhà cung cấp tăng
        KT->>H: Ghi phiếu chi khi trả tiền
    end
```

### 9.3 Giảm giá vượt ngưỡng tại quầy (dự kiến)

```mermaid
sequenceDiagram
    actor K as Khách
    actor T as Thu ngân
    participant M as Máy bán hàng
    participant H as Máy chủ
    actor Q as Quản lý
    K->>T: Đưa hàng
    T->>M: Quét mã, bấm Thu tiền
    T->>M: Giảm 15%
    M-->>T: Vượt 10%, cần ghi lý do
    T->>M: Ghi lý do
    M->>H: Gửi giỏ, giảm giá và lý do trong một lần
    H->>H: Kiểm ca, giá, lý do, tồn
    alt Thiếu lý do hoặc thiếu tồn
        H-->>M: Từ chối, giỏ còn nguyên
    else Hợp lệ
        H->>H: Ghi đơn, trừ tồn, ghi tiền vào ca
        H-->>M: Mã đơn, tiền thối
        M-->>K: Hóa đơn
        H-->>Q: Chuông báo giảm 15% kèm lý do
    end
```

<a id="phat-hien"></a>
## 10. Phát hiện khi đối chiếu và câu hỏi còn mở

Những điểm này lộ ra khi so luồng với mã. Tài liệu này **chưa sửa mã và chưa quyết thay** cho điểm nào.

### 10.1 Thiếu trong luồng đang chạy

| # | Điểm thiếu | Hậu quả thực tế | Ca |
|---|---|---|---|
| 1 | Phiếu nhập nháp không hủy, không xóa được. Mã có trạng thái `da_huy` nhưng không nơi nào dùng | Phiếu lập nhầm nằm lại danh sách mãi | [UC-305](#uc-305) |
| 2 | Duyệt phiếu chuyển xong **không báo chuông cho nơi nhận** | Hàng tới mà nơi nhận không biết phải bấm nhận; tồn thiếu trên máy | [UC-310](#uc-310) |
| 3 | Từ chối phiếu chuyển không ghi được lý do, trong khi phiếu nhập và kiểm kê bắt buộc có | Người lập không biết sửa gì | [UC-309](#uc-309) |
| 4 | Tiền thu hộ của người giao không mở ca không nằm trong ca nào | Két lệch, phải đối chiếu tay tới khi có QUAY-13 | [UC-413](#uc-413) |
| 5 | Đặt hàng không giữ tồn | Hai khách đặt cái cuối cùng thì đơn sau thiếu hàng lúc xác nhận. Đây là lựa chọn có chủ ý, nhưng cửa hàng cần biết | [UC-505](#uc-505) |

### 10.2 Quyền cần xem lại

| # | Điểm | Đề nghị |
|---|---|---|
| 6 | Kế toán mẫu không xem được sản phẩm, trong khi nghiệp vụ giao kế toán xác nhận thuế suất | Cấp quyền chỉ xem sản phẩm cho Kế toán |
| 7 | Thu ngân mẫu không có quyền khách hàng, mà đổi điểm cần biết số điểm của khách | Khi làm KH-03, chỉ trả số điểm theo số điện thoại, không mở cả hồ sơ |
| 8 | Chủ và quản lý cấp trên không bán tại quầy được nếu không có phân công ở cửa hàng | Ghi vào hướng dẫn (VH-07) để không tưởng là lỗi |

### 10.3 Câu hỏi chủ cần trả lời

| # | Câu hỏi | Chặn |
|---|---|---|
| 10 | Thu ngân quên đóng ca: đã chốt 28/12/2026, ca ngày trước bị chặn. Quản lý đóng hộ vẫn chưa làm | QUAY-12 |
| 11 | Đơn mua trên trang web có được trả tại cửa hàng không, hoàn từ đâu? QĐ-12 chỉ nói về đơn mua tại quầy, và phiếu QUAY-10 đang để ngoài phạm vi | Trả hàng cho đơn trực tuyến |
| 12 | Các thẻ quyết định còn mở: QĐ-01, QĐ-02, QĐ-10, QĐ-13, QĐ-14, QĐ-15, QĐ-16, QĐ-17 | Xem [phieu-viec.md](phieu-viec.md) mục 4 |

### 10.4 Tài liệu lệch mã

| # | Điểm lệch |
|---|---|
| 13 | [co-so-du-lieu.md](co-so-du-lieu.md) ghi trạng thái đánh giá có `thu_rac`; mã dùng `tu_choi` |

### 10.5 Đã viết nhưng chưa nơi nào gọi

Đây là phần làm trước cho thẻ sau, không phải mã thừa: `CaLamViec::caDeBan` (chờ QUAY-03).

## Cập nhật tài liệu này

Khi một thẻ xong: đổi trạng thái ở bảng danh mục, màu trong sơ đồ và dòng "Trạng thái" của ca; bỏ chữ "dự kiến"; thay câu mô tả lỗi bằng câu báo thật trong mã.
