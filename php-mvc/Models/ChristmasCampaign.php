<?php

final class ChristmasCampaign
{
    public static function build(Catalog $catalog, Database $db): array
    {
        $now = time();

        $voucherPriority = "'GIAM30','GIAM20','FREESHIPVIP','SACHHAY20K','THIEUNHI15K','VANHOC15K','FREESHIP'";
        $vouchers = $db->run(
            "SELECT code, kind, value, minimum, cap, valid_until
             FROM vouchers
             WHERE active = 1 AND valid_until > ?
             ORDER BY CASE code
                 WHEN 'GIAM30' THEN 1
                 WHEN 'GIAM20' THEN 2
                 WHEN 'FREESHIPVIP' THEN 3
                 WHEN 'SACHHAY20K' THEN 4
                 WHEN 'THIEUNHI15K' THEN 5
                 WHEN 'VANHOC15K' THEN 6
                 WHEN 'FREESHIP' THEN 7
                 ELSE 20 END,
                 CASE WHEN kind = 'percentage' THEN 1 WHEN kind = 'fixed' THEN 2 ELSE 3 END,
                 value DESC
             LIMIT 6",
            [$now]
        )->fetchAll();

        $saleBooks = array_slice(
            $catalog->browse('', '', 'sale', 1, ['excludeCategory' => Catalog::TOY_CATEGORY, 'perPage' => 12])['books'],
            0,
            10
        );
        $bestsellerBooks = array_slice(
            $catalog->browse('', '', 'popular', 1, ['excludeCategory' => Catalog::TOY_CATEGORY, 'perPage' => 12])['books'],
            0,
            10
        );

        // Nhóm Mô Hình - Đồ Chơi: ưu tiên JAKI-LK005 Đồng hồ Giáng sinh lên đầu
        $xmasClock = $catalog->book('book-394');
        $toyAll = $catalog->browse('', Catalog::TOY_CATEGORY, 'popular', 1, ['perPage' => 24])['books'];
        $toyPool = [];
        if ($xmasClock && (int) ($xmasClock['active'] ?? 1) === 1) {
            $toyPool[$xmasClock['id']] = $xmasClock;
        }
        foreach ($toyAll as $item) {
            $toyPool[$item['id']] = $item;
        }
        $toyBuild = [];
        $toyDecor = [];
        foreach ($toyPool as $item) {
            $title = (string) ($item['title'] ?? '');
            if ($item['id'] === 'book-394' || preg_match('/(lắp ráp|jaki|keeppley|feimibox|gundam|brick)/iu', $title)) {
                $toyBuild[] = $item;
            } else {
                $toyDecor[] = $item;
            }
        }
        if (count($toyBuild) < 5) {
            foreach ($toyDecor as $item) {
                if (count($toyBuild) >= 8) {
                    break;
                }
                $toyBuild[] = $item;
            }
        }
        if (count($toyDecor) < 5) {
            foreach ($toyPool as $item) {
                $exists = false;
                foreach ($toyDecor as $d) {
                    if ($d['id'] === $item['id']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $toyDecor[] = $item;
                }
                if (count($toyDecor) >= 10) {
                    break;
                }
            }
        }
        $toyBuild = array_slice($toyBuild, 0, 10);
        $toyDecor = array_slice($toyDecor, 0, 10);

        // Nhóm Văn Phòng Phẩm & Dụng Cụ Gói Quà
        $stnAll = $catalog->browse('', 'Văn Phòng Phẩm', 'popular', 1, ['perPage' => 24])['books'];
        $stnNotes = [];
        $stnTools = [];
        foreach ($stnAll as $item) {
            $title = (string) ($item['title'] ?? '');
            if (preg_match('/(kéo|băng keo|note|kẹp|máy tính|bìa|gôm|tẩy)/iu', $title)) {
                $stnTools[] = $item;
            } else {
                $stnNotes[] = $item;
            }
        }
        if (count($stnTools) < 5) {
            foreach ($stnAll as $item) {
                $exists = false;
                foreach ($stnTools as $t) {
                    if ($t['id'] === $item['id']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $stnTools[] = $item;
                }
                if (count($stnTools) >= 8) {
                    break;
                }
            }
        }
        $stnNotes = array_slice($stnNotes, 0, 10);
        $stnTools = array_slice($stnTools, 0, 10);

        // Nhóm Sách Chủ Đề & Tri Thức
        $childBooks = array_slice($catalog->browse('', 'Sách Thiếu Nhi', 'popular', 1, ['perPage' => 12])['books'], 0, 10);
        $foreignBooks = array_slice($catalog->browse('', 'Sách Ngoại Văn', 'popular', 1, ['perPage' => 12])['books'], 0, 10);
        $litBooks = array_slice($catalog->browse('', 'Văn Học', 'popular', 1, ['perPage' => 12])['books'], 0, 10);
        $skillBooks = array_slice($catalog->browse('', 'Tâm Lý - Kỹ Năng', 'popular', 1, ['perPage' => 12])['books'], 0, 10);
        $mangaBooks = array_slice($catalog->browse('', 'Manga - Comic', 'popular', 1, ['perPage' => 12])['books'], 0, 10);

        // Lưới "Gợi ý cho bạn" 10 sản phẩm phối hợp đa dạng (sách hay + mô hình + VPP)
        $suggestedMix = [];
        $seenSug = [];
        foreach ([$bestsellerBooks, $toyBuild, $litBooks, $stnNotes, $childBooks] as $bucket) {
            foreach (array_slice($bucket, 0, 3) as $cand) {
                $cid = (string) ($cand['id'] ?? '');
                if ($cid !== '' && !isset($seenSug[$cid])) {
                    $seenSug[$cid] = true;
                    $suggestedMix[] = $cand;
                    if (count($suggestedMix) >= 10) {
                        break 2;
                    }
                }
            }
        }

        // Bento featured products (4 real highlight IDs from DB)
        $bentoPrimary = $xmasClock ?: ($toyBuild[0] ?? $saleBooks[0] ?? null);
        $bentoBooks = array_slice($saleBooks, 0, 2);

        $allLists = [
            $saleBooks,
            $bestsellerBooks,
            $toyBuild,
            $toyDecor,
            $stnNotes,
            $stnTools,
            $childBooks,
            $foreignBooks,
            $litBooks,
            $skillBooks,
            $mangaBooks,
            $suggestedMix,
        ];

        $allIds = [];
        $maxDiscount = 0;
        foreach ($allLists as $list) {
            foreach ($list as $item) {
                if (!empty($item['id'])) {
                    $allIds[] = (string) $item['id'];
                }
                $det = Catalog::details($item);
                $orig = (int) ($det['originalPrice'] ?? 0);
                $price = (int) ($item['price'] ?? 0);
                if ($orig > $price && $orig > 0) {
                    $pct = (int) round((($orig - $price) / $orig) * 100);
                    if ($pct > $maxDiscount) {
                        $maxDiscount = $pct;
                    }
                }
            }
        }
        $ratingMap = $catalog->ratingMap(array_values(array_unique($allIds)));

        $saleTz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $saleWindow = new DateTimeImmutable('tomorrow', $saleTz);
        $year = (int) (new DateTimeImmutable('now', $saleTz))->format('Y');
        $xmasTarget = new DateTimeImmutable($year . '-12-25 23:59:59', $saleTz);
        if ($xmasTarget->getTimestamp() <= $now) {
            $xmasTarget = new DateTimeImmutable(($year + 1) . '-12-25 23:59:59', $saleTz);
        }

        $noelDecorItems = $db->run(
            "SELECT id, title, price, stock, sold_count, cover_path, catalog, created_at
             FROM books
             WHERE active = 1 AND id LIKE 'noel-%'
             ORDER BY id ASC LIMIT 14"
        )->fetchAll();

        $realNoelDecorOnly = [];
        $realNoelBooksOnly = [];
        foreach ($noelDecorItems as $ndi) {
            $ndDet = Catalog::details($ndi);
            if (($ndDet['categoryName'] ?? '') === 'Sách Thiếu Nhi') {
                $realNoelBooksOnly[] = $ndi;
            } else {
                $realNoelDecorOnly[] = $ndi;
            }
        }
        if ($realNoelDecorOnly !== []) {
            $toyDecor = array_slice($realNoelDecorOnly, 0, 10);
        }
        if ($realNoelBooksOnly !== []) {
            $mergedChild = $realNoelBooksOnly;
            $seenChild = array_fill_keys(array_column($realNoelBooksOnly, 'id'), true);
            foreach ($childBooks as $cb) {
                if (!isset($seenChild[$cb['id']])) {
                    $mergedChild[] = $cb;
                }
            }
            $childBooks = array_slice($mergedChild, 0, 10);
        }

        $wheelCodes = ['SACH100K', 'FREESHIP0D', 'GIAM30', 'SACH50K', 'SINHNHAT20', 'SACHHAY20K', 'FREESHIPXTRA', 'BANMOI10'];
        $wheelRows = $db->run(
            "SELECT code, kind, value, minimum, cap, valid_until
             FROM vouchers
             WHERE active = 1 AND valid_until > ?
               AND code IN ('SACH100K','FREESHIP0D','GIAM30','SACH50K','SINHNHAT20','SACHHAY20K','FREESHIPXTRA','BANMOI10')",
            [$now]
        )->fetchAll();
        $wheelByCode = [];
        foreach ($wheelRows as $wr) {
            $wheelByCode[(string) $wr['code']] = $wr;
        }
        $wheelVouchers = [];
        foreach ($wheelCodes as $wc) {
            if (isset($wheelByCode[$wc])) {
                $wheelVouchers[] = $wheelByCode[$wc];
            }
        }

        return [
            'vouchers' => $vouchers,
            'noelDecorItems' => $noelDecorItems,
            'wheelVouchers' => $wheelVouchers,
            'saleBooks' => $saleBooks,
            'bestsellerBooks' => $bestsellerBooks,
            'toyBuild' => $toyBuild,
            'toyDecor' => $toyDecor,
            'stnNotes' => $stnNotes,
            'stnTools' => $stnTools,
            'childBooks' => $childBooks,
            'foreignBooks' => $foreignBooks,
            'litBooks' => $litBooks,
            'skillBooks' => $skillBooks,
            'mangaBooks' => $mangaBooks,
            'suggestedMix' => $suggestedMix,
            'bentoPrimary' => $bentoPrimary,
            'bentoBooks' => $bentoBooks,
            'ratingMap' => $ratingMap,
            'maxDiscount' => max(15, $maxDiscount),
            'saleWindowTs' => $saleWindow->getTimestamp(),
            'xmasTargetTs' => $xmasTarget->getTimestamp(),
        ];
    }
}
