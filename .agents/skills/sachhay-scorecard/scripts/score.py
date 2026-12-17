"""Tổng hợp phiếu đánh giá có bằng chứng. Chỉ dùng thư viện chuẩn."""
import argparse
import json
import sys
from pathlib import Path

TESTS = {
    "V1": "Tiêu đề và thông điệp phân biệt từng danh mục",
    "V2": "Hình ảnh có chủ đích, rõ chi tiết, không che chữ",
    "V3": "Phân cấp thị giác, tương phản và dấu tiếng Việt",
    "V4": "Điểm nhấn hỗ trợ một hành động khám phá có ích",
    "F1": "Tìm theo tên có dấu và không dấu, kết quả đúng",
    "F2": "Lọc và sắp xếp kết hợp, bảo toàn URL khi chuyển trang",
    "F3": "Lối khám phá mới dẫn đúng sản phẩm hoặc bộ sưu tập",
    "F4": "Chi tiết, giá, thêm giỏ và số lượng khớp nhau",
    "D1": "Đếm đúng theo phạm vi, trạng thái và tồn kho",
    "D2": "Giá ưu đãi, vận chuyển và thời hạn có căn cứ",
    "D3": "Phân biệt minh họa và sản phẩm, không bán nhầm hàng",
    "D4": "Trạng thái rỗng và đường trở về có ích",
    "M1": "320–375 px không tràn, nội dung quan trọng không bị cắt",
    "M2": "Bố cục máy tính, máy tính bảng và khả năng thấy sản phẩm",
    "M3": "Vùng chạm chính tối thiểu 44 px, không cần rê chuột",
    "M4": "Điều hướng bàn phím, focus, đóng và trả focus",
    "Q1": "Tiêu đề ngữ nghĩa, nhãn điều khiển, văn bản thay thế",
    "Q2": "Giới hạn chuyển động và đường dùng khi thiếu JavaScript",
    "Q3": "Kích thước phản hồi, ảnh theo màn hình, ổn định bố cục",
    "Q4": "Kiểm thử lặp lại, không lỗi mới trên luồng liên quan",
}


def read(path):
    data = json.loads(Path(path).read_text(encoding="utf-8-sig"))
    if not isinstance(data, dict) or not isinstance(data.get("scope"), str) or not data["scope"].strip():
        raise ValueError("Thiếu phạm vi")
    if not isinstance(data.get("critical"), list) or any(not isinstance(i, str) or not i.strip() for i in data["critical"]):
        raise ValueError("critical phải là danh sách các lỗi P0")
    rows = data.get("rows")
    if not isinstance(rows, dict) or rows.keys() != TESTS.keys():
        raise ValueError("Cần đúng 20 tiêu chí của mẫu")
    for key, row in rows.items():
        if not isinstance(row, list) or len(row) != 2:
            raise ValueError(key)
        value, note = row
        if value is not None and (type(value) is not int or not 0 <= value <= 5):
            raise ValueError(f"{key} cần số nguyên từ 0 đến 5 hoặc null")
        if not isinstance(note, str) or not note.strip() or note == TESTS[key]:
            raise ValueError(f"{key} thiếu bằng chứng hoặc lý do chưa kiểm chứng")
    return data


def main():
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("file", nargs="?")
    ap.add_argument("--template", action="store_true")
    ap.add_argument("--before")
    ap.add_argument("--port", type=int, help="Kiểm tra thêm danh mục mẫu trên 127.0.0.1 ở cổng này")
    args = ap.parse_args()
    if args.template:
        print(json.dumps({"scope": "", "critical": [], "rows": {k: [None, v] for k, v in TESTS.items()}},
                         ensure_ascii=False, indent=2))
        return 0
    if not args.file:
        ap.error("Cần đường dẫn phiếu")
    try:
        data = read(args.file)
        prior = read(args.before) if args.before else None
        if prior and prior["scope"] != data["scope"]:
            raise ValueError("Phạm vi trước và sau không giống nhau")
    except (OSError, ValueError) as exc:
        ap.error(str(exc))

    issues = list(data["critical"])
    if args.port is not None:
        from probe import inspect
        import http.client
        if not 1 <= args.port <= 65535:
            ap.error("Cổng không hợp lệ")
        try:
            if inspect(args.port):
                issues.append("Phép thử danh mục chưa đạt")
        except (OSError, http.client.HTTPException, ValueError, KeyError, TypeError) as exc:
            issues.append("Chưa kiểm tra được danh mục · " + str(exc))
    total = checked = 0
    print(data["scope"])
    for key, description in TESTS.items():
        value, note = data["rows"][key]
        old = prior["rows"][key][0] if prior else None
        if prior and old is None:
            issues.append(key + " thiếu điểm nền để so sánh")
        if value is None:
            issues.append(key + " chưa kiểm tra")
        else:
            total += value
            checked += 1
            if value < 3:
                issues.append(key + " dưới 3")
            if old is not None and old > value:
                issues.append(key + " giảm")
        show = "?" if value is None else str(value)
        change = f"{old} → " if old is not None else ""
        print(f"{key} {change}{show}/5 · {description} — {note}")
    print(f"{total}/{checked * 5} điểm đã kiểm chứng · {checked}/20 mục")
    if total < 90 and checked == 20:
        issues.append("Tổng dưới 90")
    print("Cần xử lý · " + ", ".join(issues) if issues else "Đạt ngưỡng điểm. Đối chiếu yêu cầu bắt buộc.")
    return int(bool(issues))


if __name__ == "__main__":
    sys.exit(main())
