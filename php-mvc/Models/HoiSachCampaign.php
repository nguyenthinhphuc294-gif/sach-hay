<?php
declare(strict_types=1);

/**
 * Dữ liệu chiến dịch Hội Sách Online & Lễ Hội Giáng Sinh chuẩn phong cách Fahasa
 * (/hoi-sach-online?fhs_campaign=homepageicon) — 0 truy vấn SQL ở View.
 */
final class HoiSachCampaign
{
    /**
     * @return array<string, mixed>
     */
    public static function build(Catalog $catalog, Database $db): array
    {
        $now = time();

        // 1. Bộ voucher cho Vòng Quay May Mắn & Trạm Buffet Coupon
        $wheelCodes = ['SACH100K', 'FREESHIP0D', 'GIAM30', 'SACH50K', 'SINHNHAT20', 'SACHHAY20K', 'FREESHIPXTRA', 'BANMOI10'];
        $voucherRows = $db->run(
            "SELECT code, kind, value, minimum, cap, valid_until
             FROM vouchers
             WHERE active = 1 AND valid_until > ?
             ORDER BY CASE WHEN kind = 'fixed' THEN value WHEN kind = 'percentage' THEN value * 3000 ELSE value * 2 END DESC
             LIMIT 20",
            [$now]
        )->fetchAll();

        $byCode = [];
        foreach ($voucherRows as $vr) {
            $byCode[(string) $vr['code']] = $vr;
        }
        // Đảm bảo lấy đủ 8 mã Vòng Quay nếu nằm ngoài top 20
        $missingWheel = array_values(array_diff($wheelCodes, array_keys($byCode)));
        if ($missingWheel !== []) {
            $ph = implode(',', array_fill(0, count($missingWheel), '?'));
            $extraWheel = $db->run(
                "SELECT code, kind, value, minimum, cap, valid_until FROM vouchers WHERE active = 1 AND code IN ($ph)",
                $missingWheel
            )->fetchAll();
            foreach ($extraWheel as $ew) {
                $byCode[(string) $ew['code']] = $ew;
            }
        }

        $wheelVouchers = [];
        foreach ($wheelCodes as $wc) {
            if (isset($byCode[$wc])) {
                $wheelVouchers[] = $byCode[$wc];
            }
        }

        $buffetCodes = ['SACH100K', 'GIAM30', 'SACH50K', 'FREESHIP0D', 'SINHNHAT20', 'SACHHAY20K'];
        $buffetCoupons = [];
        foreach ($buffetCodes as $bc) {
            if (isset($byCode[$bc])) {
                $buffetCoupons[] = $byCode[$bc];
            }
        }

        // 2. Bộ 14 sản phẩm trang trí & sách Giáng Sinh chính hãng thật cho module Fahasa "Không gian trang trí Giáng Sinh"
        $noelDecorItems = $db->run(
            "SELECT id, title, price, stock, sold_count, cover_path, catalog, created_at
             FROM books
             WHERE active = 1 AND id LIKE 'noel-%'
             ORDER BY id ASC LIMIT 14"
        )->fetchAll();

        // 3. Sách Flash Sale chia làm 4 khung giờ vàng chuẩn Fahasa (20 tựa sách giảm sâu thật)
        $allSaleBooks = $catalog->browse('', '', 'sale', 1, [
            'excludeCategory' => Catalog::TOY_CATEGORY,
            'perPage' => 24,
        ], false)['books'];
        $cleanSale = array_values(array_filter($allSaleBooks, static fn(array $b): bool => !str_starts_with((string) $b['id'], 'noel-')));

        $flashSlots = [
            [
                'key' => 'slot-09',
                'time' => '09:00',
                'status' => '🔥 Đang diễn ra',
                'active' => true,
                'books' => array_slice($cleanSale, 0, 5),
            ],
            [
                'key' => 'slot-12',
                'time' => '12:00',
                'status' => '⚡ Khung giờ trưa',
                'active' => false,
                'books' => array_slice($cleanSale, 5, 5),
            ],
            [
                'key' => 'slot-15',
                'time' => '15:00',
                'status' => '🎯 Deal chiều bùng nổ',
                'active' => false,
                'books' => array_slice($cleanSale, 10, 5),
            ],
            [
                'key' => 'slot-20',
                'time' => '20:00',
                'status' => '🎄 Đêm hội Noel',
                'active' => false,
                'books' => array_slice($cleanSale, 15, 5),
            ],
        ];

        // 4. Gian hàng Đồng Giá & Sách Hot Dưới 50.000 ₫ + Top Bestseller Hội Sách
        $under50kBooks = $catalog->browse('', '', 'popular', 1, [
            'excludeCategory' => Catalog::TOY_CATEGORY,
            'maxPrice' => 50000,
            'inStock' => true,
            'perPage' => 12,
        ], false)['books'];
        $under50kBooks = array_slice($under50kBooks, 0, 10);

        $topFestivalBooks = $catalog->browse('', '', 'popular', 1, [
            'excludeCategory' => Catalog::TOY_CATEGORY,
            'perPage' => 12,
        ], false)['books'];
        $topFestivalBooks = array_slice(array_values(array_filter($topFestivalBooks, static fn(array $b): bool => !str_starts_with((string) $b['id'], 'noel-'))), 0, 10);

        $allIds = [];
        foreach ([$noelDecorItems, $cleanSale, $under50kBooks, $topFestivalBooks] as $bucket) {
            foreach ($bucket as $it) {
                if (!empty($it['id'])) {
                    $allIds[] = (string) $it['id'];
                }
            }
        }
        $ratingMap = $catalog->ratingMap(array_values(array_unique($allIds)));

        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $saleWindow = new DateTimeImmutable('tomorrow', $tz);

        return [
            'wheelVouchers' => $wheelVouchers,
            'buffetCoupons' => $buffetCoupons,
            'noelDecorItems' => $noelDecorItems,
            'flashSlots' => $flashSlots,
            'under50kBooks' => $under50kBooks,
            'topFestivalBooks' => $topFestivalBooks,
            'ratingMap' => $ratingMap,
            'saleWindowTs' => $saleWindow->getTimestamp(),
        ];
    }
}
