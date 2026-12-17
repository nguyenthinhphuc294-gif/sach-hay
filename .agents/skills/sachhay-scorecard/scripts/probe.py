"""Đọc trang local, kiểm tra hình và đối chiếu giá. Không đăng nhập, không gửi biểu mẫu."""
import argparse
import html
import http.client
import json
import re
import sys
from html.parser import HTMLParser
from urllib.parse import quote


class CatalogPage(HTMLParser):
    def __init__(self):
        super().__init__()
        self.headings = self.missing_alt = self.portraits = 0
        self.art = []
        self.cards = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'h1':
            self.headings += 1
        if tag == 'template' and 'data-character' in a:
            self.portraits += 1
        if tag == 'img':
            self.missing_alt += int('alt' not in a)
            src = a.get('src') or ''
            if src.startswith('/collections/'):
                self.art.append(a)
        if 'data-quick-view' in a:
            self.cards.append(json.loads(a['data-quick-view']))


def get(port, path):
    client = http.client.HTTPConnection('127.0.0.1', port, timeout=8)
    try:
        client.request('GET', path)
        res = client.getresponse()
        if res.status != 200:
            raise ValueError(f'{path} HTTP {res.status}')
        return res.read()
    finally:
        client.close()


def clean(text):
    return ' '.join(html.unescape(re.sub(r'<[^>]+>', ' ', text)).split())


def inspect(port):
    errors = []
    images = set()
    products = set()
    searches = []
    paths = ['/books', '/mo-hinh', '/danh-muc/manga-comic', '/books?sort=sale',
             '/books?q=' + quote('Nhà Giả Kim'), '/books?q=nha%20gia%20kim', '/books?q=emptyquery985397']
    for path in paths:
        body = get(port, path)
        doc = body.decode('utf-8')
        page = CatalogPage()
        page.feed(doc)
        print(f'{path} · {len(body)} B · {len(page.cards)} thẻ · {page.headings} H1 · {page.missing_alt} ảnh thiếu alt')
        if page.headings != 1 or page.missing_alt or 'Fatal error:' in doc:
            errors.append(path + ' · kiểm tra nội dung HTML')
        if path == paths[-1]:
            if page.cards or 'catalog-empty-state' not in doc or 'Xem tất cả' not in doc:
                errors.append(path + ' · thiếu đường quay lại khi rỗng')
        elif not page.cards:
            errors.append(path + ' · không thấy sản phẩm mẫu')
        if path in paths[4:6]:
            searches.append([card['id'] for card in page.cards])
        if path == paths[3] and any(c['discount'] <= 0 for c in page.cards):
            errors.append(path + ' · lọc sai ưu đãi')
        if len(page.art) != int(path in paths[:3]):
            errors.append(path + ' · số ảnh banner không đúng')
        if path in paths[1:3] and page.portraits != 6:
            errors.append(path + ' · thiếu nhân vật')
        for art in page.art:
            urls = re.findall(r'(/collections/[\w-]+\.webp) \d+w', art.get('srcset', ''))
            if len(urls) != 2 or not all(art.get(k) for k in ['alt', 'width', 'height', 'sizes']):
                errors.append(path + ' · thiếu thông tin ảnh')
            images.update(urls)
        picks = re.findall(
                r'<a class="viewer-pick" href="(/books/[\w-]+)">\s*<span><b>[^<]+</b>(.*?)</span>\s*<strong>(.*?) ›</strong>', doc, re.S)
        if len(picks) != doc.count('class="viewer-pick"') or (path in paths[1:3] and len(picks) < 6):
            errors.append(path + ' · kiểm tra liên kết truyện cùng bộ')
        for url, title, price in picks:
            products.add((url, clean(title), clean(price)))
        if page.cards:
            card = page.cards[0]
            products.add(('/books/' + quote(card['id'], safe=''), card['title'], clean(card['priceFormatted'])))
    if searches[0] != searches[1]:
        errors.append('Tìm kiếm có dấu và không dấu khác nhau')
    for url in sorted(images):
        data = get(port, url)
        print(url, len(data), 'B')
        if data[8:12] != b'WEBP' or len(data) > (130000 if '-720.' in url else 320000):
            errors.append(url + ' · kiểm tra WebP và dung lượng')
    for url, title, price in sorted(products):
        detail = get(port, url).decode('utf-8')
        heading = re.search(r'<h1\b[^>]*>(.*?)</h1>', detail, re.S)
        now = re.search(r'<span class="pdp-price-now">(.*?)</span>', detail, re.S)
        if not heading or clean(heading[1]) != title or not now or clean(now[1]) != price:
            errors.append(url + ' · tên hoặc giá khác trang chi tiết')
    print(f'{len(paths)} trang danh mục · {len(images)} ảnh · {len(products)} liên kết sản phẩm · {len(errors)} lỗi')
    for error in errors:
        print(error)
    return int(bool(errors))


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--port', type=int, default=8790)
    args = parser.parse_args()
    try:
        sys.exit(inspect(args.port))
    except (OSError, http.client.HTTPException, ValueError, KeyError, TypeError) as exc:
        parser.error(str(exc))
