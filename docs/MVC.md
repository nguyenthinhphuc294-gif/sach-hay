# Kiến trúc Sách Hay

Ứng dụng tổ chức theo MVC với hai luồng phản hồi HTML và JSON. Cách tách lớp thể hiện rõ nhất khi duyệt danh mục.

~~~mermaid
flowchart LR
    A[Trình duyệt] --> B[php-mvc/index.php]
    B --> C[PageController]
    B --> D[StoreController]
    C --> E[CatalogPage]
    E --> F[Catalog]
    F --> G[(SQLite qua Database)]
    G --> F
    F --> E
    E --> H[books.php và layout.php]
    H --> A
    D --> I[Models]
    I --> D
    D -->|JSON| A
~~~

## Theo dấu một lượt tìm sách

1. Khách mở `/books?q=doremon`. [Điểm vào](../php-mvc/index.php#L188-L191) chuyển yêu cầu trang cho [PageController](../php-mvc/Controllers/PageController.php).
2. [CatalogPage](../php-mvc/Controllers/Pages/CatalogPage.php#L80-L100) chuyển từ khóa, danh mục, cách sắp xếp và số trang cho Model. Nếu cần, controller thử tìm lại bằng từ khóa gợi ý.
3. [Catalog::browse](../php-mvc/Models/Catalog.php#L220) xử lý truy vấn danh mục. [Database](../php-mvc/Models/Database.php) quản lý kết nối và khởi tạo SQLite theo [lược đồ](../php-mvc/schema.sql).
4. [Controller gọi renderView](../php-mvc/Controllers/Pages/CatalogPage.php#L118). [books.php](../php-mvc/Views/books.php) hiển thị kết quả trong [khung trang](../php-mvc/Views/layout.php). CSS, JavaScript và ảnh phục vụ trình duyệt nằm trong [server/public](../server/public).

## Mức độ tách lớp

| Vị trí | Hiện trạng | Hướng cải thiện |
| --- | --- | --- |
| [AccountPage](../php-mvc/Controllers/Pages/AccountPage.php#L41) | Controller truy vấn trực tiếp voucher. | Đưa truy vấn vào Model để dùng lại ở trang thanh toán. |
| [AdminPage](../php-mvc/Controllers/Pages/AdminPage.php#L37) | Controller đọc bảng đơn để chọn chế độ demo. | Đưa phép kiểm tra tồn tại đơn vào lớp quản lý đơn hàng. |
| [basket.php](../php-mvc/Views/basket.php#L2-L23) | View tính tạm tính cho các món được chọn. | Truyền kết quả tính sẵn cho View để giảm nguy cơ lệch với báo giá. |

Khi trình bày luồng đặt hàng, có thể mở [Orders](../php-mvc/Models/Orders.php) và [bài kiểm thử checkout](../tests/checkout-flow.php) để giải thích báo giá, đặt đơn, tra cứu và hoàn kho. Kiểm thử VietQR trong dự án không chứng minh ngân hàng đã ghi có giao dịch thực.

## Kiểm chứng

Chạy `php tests/run-all.php` từ thư mục gốc. [Bài kiểm tra tòa nhà](../tests/building.php) xác minh 5 tầng có điểm tương tác và giỏ cũ chứa món café bị từ chối với HTTP 410. Dữ liệu menu cũ vẫn được giữ để kiểm tra tương thích.
