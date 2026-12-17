---
name: sachhay-refine
description: Thực hiện vòng tự nhận xét và sửa giao diện Sách Hay trên mã PHP, chấm lại bằng sachhay-scorecard sau mỗi lần thử. Dùng khi được yêu cầu triển khai cải tiến và kiểm chứng, nhất là banner, tủ sách hoặc mô hình.
---

# Tự kiểm tra và chỉnh lại

Đọc [bộ tiêu chí](../sachhay-scorecard/SKILL.md) đi cùng. Chốt trước phạm vi, yêu cầu bắt buộc, dữ liệu, khung hình, đường dẫn và điểm nền. Nếu chưa có yêu cầu khác, dùng mục tiêu 90/100, tối thiểu 3/5 từng mục, không P0, không thiếu phép thử hoặc tiêu chí giảm. Tổng điểm chỉ hỗ trợ quyết định, yêu cầu bắt buộc vẫn phải đạt.

- Lần theo luồng thật trong PageController, Catalog, Views và server/public. Dùng dữ liệu đang bán, đếm cả tập phù hợp bộ lọc, phân biệt hết hàng và đã ẩn. Giữ tham số khi thu hẹp kết quả, bỏ số trang cũ. Không tự cấp mã hàng, tồn, giá hay thời hạn khuyến mãi. Tách ảnh minh họa khỏi ảnh hàng giao. Khi tác phẩm có truyện nhưng không có tượng, chỉ dẫn tới truyện.
- Làm từng nhóm thay đổi liên quan trong mục tiêu. Với banner, xem cả tiêu đề, ảnh, đường dẫn, nút và phần lưới đầu tiên. Đối chiếu ở màn hình nhỏ trước khi thêm chiều cao. Với 3D, thử thao tác thay thế cho kéo, vuốt, giảm chuyển động, thoát bàn phím và trường hợp không tải tài nguyên. Nêu rõ phần dựng bằng hình học và phần ảnh tĩnh.
- Sau khi sửa, chạy php -l, node --check và kiểm thử liên quan. Tải lại trang, so ảnh cùng kích thước, mở thật các nút và liên kết, kiểm tra lại giỏ hàng trên phiên thử. Ghi phiếu sau và chạy so sánh với phiếu trước. Với danh mục mẫu, chạy `python -B -X utf8 .agents/skills/sachhay-scorecard/scripts/score.py sau.json --before truoc.json --port 8790` ở gốc dự án, thay tên phiếu và cổng cho phù hợp. Khi thiếu bằng chứng, thực hiện phép thử còn thiếu.
- Nếu yêu cầu chưa đạt, còn lỗi nghiêm trọng, điểm chưa đạt hoặc giảm, tự sửa nguyên nhân có tác động lớn nhất trong phạm vi được giao rồi kiểm tra lại, không đợi nhắc. Đặc biệt chú ý lỗi mới do lần sửa trước. Ghi từng vòng gồm lỗi, thay đổi, kết quả và tồn đọng. Không đổi thang điểm để qua kiểm tra.
- Dừng khi đạt mục tiêu và các yêu cầu bắt buộc, hoặc không thể tiến thêm trong phạm vi cho phép. Nếu hai lần liên tiếp không cải thiện, thay cách xử lý và đánh giá lại chỗ bị kẹt. Nêu rõ phần còn thiếu, giữ phương án tốt nhất đã kiểm chứng, không hoàn tác công việc của người dùng. Quyền thay đổi dữ liệu thật, phát hành và đẩy mã phụ thuộc yêu cầu trong phiên.
