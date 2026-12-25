# Thiết kế bài viết kiểu WordPress và hỗ trợ SEO

## Bối cảnh và căn cứ

Mục tiêu và phạm vi xem `proposal.md`. Đây là thiết kế phiên bản 2 ngày 24/12/2026, đã được người yêu cầu duyệt trước triển khai. Bản này bổ sung tiêu chí người yêu cầu nhấn mạnh: chỉ hoàn thành khi bộ soạn kéo thả và định dạng chữ mượt như WordPress. Kết quả thực tế ở `kiem-chung.md`.

Nguồn kiến trúc xác minh được là `AGENTS.md`, `openspec/specs/architecture-first/spec.md`, `docs/co-so-du-lieu.md` mục 4.6 và `docs/nghiep-vu.md` mục 7.1. Không tìm thấy tệp tên `architecture` hoặc `architechture` riêng ngoài đặc tả quy trình kiến trúc trong kho mã hiện tại.

Đã dùng `codegraph explore` trước tìm kiếm mã; đối chiếu trực tiếp mã đang có, gồm cả các sửa đổi chưa lưu phiên bản. Kỹ năng thực dùng: `thiet-ke-chuc-nang` và `openspec-propose`. Phiên không có các kỹ năng thiết kế chuyên biệt mà kỹ năng dự án gợi ý; thay thế bằng khảo sát thành phần Filament hiện có và tài liệu chính thức. Chưa mở giao diện thật trong bước thiết kế.

