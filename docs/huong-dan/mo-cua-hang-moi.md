# Mở cửa hàng mới: danh sách kiểm

Dùng mỗi lần mở thêm một cửa hàng. In ra hoặc chép thành bản riêng rồi đánh dấu từng ô. Mở cửa hàng chỉ cần nhập liệu trên trang quản trị (địa chỉ kết thúc bằng `/admin`).

Mỗi bước ghi **ai làm** và **xong khi** nào. Tên in đậm là tên menu hoặc nút trên màn hình. **Chủ** phải chọn nơi làm là **doanh nghiệp** (ô trên cùng) khi tạo cửa hàng.

Danh sách này **chưa được làm thật lần nào**. Vướng chỗ nào thì ghi lại để sửa trang này.

## Trước khai trương một tuần

### Thiết bị

- [ ] **Máy bán hàng**: máy tính hoặc máy tính bảng, trình duyệt mới. *Chủ.* Xong khi: mở được trang `/admin` trên máy đó.
- [ ] **Mạng internet** tại quầy, nên có thêm mạng dự phòng (ví dụ phát từ điện thoại). Mất mạng thì không bán được. *Chủ.* Xong khi: máy bán hàng vào được trang ở đúng chỗ đặt quầy.
- [ ] **Máy quét mã vạch** loại gõ như bàn phím và tự nhấn Enter sau mỗi lần quét. *Chủ.* Xong khi: quét một mã vào ô ghi chú bất kỳ thì hiện số và xuống dòng.
- [ ] **Máy in hóa đơn khổ 80 mm**. Loại máy chưa chốt. Hiện hóa đơn in qua hộp thoại in của trình duyệt, nên máy phải được cài trên máy bán hàng. *Chủ.* Xong khi: in được một trang thử.
- [ ] **Két tiền**. Phần mềm chưa tự mở két: mở bằng tay. *Chủ.* Xong khi: két đã đặt ở quầy và có người giữ chìa.
- [ ] **Máy in tem** cuộn 50 × 30 mm, nếu hàng cần dán mã. *Chủ.* Xong khi: in được một tem thử (bước in tem ở dưới).

### Đơn vị và tài khoản

- [ ] **Tạo cửa hàng**: **Cơ cấu tổ chức** → **Tạo mới đơn vị**, loại cửa hàng. Điền tên, mã không trùng, điện thoại, địa chỉ (in trên hóa đơn) và **Tỉnh / Thành phố**. Điền cả **Tọa độ** nếu cửa hàng sẽ giao đơn web. Ô **Nhận đơn trực tuyến** để tắt đến ngày mở. *Chủ.* Xong khi: cửa hàng hiện trong cây đơn vị.
  - Không dùng tệp nạp công ty của máy chủ cho bước này: tệp đó chỉ nạp được lần đầu, khi công ty chưa có đơn vị nào.
- [ ] **Tạo kho riêng** cho cửa hàng, chỉ khi cửa hàng có kho tách riêng. *Chủ.* Xong khi: kho hiện trong cây đơn vị.
- [ ] **Tạo tài khoản quản lý**: **Nhân viên** → **Tạo mới nhân viên**, phần **Phân công** chọn đúng cửa hàng mới, vai trò **Quản lý**. Mỗi người một email. *Chủ.* Xong khi: quản lý tự đăng nhập được.
- [ ] **Tạo tài khoản thủ kho, thu ngân** (và kế toán nếu có) ở đúng cửa hàng hoặc kho. *Quản lý.* Xong khi: từng người đăng nhập được, ô trên cùng hiện đúng cửa hàng và vai trò.
- [ ] **Đổi mật khẩu ban đầu**: ô tròn góc trên phải → **Hồ sơ của tôi** → **Bảo mật**. *Từng người.* Xong khi: đăng nhập được bằng mật khẩu mới.

### Hàng hóa và tồn đầu kỳ

