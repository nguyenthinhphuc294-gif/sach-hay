# Đánh giá danh mục Sách Hay · 18/12/2026

**Tự đánh giá 61 → 93/100** cho hành trình mở danh mục, tìm, lọc, xem chi tiết và thêm giỏ trên dữ liệu mẫu. Mốc cũ là `2b9f580` trên nhánh `ui/storefront-mobile`. Mốc mới là phiên bản đi kèm báo cáo. Không suy rộng điểm này cho toàn bộ website, doanh thu hoặc thanh toán.

- [Tủ Sách Tuyển Chọn](http://127.0.0.1:8790/books) có bìa cứng mô phỏng bằng sáu mặt CSS, xoay bằng kéo hoặc thanh trượt. Mỗi lần mở lấy các đầu sách còn hàng ở trang đầu, lọc văn phòng phẩm và đồ chơi. Bìa bán thực tế nằm ở trang chi tiết.
- [Góc Mô Hình](http://127.0.0.1:8790/mo-hinh) và [Thế Giới Manga](http://127.0.0.1:8790/danh-muc/manga-comic) có hai nhóm ảnh minh họa tĩnh. Chọn thẳng vào tượng hoặc dùng **Xem cận cảnh** và **Đổi bộ tượng**. Các nút dẫn tới sản phẩm cùng bộ, có thể là nhân vật khác. Không tạo mã hàng cho tượng minh họa.
- Các banner là ảnh tạo riêng cho giao diện, gồm Hội An trên trang sách và hai bộ tượng, mỗi ảnh xuất WebP ở 720 và 1344 px. Tổng chi phí tải phụ thuộc màn hình và thao tác. Chưa đo tốc độ trên mạng di động.

## Cách chấm

[Phiếu trước](kiem-tra/danh-muc-truoc.json) và [phiếu sau](kiem-tra/danh-muc-sau.json) gồm 20 tiêu chí, mỗi tiêu chí tối đa 5. Người đánh giá hoặc Codex điền bằng chứng và nhận xét theo [thang điểm](../.agents/skills/sachhay-scorecard/SKILL.md). Chương trình tính tổng và kiểm tra điều kiện. Điểm thị giác là nhận xét có chủ đích, không phải số đo tự động của trình duyệt.

Đặt ngưỡng 90, từng mục ít nhất 3, đủ bằng chứng, không giảm điểm và không có P0. Khi thêm cổng local, lỗi kiểm tra trang cũng chặn kết quả đạt. Kiểm tra tám phiếu sai cho thấy P0, mục chưa kiểm chứng, tụt điểm và mục dưới 3 trả mã 1. Thiếu bằng chứng, điểm quá 5, khác phạm vi và thiếu mã tiêu chí trả mã 2.

| Tiêu chí | Trước | Sau | Bằng chứng và giới hạn ở bản mới |
|---|---:|---:|---|
| V1 · Nhận diện danh mục | 3 | 5 | Ba tên riêng, ba bảng màu và ảnh theo mục. Khi lọc Dragon Ball, tiêu đề đổi sang tên bộ. |
| V2 · Ảnh và bố cục | 1 | 4 | Phố cổ Hội An và hai bộ tượng có ảnh cho hai cỡ màn hình. Sáu chân dung giữ được khuôn mặt và bệ. Mép ảnh Conan cần làm mờ do dùng chung khung. |
| V3 · Phân cấp và chữ | 3 | 5 | Đọc rõ dấu trên “Tủ Sách Tuyển Chọn”, “Thế Giới Manga”, “Góc Mô Hình”. Chữ tách khỏi ảnh. Manga hiển thị 68 và mức giảm tối đa 24%. |
| V4 · Tương tác khám phá | 0 | 5 | Thử chọn trực tiếp, đổi bộ và quay vòng sáu tượng. Kệ có 15 sách còn hàng trong trang 16 sản phẩm, xoay được tới 180° bằng End. |
| F1 · Tìm kiếm | 5 | 5 | Kiểm lại hai truy vấn trên dữ liệu mẫu và local, cùng một thẻ book-02. |
| F2 · Bộ lọc và phân trang | 3 | 5 | 24, 10, 16 mô hình ở ba khoảng mới. Hai trang 12 món giữ discount, in_stock, sort, per_page, max_price qua lần tải lại, không trùng mã. |
| F3 · Đi đúng bộ truyện | 2 | 4 | Chọn Goku mở đúng bốn tập. Conan có cả truyện và mô hình. Gundam sang /mo-hinh. Nhận diện bộ qua tiêu đề có thể sót tên viết khác. |
| F4 · Giá và giỏ hàng | 5 | 5 | Lặp lại cùng phép thử, đúng số lượng và tổng. Đối chiếu 12 liên kết mẫu và trưng bày với tên, giá trên trang chi tiết. |
| D1 · Số lượng và tồn | 2 | 5 | So từng trang với tổng truy vấn, kể cả hàng bị ẩn, hết, thiếu metadata và kho trống. Lọc giảm giá còn 321 và 30 món tương ứng. |
| D2 · Ưu đãi và giao hàng | 2 | 5 | Bỏ đồng hồ tại danh mục. Mức giảm tính từ giá gốc, kiểm tra độc lập các mức và đếm theo tập. Mốc 250.000 ₫ khớp giỏ hàng. |
| D3 · Minh họa và hàng thật | 5 | 5 | Có ghi ảnh minh họa và bìa mô phỏng. Goku và Luffy chỉ gợi ý truyện. Ẩn hoặc đặt tồn về 0 làm mất liên kết hàng tương ứng. |
| D4 · Kết quả rỗng | 4 | 5 | Từ khóa không khớp trả về 0 thẻ trên hai mục, có nút về đúng khu vực. Không tải kệ 3D. Gợi ý chỉ lấy hàng còn và cùng khu vực. |
| M1 · Màn hình hẹp | 3 | 5 | 320 px có vùng nội dung 305 px và 375 px có 360 px sau thanh cuộn. Trang không tràn. Điều hướng Manga vừa một dòng sau sửa. |
| M2 · Máy tính, máy tính bảng | 3 | 4 | Ở 1280 px thẻ sách bắt đầu khoảng y=661. Manga ở 768 px bắt đầu y=718. Còn cần cuộn để đọc giá trong lưới. |
| M3 · Vùng chạm | 3 | 4 | Nút banner và điều hướng phòng xem từ 44 px trên điện thoại. Bộ lọc nhanh cuộn ngang, cần vuốt để thấy các lựa chọn cuối. |
| M4 · Bàn phím | 3 | 5 | Tab tới thanh xoay, mũi tên từ 29° về 28°, End đến 180°. Esc ở phòng tượng trả focus về nút Luffy. Có nút đóng riêng. |
| Q1 · Ngữ nghĩa và nhãn | 4 | 4 | Bảy trang đều có một H1, không thiếu thuộc tính alt. Thanh xoay, chế độ xem và từng tượng có tên. Chưa thử đọc bằng trình đọc màn hình. |
| Q2 · Chuyển động và dự phòng | 3 | 4 | Không tự xoay hay tự đổi ảnh. Kiểm tra mã thấy thuộc tính hidden, liên kết noscript và biểu mẫu HTML. Chưa thử trình duyệt tắt JS. |
| Q3 · Tải và kích thước | 4 | 4 | HTML cùng phép thử 152.849, 162.088, 165.558 byte. WebP nhỏ 63.904–109.760 byte, lớn nhất 294.938 byte. Chưa đo tốc độ mạng di động. |
| Q4 · Kiểm tra lặp lại | 3 | 5 | Kiểm tra PHP, Node, SQLite, HTTP local, giỏ tách biệt và thử trực tiếp bốn kích thước. Không gặp lỗi mới trong phạm vi đã thử. |

## Những gì đã sửa sau khi xem lại

1. **Nội dung** · Banner ưu đãi lặp trên các danh mục, chưa thể khám phá theo nhân vật. Tách ba cảnh, thêm đường vào Manga và liên kết truyện cùng bộ. Thu gọn khi lọc, tìm, không có kết quả hoặc sang trang tiếp.
2. **Thị giác và thao tác** · Ở 375 px, các nút chế độ xem xuống dòng. Trang Manga lặp số 68. Bìa gốc có cả nền bàn khi áp vào khối sách. Dùng nút có nhãn, số ưu đãi theo kho, bìa mô phỏng riêng. Kiểm tra lại ở 320, 375, 768, 1280 px. Rút gọn đường dẫn trên màn hình 320 px để thẻ đầu của Manga bắt đầu ở y=806 thay vì y=858.
3. **Dữ liệu** · Gundam dẫn tới mục sách đã loại đồ chơi. Mô hình gợi ý sách dưới 50.000 ₫ mặc dù kho mẫu có giá từ 239.000 ₫. Sửa đường dẫn, thay bộ lọc và thử kết hợp Conan dưới 500.000 ₫. Mục Mô hình chỉ gợi ý thêm bộ nhân vật có mô hình còn hàng.

## Kiểm tra lại

Chạy từ thư mục gốc với PHP có SQLite, mbstring, Python 3 và Node. Trên Windows có thể thay `php` bằng `.\.php-runtime\php.exe`. Cần máy chủ local dùng kho mẫu cho bước cuối.

```sh
php tests/catalog-showcase.php
php tests/admin-inventory.php
node --check server/public/catalog-showcase.js
python -B -X utf8 .agents/skills/sachhay-scorecard/scripts/score.py docs/kiem-tra/danh-muc-sau.json --before docs/kiem-tra/danh-muc-truoc.json --port 8790
```

Cả hai bài thử PHP dùng SQLite trong bộ nhớ. Phép thử HTTP bổ sung chạy hai bản trên máy chủ tạm với tệp SQLite mẫu, phiên và cookie riêng, không đặt đơn. Bảy đường dẫn, sáu WebP và 12 liên kết tên/giá qua kiểm tra local. Cần xem trực tiếp màn hình mỗi lần sửa. [Quy trình tự sửa](../.agents/skills/sachhay-refine/SKILL.md) chạy khi được gọi trong phiên làm việc.

## Việc đáng làm tiếp

| Ưu tiên | Vị trí và tác động | Cách làm và xác nhận |
|---|---|---|
| P1 · M | Liên kết bộ truyện dựa vào chữ trong tiêu đề. Đổi cách viết có thể bỏ sót hàng. | Thêm trường mã bộ và tên khác trong quản lý kho. Thử cùng sản phẩm viết tên tiếng Việt và tiếng Anh, kiểm tra hàng ẩn. |
| P2 · M | Ở 375 px, các lựa chọn cuối của hàng chủ đề phải vuốt mới thấy. | Thử nút mở toàn bộ chủ đề, so số thao tác tìm bộ cuối với hiện tại và kiểm tra focus. |
| P2 · L | Hai bộ ảnh chưa cung cấp góc nhìn sau lưng tượng hoặc hình dáng chính xác của hàng giao. | Khi có dữ liệu sản phẩm, ưu tiên bộ ảnh nhiều góc hoặc tệp 3D do cửa hàng cung cấp khớp từng mã. Kiểm tra đúng mẫu, dung lượng, ảnh dự phòng và thiết bị thật. |

Chưa kiểm tra thiết bị vật lý, trình đọc màn hình, mua hàng thật hoặc môi trường công khai.