| Nguồn đã kiểm tra | Điều thấy được | Quyết định |
| --- | --- | --- |
| `app/Filament/Resources/BaiViet/BaiVietResource.php`, ba trang trong `Pages` | Biểu mẫu một cột, dùng `KhungSoan`, chuyên mục nhiều lựa chọn, hẹn giờ, thùng rác | Giữ điểm vào, tách bố cục sang `Schemas/BaiVietForm.php` |
| `app/Models/BaiViet.php`, `app/Concerns/DangLenWeb.php` | Có giới hạn nội dung 500.000 byte, lọc khi hiện, ghi người viết, quy tắc thời điểm đăng | Tái dùng các quy tắc; không sao chép xử lý hẹn giờ vào giao diện |
| `app/Policies/BaiVietPolicy.php`, `DanhMucPolicy.php`, `SetActiveOrgUnit.php`, `AdminPanelProvider.php` | Quyền ghi theo đơn vị gốc; ngữ cảnh Spatie lấy từ khóa phiên `active_org_unit_id`; Filament đã mở giao dịch cho lưu | Tất cả nút vẫn qua quyền máy chủ; xem trước khởi tạo cùng ngữ cảnh quyền |
| `app/Support/TinTuc.php`, `TinTucController.php`, `routes/web.php` | Mọi truy vấn công khai lọc loại tin, trạng thái, giờ và thùng rác; danh sách không nạp toàn bộ nội dung | Giữ truy vấn dùng chung; thêm xử lý địa chỉ cũ sau khi không thấy địa chỉ hiện hành |
| `app/Support/TheSeo.php`, `MayTimKiemController.php`, `ChanLapChiMuc.php`, `tests/Feature/TimKiemTest.php` | Có SEO tự động, địa chỉ theo `APP_URL`, sơ đồ theo dữ liệu đang hiện; chưa có dữ liệu có cấu trúc cho bài | Thêm cách dựng SEO bài vào `TheSeo`, giữ hợp đồng sản phẩm và danh sách tin |
| `app/Models/SanPham.php`, `SanPhamForm.php`, `KhungSoan.php` | Đang có thay đổi hai cột và quan hệ `seo()` ghi khi cần; khung soạn dùng chung chỉ chèn ảnh từ kho | Tái dùng cách lưu SEO, bộ chọn ảnh và khung soạn; không sửa luồng sản phẩm để phục vụ bố cục bài |
| `app/Providers/AppServiceProvider.php`, tệp tạo bảng `seo` | Đã khai ánh xạ đa hình `bai_viet`; bảng `seo` thuộc thư viện, chưa có ràng buộc không trùng cho cặp chủ thể | Dùng quan hệ đa hình với mã `bai_viet`, khóa dòng bài khi sửa để tránh tạo SEO lặp |
| `tham-khao/README.md` | Bản mẫu hiện có tập trung bán hàng và tổng quan, không có màn hình soạn bài | Không dùng bản mẫu bán hàng làm căn cứ cho nghiệp vụ biên tập |
| [Tài liệu soạn bài WordPress](https://wordpress.org/documentation/article/write-posts-classic-editor/) | Tiêu đề và nội dung ở vùng chính; các hộp đăng, chuyên mục và ảnh đại diện phục vụ xuất bản | Áp dụng cách tổ chức thông tin; dùng bộ soạn Filament hiện có |
| [Google về tiêu đề](https://developers.google.com/search/docs/appearance/title-link), [mô tả](https://developers.google.com/search/docs/appearance/snippet) | Google có thể chọn tiêu đề, đoạn trích khác dữ liệu khai báo | Ghi rõ bản minh họa, gợi ý độ dài; không đặt điểm số hoặc cam kết thứ hạng |
| [Google về bài viết](https://developers.google.com/search/docs/appearance/structured-data/article) | Hỗ trợ `Article`, ngày đăng, cập nhật, tác giả và ảnh thật | Dựng dữ liệu từ bài đang hiển thị và cho thông tin tương ứng xuất hiện trên trang |

`openspec/specs/noi-dung-trang-web/spec.md` còn ghi ảnh chèn không tính đang dùng và có mô tả xóa hẳn ở tầng dữ liệu. Đặc tả `bai-viet-tin-tuc`, mã hiện hành và hồ sơ `nd-01-man-hinh-bai-viet` đã có quy tắc mạnh hơn về giữ ảnh, giao diện không xóa hẳn. Thay đổi này giữ hành vi đang chạy, không mở quyền xóa hẳn và không bỏ bảo vệ ảnh; ghi nhận phần tài liệu cũ để đối chiếu khi đồng bộ, không tự mở rộng phạm vi.

## Bố cục và luồng thao tác

```text
Nội dung → Bài viết → Thêm bài viết / Sửa bài viết
┌────────────────────────────────┬──────────────────────┐
│ Tiêu đề                        │ Đăng                 │
│ Đường dẫn                      │ Trạng thái, giờ đăng │
│ Nội dung có định dạng          │ Lưu / Đăng / Cập nhật│
│ Chèn ảnh từ kho                │ Xem trước đã lưu     │
│                                ├──────────────────────┤
│ Hiển thị khi tìm kiếm (SEO)     │ Chuyên mục           │
│ Bản minh họa, tiêu đề, mô tả    ├──────────────────────┤
│                                │ Ảnh đại diện         │
└────────────────────────────────┴──────────────────────┘
```

Từ màn hình rộng `lg`, cột chính chiếm hai phần và cột phụ một phần. Ở 375 điểm ảnh các hộp xếp một cột theo thứ tự tiêu đề → nội dung → SEO → Đăng → chuyên mục → ảnh. Nhãn và thông báo có dấu; nút có chữ, thể hiện đang xử lý, ngăn gửi lặp; lỗi gần trường và đưa được tiêu điểm tới trường sai. Giữ nội dung khi lỗi, có cảnh báo rời trang với dữ liệu chưa lưu.

| Thao tác | Dữ liệu, quyền | Kết quả và trạng thái lỗi |
| --- | --- | --- |
| Thêm/sửa nội dung | Tiêu đề 255 ký tự, đường dẫn chữ thường không dấu và gạch ngang tối đa 255, loại hợp lệ, nội dung tối đa 500.000 byte | Tạo đường dẫn khi ô đang trống; giữ đường dẫn người viết đã sửa. Trùng hoặc sai thì báo tại trường, không tự ghi đè bài khác |
| Lưu nháp/chờ duyệt | Quyền tạo hoặc sửa theo quy tắc hiện có | Chọn trạng thái tương ứng, lưu mọi phần trong một giao dịch; hiển thị “Đã lưu bản nháp” hoặc “Đã lưu, chờ duyệt” |
| Đăng/hẹn giờ/cập nhật | Cùng quyền ghi hiện có; giờ nhập `Asia/Ho_Chi_Minh` | Đăng ngay nếu giờ trống, hẹn giờ nếu tương lai; thông báo đúng trạng thái. Lưu lỗi thì trả trạng thái biểu mẫu về trước thao tác |
| Chọn chuyên mục | Danh sách cha con hiện có, chọn nhiều, chỉ với tin tức | Danh sách trống có hướng dẫn; đổi thành trang tĩnh thì bỏ chuyên mục trong giao dịch |
| Chọn/chèn ảnh | `KhungSoan`, bộ chọn ảnh của dự án, quy tắc quyền kho ảnh hiện hành | Hiện trạng thái đang tải, rỗng và lỗi có thử lại. Ảnh chèn có văn bản thay thế; tải trực tiếp ngoài kho tiếp tục bị tắt |
| Sửa SEO | Tiêu đề riêng tối đa 120 ký tự, mô tả riêng tối đa 320 ký tự theo quy ước đang dùng cho sản phẩm | Minh họa cập nhật khi rời ô; trường trống lấy dữ liệu từ bài; gợi ý khoảng 60/160 ký tự chỉ mang tính biên tập |
| Xem trước | Chỉ tin đã lưu, không thùng rác; cần quyền sửa | Mở nội dung đã lưu ở thẻ mới. Chưa có bản ghi hoặc có dữ liệu chưa lưu thì nhắc “Lưu bài trước khi xem trước”; không tự đăng |
| Xem trên trang web | Chỉ tin đang công khai | Mở địa chỉ hiện hành; không hiện nút cho nháp, trang tĩnh hoặc tin chưa đến giờ |
| Bỏ vào thùng rác/khôi phục | Quyền xóa/khôi phục hiện có | Giữ nội dung, SEO và các địa chỉ; bài bị xóa không còn công khai |

Loại trang tĩnh tiếp tục soạn và lưu SEO được; xuất bản trang tĩnh công khai, bình luận và phục hồi từng phiên bản nội dung chưa thuộc phạm vi. Nhật ký `activity_log` hiện có không được giới thiệu là chức năng phục hồi phiên bản.

## Trách nhiệm và luồng dữ liệu

### Bộ soạn trực quan là điều kiện nghiệm thu bắt buộc

Khảo sát bổ sung: `vendor/filament/forms/src/Components/RichEditor.php` có thanh công cụ nổi, thanh công cụ bám khi cuộn, màu chữ, tô nền và `resizableImages()`. `resources/js/components/rich-editor/extensions.js` của thư viện cho thấy các khối mở rộng riêng có thể kéo, nhưng chưa có tay nắm kéo chung cho đoạn văn, tiêu đề và danh sách. Không coi bật `customBlocks()` là đáp ứng kéo thả mọi loại nội dung.

[Tài liệu Filament 5](https://filamentphp.com/docs/5.x/forms/rich-editor) và mã cài đặt có hợp đồng `RichContentPlugin::getTipTapJsExtensions()`. Bộ soạn xuất `window.FilamentRichEditor.tiptap` gồm lõi Tiptap, `pmState`, `pmView`, `pmModel` để phần mở rộng dùng chung một thực thể ProseMirror. [Tài liệu tay nắm Tiptap](https://tiptap.dev/docs/editor/extensions/functionality/drag-handle) xác nhận mô hình kéo các nút nội dung; dự án sẽ làm phần mở rộng nhỏ bằng các mô-đun đã được Filament xuất, không cài thêm bộ soạn hoặc sao chép mã trong `vendor`.

- Tạo phần mở rộng `KeoThaKhoi` theo `RichContentPlugin`, mô-đun `resources/js/filament/keo-tha-khoi.js` và kiểu dáng riêng được đóng gói bằng Vite, đăng ký tại điểm tài nguyên Filament hiện hành. Không nạp thư viện từ nguồn ngoài khi mở màn hình.
- Phần JavaScript cung cấp tay nắm cạnh khối cấp ngoài cùng, nhận diện vị trí khối bằng mô hình tài liệu, chọn và di chuyển khối bằng giao dịch ProseMirror. Không sắp xếp HTML trực tiếp trên DOM vì có thể làm lệch trạng thái, mất vùng chọn và không hoàn tác được. Hỗ trợ đoạn, tiêu đề, trích dẫn, cả danh sách và đoạn chứa ảnh đứng riêng. Không tách một mục con ra khỏi danh sách khi người viết kéo cả danh sách.
- Tay nắm, vạch vị trí thả, nút chuyển lên/xuống và nhãn tiếng Việt là giao diện thao tác; phần điều khiển không được lưu vào HTML bài. Kéo cùng vị trí, thả ngoài vùng hoặc nhấn thoát không thay dữ liệu. Đảm bảo khối chỉ di chuyển một lần và vào lịch sử hoàn tác như một thao tác.
- Mở rộng `KhungSoan::make()` bằng lựa chọn bật trải nghiệm cho bài viết; nơi gọi sản phẩm giữ cấu hình hiện hành để tránh đổi hành vi ngoài phạm vi. Bật thanh công cụ bám khi cuộn và thanh nổi theo vùng chọn, nhóm định dạng thông dụng, màu chữ, tô nền, h2/h3, căn lề, liên kết, danh sách, trích dẫn và hoàn tác/làm lại. Tiêu đề chính h1 thuộc trang bài.
- Chèn ảnh thành một đoạn ảnh riêng để có thể kéo nguyên khối; bài cũ có ảnh nằm trong đoạn vẫn mở được và giữ nguyên. Giữ chọn ảnh từ kho, thêm trường văn bản thay thế theo từng lần chèn, cho đổi kích thước giữ tỷ lệ. Không tự kéo ảnh từ tệp máy hoặc dán ảnh ngoài kho vào bài.
- Gõ, chọn chữ, kéo thả, định dạng, hoàn tác đều xử lý trong trình duyệt. Không bật gửi dữ liệu máy chủ theo từng phím cho `noi_dung`; chỉ đồng bộ khi cần lưu hoặc rời ô. Không tái dựng tài liệu khi đang ghép dấu tiếng Việt. Khi thành phần bị tháo do điều hướng Livewire phải hủy bộ lắng nghe và tay nắm để tránh nhân đôi.
- HTML vẫn là định dạng lưu của `noi_dung`; không đổi toàn bộ bài sang JSON, không cần bổ sung dữ liệu nội dung cũ. Kiểm tra các thuộc tính màu, căn lề, kích thước ảnh thực sự còn qua lọc và hiển thị; chỉ giữ thuộc tính an toàn, không tắt lọc HTML để giữ định dạng. Nếu cần điều chỉnh bộ lọc, đặt trong phần xử lý nội dung bài và giữ kiểm thử mã chèn độc.
- Kiểu dáng trang công khai và xem trước phải hiển thị màu, đánh dấu, căn lề, tiêu đề, danh sách và ảnh tương ứng với bộ soạn; ảnh có giới hạn chiều rộng. Phải có kiểm thử hồi quy phần mô tả sản phẩm vì dùng chung `KhungSoan`.
- Chứng minh bằng thao tác trình duyệt: tạo bài khoảng 2.000 từ cùng sáu ảnh, kéo ảnh/tiêu đề/đoạn/danh sách, bôi chọn nhiều định dạng, gõ tiếng Việt liên tục, dán văn bản mẫu từ Word/Google Docs, hoàn tác/làm lại, lưu rồi mở lại. Dùng dữ liệu thử được ghi rõ; không coi số từ/ảnh là kết quả đã đo. Kiểm tra bảng mạng không có yêu cầu trên mỗi phím và không có lỗi JavaScript; kiểm thử PHP không đủ chứng minh độ mượt.

### Nghiệp vụ và xuất bản

- `BaiVietForm` chỉ khai báo biểu mẫu, bố cục, gợi ý và gọi thao tác trang. `KhungSoan` và `SanPhamForm::chonAnh()` là các điểm tái dùng hiện có, tránh tạo bộ chọn ảnh thứ hai.
- Thêm `App\Actions\LuuBaiViet` dùng chung cho `CreateBaiViet` và `EditBaiViet` qua `handleRecordCreation()` / `handleRecordUpdate()`. Đầu vào gồm bài hiện có hoặc rỗng, dữ liệu đã kiểm tra và người thao tác. Lớp này kiểm quyền lại, kiểm dữ liệu ở máy chủ, mở giao dịch, khóa bài khi sửa, lưu bài, đồng bộ chuyên mục, SEO và đăng ký địa chỉ; trả `BaiViet` đã lưu. Không ghi quan hệ lần thứ hai từ thành phần biểu mẫu: dùng dữ liệu trạng thái thông thường cho chuyên mục và SEO khi đã giao trách nhiệm cho lớp này.
- Giữ `BaiViet::noiDungHien()`, `DangLenWeb` và các quy tắc ảnh ở mô hình. Khi lưu ảnh/chuyên mục phải kiểm tra bản ghi có thật; loại và trạng thái dùng danh sách cho phép. Thông báo lỗi nghiệp vụ ánh xạ về `data.<tên trường>` của Filament.
- `TinTuc` tiếp tục sở hữu điều kiện đọc công khai. Thêm cách tìm tin theo địa chỉ cũ qua bảng đăng ký, rồi áp lại cùng điều kiện đang hiện; trả bài hoặc không tìm thấy, không trả dữ liệu nháp cho bộ điều khiển công khai.
- Thêm quan hệ `BaiViet::seo()` như sản phẩm, không gắn `HasSEO` để tránh tạo bản ghi trống. `TheSeo` dựng `SEOData` và dữ liệu có cấu trúc, bộ điều khiển chỉ nạp dữ liệu và trả giao diện.
- Nơi gọi đã kiểm tra: tạo/sửa trong Filament; `TinTuc` phục vụ danh sách, chi tiết, trang chủ, chuyên mục, sơ đồ trang. Không có nơi tạo bài trong `app`, `database`, `routes` khác ngoài Filament tại thời điểm khảo sát. Kiểm thử hiện dùng tạo mô hình trực tiếp làm dữ liệu chuẩn bị; không coi dữ liệu kiểm thử là điểm vào ứng dụng. Việc nhập bài bổ sung sau này phải gọi chung nghiệp vụ lưu, không ghi trực tiếp bỏ qua đăng ký địa chỉ.

## Hợp đồng đường dẫn và quyền

| Điểm vào | Đầu vào, lớp kiểm tra yêu cầu | Thành công | Từ chối/lỗi |
| --- | --- | --- | --- |
| `/admin/bai-viet/create`, `/{record}/edit` | Filament và Livewire hiện có; `SetActiveOrgUnit` bền vững; dữ liệu biểu mẫu và `BaiVietPolicy` | Tạo chuyển sang trang sửa để xem trước; sửa giữ trang và thông báo | Chưa đăng nhập về trang đăng nhập; thiếu quyền `403`; lỗi nhập giữ dữ liệu, không ghi dở |
| `GET /admin/bai-viet/{baiViet}/xem-truoc`, tên `bai-viet.xem-truoc` | `auth`, `SetActiveOrgUnit`, mã số bài và quyền `update` của `BaiVietPolicy`; kiểm tra loại tin, không lấy thùng rác | `200`, giao diện bài với nhãn “Xem trước bản đã lưu”, `X-Robots-Tag: noindex`, `Cache-Control: private, no-store` | Chưa đăng nhập chuyển hướng tới đăng nhập; thiếu quyền `403`; không có, đã xóa hoặc trang tĩnh `404` |
| `GET /tin-tuc/{duongDan}` | Không đăng nhập; điều kiện đọc của `TinTuc` | Địa chỉ hiện hành `200`; địa chỉ cũ của tin đang hiện `301` thẳng tới hiện hành theo `APP_URL` | Mọi đích không công khai `404`, không gửi địa chỉ mới |
| `/sitemap.xml`, danh sách, chuyên mục, trang chủ | Giữ bộ truy vấn hiện có | Chỉ dùng địa chỉ hiện hành, không có xem trước hoặc địa chỉ cũ | Giữ hành vi hiện có |

Đặt đường dẫn xem trước có ràng buộc mã số và thứ tự không xung đột đường dẫn Filament. `ChanLapChiMuc` hiện chỉ cho phép tên đường dẫn công khai, nên xem trước mặc định bị chặn lập chỉ mục; vẫn đặt chỉ dẫn riêng trên phản hồi xem trước và kiểm thử để tránh phụ thuộc cấu hình ngoài. Nội dung xem trước luôn lọc như trang thật. Không đổi `active-unit.switch`, `SwitchActiveOrgUnitController`, khóa phiên hay cách Spatie tính quyền; kiểm thử chuyển đơn vị phải bao gồm yêu cầu Livewire và mở thẳng xem trước. Giữ cả cơ chế đặc quyền chủ đã tồn tại của dự án.

## SEO và dữ liệu có cấu trúc

- Nạp `seo`, `nguoiViet`, `anhDaiDien.media` cùng bài chi tiết; tránh truy vấn lặp theo chuyên mục hoặc theo số bài.
- Mỗi trường SEO trống tự lấy tương ứng từ `tieu_de` hoặc văn bản của `noiDungHien()`. Tên trang được nối một lần qua `TheSeo::trang()`. Ảnh chia sẻ lấy ảnh đại diện thật; không tạo ảnh mặc định không có trong dữ liệu.
- Bản minh họa dùng cùng cách chuẩn hóa văn bản và địa chỉ, mã hóa mọi dữ liệu trước khi in HTML. Chỉ gợi ý độ dài, không gọi đây là bản xem trước được Google bảo đảm.
- Dữ liệu `Article`: tiêu đề bài, địa chỉ hiện hành và `mainEntityOfPage`, người viết với tên tài khoản, `datePublished`, `dateModified`, ảnh thật khi có. Không thêm liên kết hồ sơ tác giả hoặc biểu trưng doanh nghiệp nếu chưa có dữ liệu. Trang hiển thị tên người viết và hai mốc ngày theo giờ Việt Nam, giá trị máy đọc có múi giờ.
- `BreadcrumbList` dùng đúng chuỗi đang nhìn thấy: Trang chủ → Tin tức → tên bài. Không chọn tùy tiện một chuyên mục làm chính khi một bài có nhiều chuyên mục.
- Dùng `spatie/schema-org` đã có để mã hóa an toàn chuỗi đóng thẻ `script`. Không làm xuất hiện hai lần cùng dữ liệu do thư viện SEO tự sinh; khi kiểm thử phải đọc đúng kiểu trong từng khối JSON-LD hoặc `@graph`.
- `TheSeo::sanPham()`, tiêu đề và địa chỉ chuẩn của danh sách có phân trang giữ hợp đồng hiện tại; chạy hồi quy SEO sản phẩm vì dùng chung `TheSeo`.

## Cấu trúc dữ liệu và giao dịch

Không thêm cột vào bài hoặc bảng `seo`. Dùng các cột `title`, `description` của bảng thư viện; để trống cả hai thì xóa quan hệ SEO riêng của bài. Xóa mềm giữ SEO. Giữ ánh xạ đa hình `model_type = bai_viet` đã cấu hình; không đổi tên cột thư viện.

Thêm một tệp thay đổi cơ sở dữ liệu mới, chạy sau các tệp đã có, tạo `duong_dan_bai_viet`:

| Cột/ràng buộc | Mục đích |
| --- | --- |
| `id` | Khóa chính |
| `bai_viet_id` | Khóa ngoại tới `bai_viet.id`, có chỉ mục; xóa hẳn bài ở tầng dữ liệu thì xóa theo |
| `duong_dan`, chuỗi 255, không trùng toàn bảng | Đăng ký cả địa chỉ hiện hành lẫn địa chỉ cũ; ngăn hai bài cùng giữ địa chỉ khi có ghi đồng thời |
| `created_at`, `updated_at` | Mốc lưu theo quy ước Laravel |

`bai_viet.duong_dan` tiếp tục là địa chỉ hiện hành và giữ ràng buộc không trùng đang có. Bảng mới là sổ địa chỉ: không lưu địa chỉ đích dạng chuỗi, chỉ liên kết mã bài nên A → B → C luôn tra thẳng mã bài và lấy C. Chính bài có thể lấy lại A; bài khác không được lấy A. Cả trang tĩnh và bài trong thùng rác cũng phải đăng ký địa chỉ để giữ quy tắc không trùng hiện tại.

Bổ sung địa chỉ hiện hành của tất cả bài cũ, gồm thùng rác, bằng truy vấn theo từng lô và giữ nguyên dữ liệu bài. Không thể phục dựng địa chỉ cũ đã bị thay trước khi có chức năng này; chỉ giữ lịch sử phát sinh sau nâng cấp.

Trong giao dịch lưu: kiểm tra địa chỉ ở cả `bai_viet` gồm thùng rác và bảng đăng ký, khóa bài khi sửa, đăng ký địa chỉ hiện hành trước thay đổi nếu chưa có, lưu bài và đăng ký địa chỉ mới, đồng bộ quan hệ và SEO. Chỉ tái sử dụng dòng đăng ký khi cùng mã bài. Ràng buộc không trùng trong bảng đăng ký quyết định cuối cùng khi hai yêu cầu cùng ghi; chuyển lỗi xung đột thành lỗi trường đường dẫn và quay lui cả giao dịch. Không dùng `insertOrIgnore` để che xung đột địa chỉ của bài khác.

Xóa mềm/khôi phục không thay sổ địa chỉ. Giao diện không cung cấp xóa hẳn. Chuyển loại thành trang tĩnh giữ sổ địa chỉ nhưng toàn bộ địa chỉ tin công khai trả `404`.

## Triển khai và phục hồi

1. Sau phê duyệt, bổ sung kiểm thử dữ liệu và thực hiện thay đổi trên kho mã đang có; đối chiếu lại các tệp bài viết/SEO đang sửa trước khi áp dụng.
2. Khi đưa lên máy chủ, tạm ngừng ghi bài trong lúc tạo bảng và bổ sung địa chỉ cũ để không bỏ sót bài phát sinh; chạy tệp thay đổi cơ sở dữ liệu rồi mới đưa mã mới phục vụ yêu cầu.
3. Kiểm tra số bài bằng số địa chỉ hiện hành được đăng ký, khóa ngoại và việc mở bài cũ; chạy thử đổi đường dẫn trên bản nháp và bài công khai được phép thử.
4. Nếu quay lui mã, giữ bảng đăng ký để bảo toàn lịch sử và dữ liệu SEO; mã cũ vẫn đọc bài và bỏ qua bảng mới, nhưng không còn chuyển hướng địa chỉ cũ. Tạm khóa đổi đường dẫn cho tới khi khôi phục mã mới. Trước khi áp dụng lại phải đối chiếu địa chỉ hiện hành và giải quyết xung đột nếu có.
5. Chỉ chạy phần quay lui xóa bảng khi đã sao lưu sổ địa chỉ và chấp nhận mất khả năng chuyển hướng. Không xóa bảng `seo` hoặc dữ liệu bài trong thao tác phục hồi.

## Rủi ro và kiểm chứng

- Bài/SEO và khung soạn đang có sửa đổi chưa lưu phiên bản: áp dụng nối tiếp trên trạng thái hiện hành, không khôi phục tệp cũ hoặc viết đè thay đổi sản phẩm.
- Địa chỉ ảnh chèn đang phụ thuộc tên miền như hồ sơ ND-01 đã ghi; đổi tên miền và sửa ảnh trong bài cũ chưa thuộc thay đổi này.
- Người viết được công khai tên tài khoản theo phương án này; không công khai email hoặc dữ liệu nhân viên khác.
- Chuyển hướng `301` có thể được bên ngoài lưu đệm: phản hồi chuyển hướng đặt `Cache-Control: no-store`, kiểm tra quyền xuất bản ở máy chủ mỗi lần; không kiểm soát được bản nội dung từng công khai đã được máy tìm kiếm lưu.
- Lưu đè khi hai người cùng sửa một bài vẫn theo hành vi hiện có: lần lưu sau cùng thắng; chức năng khóa phiên biên tập cần thiết kế riêng.
- Cần kiểm thử đồng thời trên MariaDB cho tranh chấp địa chỉ; SQLite không đủ chứng minh hành vi khóa. Kiểm thử đang có: `BaiVietTest`, `BaiVietManHinhTest`, `ChuyenMucTest`, `TinTucTest`, `TrangTinTucTest`, `TimKiemTest`, `OrgScopeTest`; thêm kiểm thử nghiệp vụ lưu và xem trước.
- Chưa chạy kiểm thử ứng dụng hoặc trình duyệt trong bước lập hồ sơ. Khi triển khai chạy các nhóm chịu tác động, `composer ci:check`, `npm run build` nếu đổi tài nguyên giao diện và nghiệm thu 375/1440 điểm ảnh với chủ, nhân viên được cấp quyền và người không có quyền.

## Phê duyệt thiết kế

| Mục | Nội dung |
| --- | --- |
| Người duyệt | Người yêu cầu/chủ doanh nghiệp |
| Nội dung trình duyệt | Toàn bộ phiên bản 2: bộ soạn kéo thả khối, định dạng chữ, ảnh đổi kích thước, hai cột, nút xuất bản, SEO, xem trước có quyền, tên tác giả công khai, dữ liệu có cấu trúc và sổ địa chỉ phục vụ chuyển hướng |
| Trạng thái | Đã duyệt phiên bản 2, ngày 24/12/2026 |
| Tham chiếu xác nhận | Người yêu cầu xác nhận trực tiếp trong cuộc trao đổi: “phê duyêjt thiết kế” |
| Phê duyệt trước đây | ND-01 chỉ duyệt màn hình cơ bản và thử ảnh; không dùng làm phê duyệt cho thay đổi SEO và dữ liệu hiện tại |
| Tiêu chí người yêu cầu bổ sung | “làm sao để chức năng bài viết có thể kéo thả và định dạng được chữ mượt mà như wordpress thì tính là đã xong task”; ghi nhận là điều kiện nghiệm thu bắt buộc, không phải bằng chứng đã chạy đạt |