- [ ] **Chọn hàng cửa hàng sẽ bán**: **Chọn hàng cho cửa hàng**, tích mặt hàng → **Đưa vào cửa hàng**. Đưa vào rồi chưa bỏ ra được. Hàng chưa chọn thì quầy không bán được. *Quản lý.* Xong khi: danh sách đủ các món định bày.
- [ ] **Thêm mặt hàng chưa có trong hệ thống**: **Sản phẩm** → **Tạo mới sản phẩm** hoặc **Nhập từ tệp**. Tệp này chỉ nhận mã hàng mới; mã đã có thì bị báo lỗi và không dòng nào được ghi (tồn của hàng đã có nhập bằng **Nhập tồn đầu kỳ** ở bước dưới). *Chủ.* Xong khi: tìm thấy mặt hàng ở **Sản phẩm**, rồi quay lại bước chọn hàng.
- [ ] **Đưa hàng về cửa hàng** theo đúng nguồn của hàng. Mỗi lô chỉ ghi **một** cách, ghi hai lần là tồn bị gấp đôi.

  | Hàng từ đâu | Làm ở đâu | Ai |
  |---|---|---|
  | Đã nằm sẵn ở cửa hàng, chưa có trên máy | Mặt hàng đã có trong danh mục: **Kho** → **Nhập tồn đầu kỳ**, một tệp cho cả cửa hàng ([cách làm](thu-kho.md#nhập-tồn-đầu-kỳ-khi-mở-cửa-hàng-hoặc-kho)). Mặt hàng mới: điền luôn trong tệp **Nhập từ tệp** | Chủ hoặc quản lý (mặt hàng mới: chủ) |
  | Chuyển từ kho hoặc cửa hàng khác | **Chuyển kho** ([cách làm](thu-kho.md#chuyển-hàng-giữa-kho-và-cửa-hàng)) | Thủ kho, quản lý duyệt |
  | Mua mới của nhà cung cấp | **Phiếu nhập hàng** ([cách làm](thu-kho.md#nhập-hàng-khi-nhà-cung-cấp-giao)) | Thủ kho |

  **Nhập tồn đầu kỳ** làm trước mọi phiếu khác của mặt hàng đó ở cửa hàng: đã có nhập xuất thì không nhập được nữa, và ghi rồi chưa sửa được trên màn hình. Xong khi: **Còn hàng ở đâu** hiện đúng số ở cửa hàng mới.
- [ ] **In tem** cho hàng chưa có mã vạch: **Sản phẩm** → **In tem** ở dòng mặt hàng. *Thủ kho.* Xong khi: dán tem và quét ra đúng món.
- [ ] **Đặt mức tồn tối thiểu**: **Mức tồn tối thiểu**, chọn cửa hàng, gõ số, lưu. *Quản lý.* Xong khi: các món chính đã có mức.

## Trước khai trương một ngày

### Cài đặt chung

Ba mục này dùng chung cho mọi cửa hàng: sửa là đổi cả công ty.

- [ ] **Ngưỡng cần duyệt**: **Cài đặt** → xem mức giảm giá, nộp tiền về công ty, phiếu chi, phiếu nhập. *Chủ.* Xong khi: chủ đồng ý với các mức đang đặt và đã báo cho quản lý mới.
- [ ] **Tài khoản nhận chuyển khoản**: **Cài đặt**, đủ ba ô ngân hàng, số tài khoản, tên. *Chủ.* Xong khi: quầy hiện mã QR và đã quét thử, chuyển số tiền nhỏ về đúng tài khoản. Chưa chọn được tài khoản thì để trống và báo thu ngân cách nhận chuyển khoản.
- [ ] **Đơn trên trang web**: **Cài đặt** → ô **Nhận đơn trên trang web** đang bật hay tắt theo ý chủ. *Chủ.* Xong khi: đã quyết định cửa hàng mới có giao đơn web hay không. Không giao thì để tắt **Nhận đơn trực tuyến** của cửa hàng.

### Tập huấn

Mỗi người đọc trang của mình và làm thử ngay trên máy của cửa hàng.

- [ ] Thu ngân đọc [Thu ngân](thu-ngan.md): mở ca, bán, giảm giá, đổi trả, đóng ca. Xong khi: nói và chỉ được từng bước mà không cần nhắc.
- [ ] Thủ kho đọc [Thủ kho](thu-kho.md): nhập, chuyển, kiểm kê.
- [ ] Quản lý đọc [Quản lý cửa hàng](quan-ly-cua-hang.md): duyệt ca, duyệt giảm giá, sổ quỹ, đơn web.
- [ ] Mọi người biết [chấm công](README.md#chấm-công).

### Kiểm tra lần cuối

- [ ] **Đếm lại hàng trên kệ** so với **Còn hàng ở đâu**. Lệch thì lập **Kiểm kê**. *Thủ kho, quản lý duyệt.* Xong khi: số khớp.
- [ ] **Tiền lẻ đầu ca** đã có trong két. *Quản lý.* Xong khi: đã đếm và ghi lại số.

## Ngày mở

Đơn thử là đơn thật trên máy. Chọn món rẻ, trả hoặc hủy ngay để tiền và tồn về như cũ.

- [ ] **Mở ca**: **Ca làm**, gõ tiền đầu ca, **Mở ca** ([cách làm](thu-ngan.md#1-mở-ca-bắt-buộc-chưa-mở-ca-thì-không-thu-tiền-được)). *Thu ngân.* Xong khi: vào được **Bán hàng**, đầu trang đúng tên cửa hàng.
- [ ] **Bán thử một đơn** bằng máy quét, thu tiền mặt, **In hóa đơn**. *Thu ngân.* Xong khi: hóa đơn in ra đúng địa chỉ, điện thoại cửa hàng.
- [ ] **Trả thử đơn đó**: **Đổi, trả hàng** ([cách làm](thu-ngan.md#4-trả-hàng-đổi-hàng)). *Thu ngân.* Xong khi: đã hoàn tiền vào két và tồn món đó trở lại như cũ.
- [ ] **Đóng ca**: đếm két, **Đóng ca** ([cách làm](thu-ngan.md#6-đóng-ca-đếm-két)). *Thu ngân.* Xong khi: máy báo **Khớp**.
- [ ] **Xác nhận ca thử**: **Ca chờ xác nhận** → **Xác nhận**. *Quản lý (không phải người mở ca).* Xong khi: ca không còn trong danh sách chờ.
- [ ] **Xem sổ quỹ**: **Sổ quỹ**, chọn cửa hàng mới. *Quản lý.* Xong khi: có một khoản thu, một khoản hoàn bằng nhau.
- [ ] **Bật nhận đơn web**, nếu cửa hàng giao đơn web: **Cơ cấu tổ chức** → sửa cửa hàng, kiểm tra ô **Tọa độ**, bật **Nhận đơn trực tuyến**, lưu. Muốn đặt trước thì bật sớm và chọn **Nhận đơn từ ngày**. *Chủ hoặc quản lý cấp trên.* Xong khi: đã lưu.
- [ ] **Đặt thử một đơn web** giao đến địa chỉ gần cửa hàng, nếu có giao. Máy chỉ giao từ cửa hàng cách nơi nhận dưới bán kính giao trong **Cài đặt** (mặc định 100 km) và còn đủ hàng; xa hơn thì khách không đặt được. *Chủ đặt, quản lý xử lý.* Xong khi: đơn hiện ở **Đơn trực tuyến** của cửa hàng mới, sau đó bấm **Hủy đơn** và ghi "đơn thử". Đừng bấm **Từ chối**: đơn sẽ sang cửa hàng khác.
- [ ] **Mở ca thật** và bắt đầu bán. *Thu ngân.* Xong khi: đơn khách đầu tiên đã ghi.

## Tuần đầu

Làm mỗi ngày, đủ bảy ngày. Ô nào làm đủ bảy ngày thì đánh dấu.

- [ ] **Két**: đóng ca cuối ngày, **Ca chờ xác nhận**, so tiền thật với **Sổ quỹ**. *Quản lý.* Xong khi: khớp cả bảy ngày.
- [ ] **Tồn**: đếm vài món bán nhiều bằng **Kiểm kê**, xem **Sổ kho** nếu lệch. *Thủ kho.* Xong khi: không còn lệch chưa rõ lý do.
- [ ] **Hàng sắp hết**: xem **Bảng điều khiển** và **Dự trù nhập hàng**. Tuần đầu chưa đủ số bán nên gợi ý còn thô, quản lý tự xem lại. *Quản lý.* Xong khi: không để hết món đang bán chạy.
- [ ] **Đơn web**, nếu có giao: **Đơn trực tuyến** → tab **Chờ xác nhận**. *Quản lý, thu ngân.* Xong khi: không đơn nào chờ quá lâu.
- [ ] **Lỗi và chỗ vướng**: ghi ngày, màn hình, việc đang làm, máy báo gì. *Mọi người ghi, quản lý gom gửi chủ.* Xong khi: chủ đã nhận bản gom cuối tuần.
- [ ] **Sửa danh sách kiểm này** theo chỗ vướng trước khi mở cửa hàng tiếp theo. *Chủ.* Xong khi: trang đã sửa.
