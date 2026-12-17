# Nhật ký nâng cấp Sách Hay

## 18/12/2026 · Tủ sách, Manga và Mô hình

Thêm kệ sách 3D, hai nhóm tượng minh họa, bộ lọc giá riêng cho mô hình và hai skill đánh giá, tự sửa. [Báo cáo 20 tiêu chí](DANH_GIA_DANH_MUC.md) ghi điểm tự đánh giá từ 61 lên 93/100, cách chạy lại và các giới hạn.

## 17/12/2026 · Quản lý kho sản phẩm

Bản đối chiếu là `63a6b89`. Vào [Kho sản phẩm](http://127.0.0.1:8790/admin#books) bằng tài khoản quản trị.

### Đã làm

- Tách danh sách quản trị khỏi danh sách cửa hàng. Có thể xem sản phẩm đang bán, đã ẩn hoặc cả hai. Khôi phục giữ nguyên giá và số lượng. Thống kê bán hàng và cảnh báo kho chỉ tính sản phẩm đang bán.
- Chọn từng dòng hoặc cả trang để ẩn hay khôi phục. Hộp thoại nêu rõ những tựa sẽ bị ảnh hưởng. Nếu một mã sai hoặc trạng thái đã đổi, toàn bộ lượt cập nhật được hoàn tác.
- Chỉ cho xóa vĩnh viễn từng sản phẩm đã ẩn, có xác nhận tên và cảnh báo mất đánh giá, lượt yêu thích. Máy chủ chặn xóa khi còn đơn đang xử lý. Lịch sử đơn đã hoàn tất được giữ nguyên. API DELETE cũ vẫn chỉ ẩn.
- Tìm tức thì theo tên, tác giả, ISBN, nhà xuất bản, có hỗ trợ gõ không dấu. Lọc theo danh mục và mức tồn, sắp xếp theo tên, giá hoặc tồn kho. Mỗi trang hiển thị tối đa 20 sản phẩm. Điện thoại dùng thẻ sản phẩm.
- Đồng bộ cảnh báo cần nhập hàng với bộ lọc 0–10. Phân biệt kho trống, không có sản phẩm đang bán, chưa ẩn sản phẩm nào và không có kết quả tìm kiếm.

Phần xử lý ở `php-mvc/Models/Catalog.php` và `php-mvc/Controllers/PageController.php`. Giao diện ở `php-mvc/Views/admin.php`, `admin-books.php` và `server/public/admin{,-books}.js`, `admin.css`. Hai tệp `layout.php` và `sachhay.js` cập nhật liên kết vào kho sau khi đăng nhập.

### Kiểm tra và ưu tiên

| Mã | Nhóm | Vấn đề | Bằng chứng | Ưu tiên | Cách sửa | Công sức |
|---|---|---|---|---|---|---|
| A1 | Chức năng | Ẩn xong không thể khôi phục | Bản cũ gọi `Catalog::list(true)` với `active=1`. Ẩn Nhà Giả Kim trên dữ liệu mẫu khiến tựa sách biến mất khỏi cả kho và cửa hàng | P0 | Đã thêm danh sách cho quản trị và luồng khôi phục, xóa | M |
| A2 | Giao diện | Lặp nút thêm, không chọn theo nhóm, không phân trang | `Views/admin.php` cũ, mục `pane-books` dựng 412 dòng | P1 | Đã gộp nút thêm, phân trang và thêm chọn nhiều | M |
| A3 | Di động | Phải cuộn ngang mới đến cột thao tác | Ở 375 px, bảng cũ chỉ hiện tới một phần cột danh mục | P1 | Đã thay bằng thẻ, nút cao tối thiểu 44 px | M |
| A4 | Hiệu năng | HTML trang quản trị lớn | Cùng 412 sản phẩm mẫu, HTML chưa nén giảm từ 2.418.643 xuống 604.981 byte, xấp xỉ 75% | P1 | Đã bỏ HTML lặp, chỉ dựng dòng của trang hiện tại. Trình duyệt vẫn nhận dữ liệu toàn kho | M |
| A5 | Dữ liệu | Cảnh báo cộng hai nhóm nhưng liên kết mở một nhóm | Tồn 0 và 10 đều được đếm, bộ lọc cũ chỉ chọn `warn` nếu có hàng sắp hết | P1 | Đã đối chiếu bộ lọc gộp với từng nhóm, loại hàng đã ẩn | S |
| A6 | Chức năng | Lọc đơn chỉ áp dụng trên trang hiện tại | `Orders::adminOrders` lấy 21 dòng rồi cắt còn 20, `admin.js` lọc trong bảng | P1 | Còn lại. Tìm và lọc trước khi phân trang trên máy chủ | M |
| A7 | Báo cáo | Chưa có xuất CSV tồn kho | `admin.js` có `exportRevenueToCsv` cho doanh thu | P1 | Còn lại. Thêm báo cáo kho, đơn theo ngày và phiếu giao hàng | M |
| U1 | Giao diện | Số thông báo ban đầu cố định | `Views/layout.php` dòng 62 và 70 hiển thị 5 và 5 mới | P1 | Còn lại. Tính theo thông báo chưa đọc | M |

### Kiểm chứng

Đã chạy `php -l` cho sáu tệp PHP, `node --check` cho ba tệp JavaScript và `php tests/admin-inventory.php`. Bài kiểm thử trong kho mã dùng SQLite trong bộ nhớ. Không cần tài khoản thật.

- Đã chạy thử HTTP trên ứng dụng PHP riêng với cơ sở dữ liệu mẫu. Thử ẩn, chi tiết cửa hàng trả 404, khôi phục, chi tiết trở lại 200, kiểm tra thông báo và xóa sau khi hoàn tất đơn. Kiểm tra xóa kèm đánh giá và lượt yêu thích, bảo toàn nội dung đơn.
- Chưa đăng nhập hoặc thiếu CSRF bị từ chối với 403. Mã sai trả 404. Danh sách trùng, quá giới hạn, yêu cầu xóa hàng loạt hoặc thiếu xác nhận trả 400. Xóa khi đang bán hoặc còn đơn chưa xử lý xong trả 409.
- Kiểm tra giao diện kho bằng bản HTML mẫu ở 375 và 1280 px. Đã thử tìm không dấu, chọn nhóm hỗn hợp, phân trang, mở biểu mẫu sửa, tựa dài, kho trống và toàn bộ kho bị ẩn. Hộp thoại đặt focus vào Hủy và trả focus khi nhấn Esc. Không gửi thao tác xóa vào kho thật.

| Trang | Luồng đã mở trên localhost | Di động và máy tính | Ảnh thiếu alt | HTML chưa nén (byte) | Dữ liệu thử |
|---|---|---|---:|---:|---|
| `/` | Trang chủ | Vừa khung | 0 | 138.362 | Công khai |
| `/books` | Danh sách | Vừa khung | 0 | 149.797 | Công khai |
| `/books/book-02` | Nhà Giả Kim | Vừa khung | 0 | 76.779 | Công khai |
| `/cart` | Giỏ trống | Vừa khung | 0 | 41.835 | Khách |
| `/checkout` | Quay lại giỏ trống | Vừa khung | 0 | 41.835 | Không tạo đơn thật |
| `/account` | Đăng nhập | Vừa khung | 0 | 37.364 | Khách |
| `/wishlist` | Yêu thích | Vừa khung | 0 | 30.647 | Khách |
| `/about` | Giới thiệu | Vừa khung | 0 | 96.147 | Công khai |
| `/giang-sinh` | Giáng sinh | Vừa khung | 0 | 258.456 | Công khai |
| `/mo-hinh` | Mô hình | Vừa khung | 0 | 157.528 | Công khai |
| `/admin` | Đăng nhập quản trị | Vừa khung | 0 | 25.915 | Chưa đăng nhập |

Các trang trên trả về HTTP 200 sau chuyển hướng nếu có. Kích thước lấy từ yêu cầu mới không kèm phiên đăng nhập. Kiểm tra độ rộng so sánh chiều rộng nội dung với vùng hiển thị. Chưa đánh giá toàn bộ độ tương phản, thứ tự bàn phím, sao lưu và quy trình thanh toán thực tế.

### Còn lại

Ưu tiên lọc và tìm đơn trên toàn bộ dữ liệu, xuất báo cáo và thay số thông báo cố định. Các thao tác đổi danh mục và điều chỉnh tồn theo nhóm chưa triển khai. Có thể chuyển tìm kiếm và phân trang kho sang máy chủ khi dữ liệu lớn hơn.
