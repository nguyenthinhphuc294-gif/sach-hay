<?php
declare(strict_types=1);

/**
 * Cung cấp dữ liệu truyện tranh Manga chính hãng từ SQLite và cấu hình hình ảnh/video
 * chuẩn giao diện Zentry (One Piece) cho toàn bộ các thế giới truyện tranh:
 * One Piece, Thám Tử Lừng Danh Conan, Naruto Shippuden, 7 Viên Ngọc Rồng,
 * Eren · Đại Chiến Titan (Shingeki), Doraemon, Chú Thuật Hồi Chiến, Thanh Gươm Diệt Quỷ.
 * Thực thi đúng 1 truy vấn SQLite duy nhất (0 truy vấn ở View).
 */
final class MangaWorldStore
{
    /**
     * @return array<string,array<string,mixed>>
     */
    public static function seriesConfigs(): array
    {
        return [
            'conan' => [
                'slug' => 'conan',
                'seriesName' => 'Thám Tử Lừng Danh Conan',
                'logo' => '/anime-lab/worlds/conan/logo.svg',
                'audioSrc' => '/anime-lab/worlds/conan/theme.mp3?v=2',
                'audioLabel' => 'Bật / Tắt nhạc nền Detective Conan Main Theme',
                'defaultChapter' => 'conan-case',
                'defaultFilterKey' => 'conan',
                'badgePrefix' => 'Hồ Sơ',
                'badgeRankHigh' => 'Tuyệt Mật',
                'badgeRankBase' => 'Phố Beika',
                'navLinks' => [
                    ['label' => 'Phố Beika', 'hash' => '#beika', 'targetId' => 'about'],
                    ['label' => 'Hồ Sơ Phá Án', 'hash' => '#cases', 'targetId' => 'straw-hats'],
                    ['label' => 'Tổ Chức Áo Đen', 'hash' => '#black-org', 'targetId' => 'story'],
                    ['label' => 'Tủ Truyện Conan', 'hash' => '#bounties', 'targetId' => 'bounties'],
                    ['label' => 'Thám Tử Đoàn', 'hash' => '#contact', 'targetId' => 'contact'],
                ],
                'heroTopTitle' => 'PHÁ ÁN',
                'heroBottomTitle' => 'THÁM TỬ',
                'heroLine1' => 'Vén màn bí ẩn Phố Beika',
                'heroLine2' => 'Sự thật luôn chỉ có một mà thôi',
                'heroCta' => 'Mua Truyện Conan',
                'heroCtaScrollToStore' => true,
                'heroPoster' => '/anime-lab/classics/conan-hero.webp',
                'heroVideos' => [
                    '/anime-lab/worlds/conan/hero-1.mp4?v=2',
                    '/anime-lab/worlds/conan/hero-2.mp4?v=2',
                    '/anime-lab/worlds/conan/hero-3.mp4?v=2',
                ],
                'aboutEyebrow' => 'Chào mừng đến với thế giới Thám Tử Lừng Danh Conan',
                'aboutTitle' => 'Giữa màn sương tội ác, <br /> viên đạn bạc xuyên thủng <br /> mọi bóng tối',
                'aboutLead' => 'Bề ngoài là cậu nhóc tiểu học — trí tuệ là thám tử trung học Kudo Shinichi.',
                'aboutDesc' => 'Hơn 100 tập truyện kinh điển của Gosho Aoyama: từ những mật thất không lối thoát đến cuộc đấu trí sinh tử với Tổ chức Áo Đen.',
                'aboutImg' => '/anime-lab/classics/conan-hero.webp',
                'bentoHeading' => 'Những Màn Đấu Trí Nghẹt Thở Trên Màn Ảnh & Trang Giấy',
                'bentoSub' => 'Chiêm ngưỡng những thước phim 4K sắc nét nhất của Edogawa Conan, Kudo Shinichi, Viên Đạn Bạc Akai Shuichi và Siêu Đạo Chích Kaito Kid trước khi rinh trọn bộ truyện giấy NXB Kim Đồng bên dưới.',
                'bentoHero' => [
                    'src' => '/anime-lab/worlds/conan/hero-1.mp4?v=2',
                    'title' => 'SỰ THẬT DUY NHẤT',
                    'description' => 'Khoảnh khắc đối mặt sinh tử dưới ánh hoàng hôn rực lửa — nơi một tích tắc suy luận quyết định mạng sống con tin.',
                    'ctaLabel' => 'Đọc Thử Hồ Sơ Tập 104',
                    'chapterKey' => 'conan-case',
                ],
                'bentoCards' => [
                    [
                        'src' => '/anime-lab/worlds/conan/feature-1.mp4?v=2',
                        'title' => 'TỔ CHỨC ÁO ĐEN',
                        'description' => 'Cuộc truy đuổi ngầm giữa Gin, Rum, Bourbon và liên minh FBI — CIA giữa lòng Tokyo.',
                        'ctaLabel' => 'Đọc Chương Đối Đầu Rum',
                        'chapterKey' => 'conan-case',
                    ],
                    [
                        'src' => '/anime-lab/worlds/conan/feature-2.mp4?v=2',
                        'title' => 'SIÊU ĐẠO CHÍCH KID',
                        'description' => 'Áo choàng trắng dưới ánh trăng và những màn ảo thuật đánh cắp bảo ngọc đối đầu trực diện Conan.',
                        'ctaLabel' => 'Đọc Hồ Sơ Đêm Trăng',
                        'chapterKey' => 'conan-case',
                    ],
                    [
                        'src' => '/anime-lab/worlds/conan/feature-3.mp4?v=2',
                        'title' => 'KUDO SHINICHI',
                        'description' => 'Lời hẹn ước chưa trọn cùng Mori Ran và hành trình truy tìm thuốc giải APTX 4869.',
                        'ctaLabel' => 'Đọc Chương Mở Đầu',
                        'chapterKey' => 'conan-case',
                    ],
                ],
                'bentoStorePrompt' => 'SƯU TẦM TRỌN BỘ CONAN!',
                'bentoExtraVideo' => '/anime-lab/worlds/conan/hero-2.mp4?v=2',
                'storyEyebrow' => 'Bàn cờ sinh tử giữa ánh sáng công lý và Tổ chức Áo Đen.',
                'storyTitle' => 'Viên Đạn Bạc <br /> Lên Nòng.',
                'entranceVideo' => '/anime-lab/worlds/conan/entrance.mp4?v=2',
                'entrancePoster' => '/anime-lab/classics/conan-hero.webp',
                'storyDesc' => 'Từ Tập 1 kinh điển đến Tập 100 Bản Đặc Biệt và Tập 104 mới nhất — toàn bộ ấn bản NXB Kim Đồng đều sẵn hàng giao nhanh bên dưới.',
                'storyCta' => 'Xem Tủ Truyện Conan',
                'storyScrollToStore' => true,
                'storeEyebrow' => 'Kho Lưu Trữ Phố Beika • Ấn Bản NXB Kim Đồng Chính Hãng',
                'storeTitle' => 'Tủ Truyện Conan <br /> Chính Hãng Sẵn Kho',
                'storeDesc' => 'Chọn ngay tập truyện Thám Tử Lừng Danh Conan yêu thích, đọc thử miễn phí hoặc thêm thẳng vào giỏ hàng giao tận nhà.',
                'contactImg1' => '/anime-lab/worlds/conan/card-1.webp',
                'contactImg2' => '/anime-lab/worlds/conan/card-2.webp',
                'contactCharImg' => '/anime-lab/worlds/conan/card-3.webp',
                'contactEyebrow' => 'Gia Nhập Đội Thám Tử Nhí Phố Beika',
                'contactTitle' => 'Sự thật <br /> luôn chỉ có <br /> một mà thôi!',
                'footerTitle' => '🔍 Tủ Truyện Thám Tử Conan — Nhà Sách Phúc Thịnh',
                'footerLeft' => '🔍 Ấn bản bản quyền NXB Kim Đồng',
                'footerRight' => 'Giao nhanh toàn quốc — Đóng gói chống sốc 3 lớp!',
            ],

            'naruto' => [
                'slug' => 'naruto',
                'seriesName' => 'Naruto Shippuden',
                'logo' => '/anime-lab/naruto/logo.png',
                'audioSrc' => '/anime-lab/worlds/naruto/theme.mp3?v=2',
                'audioLabel' => 'Bật / Tắt nhạc nền Naruto Shippuden',
                'defaultChapter' => 'naruto-sage',
                'defaultFilterKey' => 'naruto',
                'badgePrefix' => 'Nhẫn Giả',
                'badgeRankHigh' => 'Cấp Hokage',
                'badgeRankBase' => 'Làng Lá',
                'navLinks' => [
                    ['label' => 'Làng Lá Konoha', 'hash' => '#konoha', 'targetId' => 'about'],
                    ['label' => 'Tiên Nhân Thuật', 'hash' => '#sage', 'targetId' => 'straw-hats'],
                    ['label' => 'Nhẫn Đạo', 'hash' => '#nindo', 'targetId' => 'story'],
                    ['label' => 'Tủ Truyện Naruto', 'hash' => '#bounties', 'targetId' => 'bounties'],
                    ['label' => 'Hỏa Ý', 'hash' => '#contact', 'targetId' => 'contact'],
                ],
                'heroTopTitle' => 'HỎA Ý',
                'heroBottomTitle' => 'NHẪN ĐẠO',
                'heroLine1' => 'Từ cậu bé cô độc Làng Lá',
                'heroLine2' => 'Đến vị anh hùng Hokage huyền thoại',
                'heroCta' => 'Mua Truyện Naruto',
                'heroCtaScrollToStore' => true,
                'heroPoster' => '/anime-lab/naruto/2.webp',
                'heroVideos' => [
                    '/anime-lab/worlds/naruto/hero-1.mp4?v=2',
                    '/anime-lab/worlds/naruto/hero-2.mp4?v=2',
                    '/anime-lab/worlds/naruto/hero-3.mp4?v=2',
                ],
                'aboutEyebrow' => 'Chào mừng đến với thế giới Naruto Shippuden',
                'aboutTitle' => 'Nơi lá cây nhảy múa, <br /> ngọn lửa Hỏa Ý sẽ mãi <br /> bùng cháy',
                'aboutLead' => 'Không bao giờ rút lại lời đã nói — đó chính là Nhẫn Đạo của Uzumaki Naruto.',
                'aboutDesc' => 'Hành trình 72 tập truyện rực lửa của Masashi Kishimoto: tình thầy trò Jiraiya, Tiên Nhân Thuật Núi Myōboku và trận quyết chiến Thung Lũng Tận Cùng.',
                'aboutImg' => '/anime-lab/naruto/2.webp',
                'bentoHeading' => 'Huyền Thoại Nhẫn Giả & Những Trận Quyết Chiến Kinh Điển',
                'bentoSub' => 'Thưởng thức trọn vẹn đại cảnh chiến đấu 4K sắc lẹm giữa Naruto, Sasuke, Pain và Lục Đạo trước khi kéo xuống rinh trọn bộ truyện giấy NXB Kim Đồng.',
                'bentoHero' => [
                    'src' => '/anime-lab/worlds/naruto/feature-1.mp4?v=2',
                    'title' => 'THUNG LŨNG TẬN CÙNG',
                    'description' => 'Rasengan va chạm Chidori — cuộc đối đầu định mệnh khép lại vòng xoáy hận thù hàng thế kỷ giữa hai người bạn thân nhất.',
                    'ctaLabel' => 'Đọc Thử Chương Mở Màn',
                    'chapterKey' => 'naruto-sage',
                ],
                'bentoCards' => [
                    [
                        'src' => '/anime-lab/worlds/naruto/feature-2.mp4?v=2',
                        'title' => 'TIÊN NHÂN THUẬT',
                        'description' => 'Khoác áo choàng đỏ đen xuất hiện giữa đống đổ nát Làng Lá — khoảnh khắc Naruto vượt qua mọi bậc tiền bối.',
                        'ctaLabel' => 'Đọc Chương Tiên Nhân',
                        'chapterKey' => 'naruto-sage',
                    ],
                    [
                        'src' => '/anime-lab/worlds/naruto/feature-3.mp4?v=2',
                        'title' => 'HỎA Ý KONOHA',
                        'description' => 'Ý chí truyền qua từng thế hệ từ Đệ Tứ Minato, thầy Kakashi đến thế hệ kế thừa Boruto.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'naruto-sage',
                    ],
                    [
                        'src' => '/anime-lab/worlds/naruto/feature-4.mp4?v=2',
                        'title' => 'CỬU VĨ KURAMA',
                        'description' => 'Từ hiểm họa bị phong ấn trở thành người đồng đội sát cánh đến hơi thở cuối cùng.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'naruto-sage',
                    ],
                ],
                'bentoStorePrompt' => 'RINH TRỌN BỘ NARUTO 72 TẬP!',
                'bentoExtraVideo' => '/anime-lab/naruto/hero.mp4',
                'storyEyebrow' => 'Từ nỗi cô đơn trên chiếc xích đu đến biểu tượng hòa bình Ngũ Đại Cường Quốc.',
                'storyTitle' => 'Giấc Mơ <br /> Hokage.',
                'entranceVideo' => '/anime-lab/worlds/naruto/entrance.mp4?v=2',
                'entrancePoster' => '/anime-lab/naruto/3.webp',
                'storyDesc' => 'Từ Tập 1 mở màn, Tập 72 Tập Cuối huyền thoại đến thế hệ tiếp nối Boruto — đặt mua ngay ấn bản giấy bên dưới.',
                'storyCta' => 'Xem Tủ Truyện Naruto',
                'storyScrollToStore' => true,
                'storeEyebrow' => 'Kho Tàng Làng Lá • Ấn Bản NXB Kim Đồng Chính Hãng',
                'storeTitle' => 'Tủ Truyện Naruto <br /> Chính Hãng Sẵn Kho',
                'storeDesc' => 'Đọc thử chương Tiên Nhân Thuật và đặt mua ngay các tập Naruto bản quyền NXB Kim Đồng giao nhanh tận tay.',
                'contactImg1' => '/anime-lab/naruto/1.webp',
                'contactImg2' => '/anime-lab/naruto/3.webp',
                'contactCharImg' => '/anime-lab/naruto/2.webp',
                'contactEyebrow' => 'Thắp Sáng Hỏa Ý Của Riêng Bạn',
                'contactTitle' => 'Không bao giờ <br /> bỏ cuộc! <br /> Đó là Nhẫn Đạo!',
                'footerTitle' => '🍥 Thế Giới Nhẫn Giả Naruto — Nhà Sách Phúc Thịnh',
                'footerLeft' => '🍥 Ấn bản bản quyền NXB Kim Đồng',
                'footerRight' => 'Hỏa Ý Làng Lá bất diệt!',
            ],

            'dragon-ball' => [
                'slug' => 'dragon-ball',
                'seriesName' => '7 Viên Ngọc Rồng',
                'logo' => '/anime-lab/worlds/dragonball/logo.svg',
                'audioSrc' => '/anime-lab/worlds/dragonball/theme.mp3?v=2',
                'audioLabel' => 'Bật / Tắt nhạc nền Dragon Ball Ultra Instinct',
                'defaultChapter' => 'db-ssj',
                'defaultFilterKey' => 'dragon-ball',
                'badgePrefix' => 'Chiến Binh',
                'badgeRankHigh' => 'Thần Cấp',
                'badgeRankBase' => 'Saiyan',
                'navLinks' => [
                    ['label' => 'Hành Tinh Saiyan', 'hash' => '#saiyan', 'targetId' => 'about'],
                    ['label' => 'Bản Năng Vô Cực', 'hash' => '#ultra', 'targetId' => 'straw-hats'],
                    ['label' => 'Rồng Thần', 'hash' => '#shenron', 'targetId' => 'story'],
                    ['label' => 'Tủ Truyện Ngọc Rồng', 'hash' => '#bounties', 'targetId' => 'bounties'],
                    ['label' => 'Đa Vũ Trụ', 'hash' => '#contact', 'targetId' => 'contact'],
                ],
                'heroTopTitle' => 'NGỌC RỒNG',
                'heroBottomTitle' => 'SAIYAN',
                'heroLine1' => 'Phá vỡ mọi giới hạn vũ trụ',
                'heroLine2' => 'Hào quang Bản Năng Vô Cực thức tỉnh',
                'heroCta' => 'Mua Truyện Ngọc Rồng',
                'heroCtaScrollToStore' => true,
                'heroPoster' => '/anime-lab/worlds/dragonball/about.webp',
                'heroVideos' => [
                    '/anime-lab/worlds/dragonball/hero-1.mp4?v=2',
                    '/anime-lab/worlds/dragonball/hero-2.mp4?v=2',
                    '/anime-lab/worlds/dragonball/hero-3.mp4?v=2',
                ],
                'aboutEyebrow' => 'Chào mừng đến với huyền thoại 7 Viên Ngọc Rồng',
                'aboutTitle' => 'Khi bảy viên ngọc hội tụ, <br /> giới hạn chiến binh Saiyan <br /> bị nghiền nát',
                'aboutLead' => 'Kiệt tác bất hủ của cố họa sĩ Akira Toriyama — tượng đài khai sinh kỷ nguyên Shonen hiện đại.',
                'aboutDesc' => 'Từ chuyến phiêu lưu tìm 7 Viên Ngọc Rồng thuở thiếu thời của cậu bé đuôi khỉ Son Goku đến Giải Đấu Sức Mạnh Đa Vũ Trụ trong Dragon Ball Super.',
                'aboutImg' => '/anime-lab/worlds/dragonball/about.webp',
                'bentoHeading' => 'Sức Mạnh Thần Cấp Làm Rung Chuyển Đa Vũ Trụ',
                'bentoSub' => 'Mãn nhãn với những pha biến hình Super Saiyan và Bản Năng Vô Cực 4K rực lửa rồi lướt thẳng xuống dưới rinh trọn bộ Dragon Ball & Dragon Ball Super chính hãng.',
                'bentoHero' => [
                    'src' => '/anime-lab/worlds/dragonball/feature-1.mp4?v=2',
                    'title' => 'BẢN NĂNG VÔ CỰC',
                    'description' => 'Mái tóc ánh bạc bùng cháy giữa thiên hà — cảnh giới tối thượng nơi cơ thể tự động phản kích vượt qua cả chư thần.',
                    'ctaLabel' => 'Đọc Thử Dragon Ball Super',
                    'chapterKey' => 'db-ssj',
                ],
                'bentoCards' => [
                    [
                        'src' => '/anime-lab/worlds/dragonball/feature-2.mp4?v=2',
                        'title' => 'KAMEHAMEHA',
                        'description' => 'Luồng chưởng lực xanh huyền thoại gắn liền với tuổi thơ của hàng triệu độc giả Việt Nam.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'db-ssj',
                    ],
                    [
                        'src' => '/anime-lab/worlds/dragonball/feature-3.mp4?v=2',
                        'title' => 'KIÊU HÃNH VEGETA',
                        'description' => 'Hoàng tử Saiyan không bao giờ cúi đầu — đối thủ trọn đời và người đồng đội vĩ đại nhất của Goku.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'db-ssj',
                    ],
                    [
                        'src' => '/anime-lab/worlds/dragonball/feature-4.mp4?v=2',
                        'title' => 'ĐẤU TRƯỜNG VŨ TRỤ',
                        'description' => 'Cuộc sinh tồn của 10 chiến binh mạnh nhất Vũ Trụ 7 trước Jiren, Broly và các Thần Hủy Diệt.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'db-ssj',
                    ],
                ],
                'bentoStorePrompt' => 'MUA NGAY 7 VIÊN NGỌC RỒNG!',
                'bentoExtraVideo' => '/anime-lab/worlds/dragonball/hero-2.mp4?v=2',
                'storyEyebrow' => 'Từ núi Paozu yên bình đến đỉnh cao sức mạnh của cả 12 Vũ Trụ.',
                'storyTitle' => 'Hào Quang <br /> Bất Diệt.',
                'entranceVideo' => '/anime-lab/worlds/dragonball/entrance.mp4?v=2',
                'entrancePoster' => '/anime-lab/worlds/dragonball/about.webp',
                'storyDesc' => 'Trọn bộ Dragon Ball 7 Viên Ngọc Rồng tái bản mới và Dragon Ball Super chính hãng NXB Kim Đồng đang sẵn kệ ngay bên dưới.',
                'storyCta' => 'Xem Tủ Truyện Ngọc Rồng',
                'storyScrollToStore' => true,
                'storeEyebrow' => 'Di Sản Akira Toriyama • Ấn Bản NXB Kim Đồng Chính Hãng',
                'storeTitle' => 'Tủ Truyện 7 Viên Ngọc Rồng <br /> & Dragon Ball Super',
                'storeDesc' => 'Sưu tầm ngay ấn bản giấy 7 Viên Ngọc Rồng và Dragon Ball Super chính hãng sắc nét, sẵn kho giao ngay.',
                'contactImg1' => '/anime-lab/worlds/dragonball/card-1.webp',
                'contactImg2' => '/anime-lab/worlds/dragonball/card-2.webp',
                'contactCharImg' => '/anime-lab/worlds/dragonball/card-3.webp',
                'contactEyebrow' => 'Triệu Hồi Rồng Thần Trong Tủ Sách Của Bạn',
                'contactTitle' => 'Vượt qua <br /> mọi giới hạn <br /> Siêu Saiyan!',
                'footerTitle' => '🐉 Vũ Trụ 7 Viên Ngọc Rồng — Nhà Sách Phúc Thịnh',
                'footerLeft' => '🐉 Ấn bản bản quyền NXB Kim Đồng',
                'footerRight' => 'KA-ME-HA-ME-HAAA!',
            ],

            'shingeki' => [
                'slug' => 'shingeki',
                'seriesName' => 'Eren · Đại Chiến Titan',
                'logo' => '/anime-lab/shingeki/images/survey-corps-emblem.webp',
                'audioSrc' => '/anime-lab/worlds/shingeki/theme.mp3?v=2',
                'audioLabel' => 'Bật / Tắt nhạc nền Đại Chiến Titan — Shingeki no Kyojin',
                'defaultChapter' => 'aot-eren',
                'defaultFilterKey' => 'titan',
                'badgePrefix' => 'Trinh Sát',
                'badgeRankHigh' => 'Đôi Cánh Tự Do',
                'badgeRankBase' => 'Paradis',
                'navLinks' => [
                    ['label' => 'Thành Maria', 'hash' => '#wall-maria', 'targetId' => 'about'],
                    ['label' => 'Eren & Trinh Sát', 'hash' => '#eren', 'targetId' => 'straw-hats'],
                    ['label' => 'Chấn Động', 'hash' => '#rumbling', 'targetId' => 'story'],
                    ['label' => 'Tủ Truyện Titan', 'hash' => '#bounties', 'targetId' => 'bounties'],
                    ['label' => 'Hiến Dâng Trái Tim', 'hash' => '#contact', 'targetId' => 'contact'],
                ],
                'heroTopTitle' => 'TỰ DO',
                'heroBottomTitle' => 'TIẾN CÔNG',
                'heroLine1' => 'Eren Yeager & Đôi Cánh Tự Do',
                'heroLine2' => 'Chiến đấu đến hơi thở cuối cùng ngoài bức tường',
                'heroCta' => 'Mua Truyện Titan',
                'heroCtaScrollToStore' => true,
                'heroPoster' => '/anime-lab/shingeki/images/scenes/rumbling.webp',
                'heroVideos' => [
                    '/anime-lab/worlds/shingeki/hero-1.mp4?v=2',
                    '/anime-lab/worlds/shingeki/hero-2.mp4?v=2',
                    '/anime-lab/worlds/shingeki/hero-3.mp4?v=2',
                ],
                'aboutEyebrow' => 'Chào mừng đến với sử thi Đại Chiến Titan — Attack on Titan',
                'aboutTitle' => 'Phía bên kia bức tường <br /> và đại dương mênh mông <br /> có thật sự là tự do',
                'aboutLead' => '“Chiến đấu đi! Nếu không chiến đấu, chúng ta sẽ không thể chiến thắng!” — Eren Yeager.',
                'aboutDesc' => 'Thiên sử thi đen tối vĩ đại nhất thập kỷ của Hajime Isayama: từ ngày Titan Đại Hình đạp đổ Thành Maria đến Địa Chấn Rumbling rung chuyển nhân loại.',
                'aboutImg' => '/anime-lab/shingeki/images/scenes/rumbling.webp',
                'bentoHeading' => 'Eren Yeager & Khúc Bi Tráng Của Binh Đoàn Trinh Sát',
                'bentoSub' => 'Chiêm ngưỡng đại cảnh chiến đấu 1080p nghẹt thở của Eren Yeager, Đội trưởng Levi và Mikasa rồi kéo thẳng xuống kệ sách mua ấn bản Đại Chiến Titan & Seinen kinh điển.',
                'bentoHero' => [
                    'src' => '/anime-lab/worlds/shingeki/feature-1.mp4?v=2',
                    'title' => 'TITAN TIẾN CÔNG',
                    'description' => 'Trong mọi thời đại, Titan Tiến Công luôn không ngừng tiến về phía trước để giành lấy hai chữ Tự Do.',
                    'ctaLabel' => 'Đọc Thử Chương 01 Đại Chiến Titan',
                    'chapterKey' => 'aot-eren',
                ],
                'bentoCards' => [
                    [
                        'src' => '/anime-lab/worlds/shingeki/feature-2.mp4?v=2',
                        'title' => 'LEVI ACKERMAN',
                        'description' => 'Chiến binh mạnh nhất nhân loại lướt trên bộ cơ động lập thể 3D chém gục Titan Quái Thú trong chớp mắt.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'aot-eren',
                    ],
                    [
                        'src' => '/anime-lab/worlds/shingeki/feature-3.mp4?v=2',
                        'title' => 'MIKASA & ARMIN',
                        'description' => 'Chiếc khăn quàng đỏ giữa thế giới tàn khốc và giấc mơ nhìn thấy đại dương bên ngoài bức tường.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'aot-eren',
                    ],
                    [
                        'src' => '/anime-lab/worlds/shingeki/feature-4.mp4?v=2',
                        'title' => 'ĐỊA CHẤN RUMBLING',
                        'description' => 'Hàng vạn Titan Tường Thành thức giấc dưới mệnh lệnh Thủy Tổ làm rung chuyển toàn bộ lục địa.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'aot-eren',
                    ],
                ],
                'bentoStorePrompt' => 'SƯU TẦM ĐẠI CHIẾN TITAN!',
                'bentoExtraVideo' => '/anime-lab/worlds/shingeki/hero-2.mp4?v=2',
                'storyEyebrow' => 'Ngày hôm đó, nhân loại nhớ lại nỗi kinh hoàng khi bị giam cầm.',
                'storyTitle' => 'Hiến Dâng <br /> Trái Tim.',
                'entranceVideo' => '/anime-lab/worlds/shingeki/entrance.mp4?v=2',
                'entrancePoster' => '/anime-lab/shingeki/images/scenes/colossal.webp',
                'storyDesc' => 'Sở hữu ngay 24 tập tiêu biểu Đại Chiến Titan (Attack on Titan Tập 1 đến Tập 34 Tập Cuối) ấn bản chính hãng NXB Trẻ ngay bên dưới.',
                'storyCta' => 'Xem Tủ Truyện Titan',
                'storyScrollToStore' => true,
                'storeEyebrow' => 'Hồ Sơ Binh Đoàn Trinh Sát • Ấn Bản NXB Trẻ Chính Hãng',
                'storeTitle' => 'Tủ Truyện Đại Chiến Titan <br /> Chính Hãng Sẵn Kho',
                'storeDesc' => 'Đọc thử chương mở màn Thành Shiganshina và đặt mua ngay trọn bộ Đại Chiến Titan (Attack on Titan) bản quyền NXB Trẻ.',
                'contactImg1' => '/anime-lab/shingeki/images/scenes/colossal.webp',
                'contactImg2' => '/anime-lab/shingeki/images/scenes/survey-corps.webp',
                'contactCharImg' => '/anime-lab/shingeki/images/ColloselTitan.webp',
                'contactEyebrow' => 'Khoác Lên Đôi Cánh Tự Do Trinh Sát Đoàn',
                'contactTitle' => 'Shinzou wo <br /> Sasageyo! <br /> Tiến về phía trước!',
                'footerTitle' => '⚔️ Sử Thi Đại Chiến Titan — Nhà Sách Phúc Thịnh',
                'footerLeft' => '⚔️ Hiến dâng trái tim — Đôi Cánh Tự Do',
                'footerRight' => 'Ấn bản chính hãng đóng gói 3 lớp!',
            ],

            'doraemon' => [
                'slug' => 'doraemon',
                'seriesName' => 'Doraemon',
                'logo' => '/anime-lab/worlds/doraemon/logo.svg',
                'audioSrc' => '/anime-lab/worlds/doraemon/theme.mp3?v=2',
                'audioLabel' => 'Bật / Tắt nhạc nền Doraemon Movie',
                'defaultChapter' => 'doraemon-door',
                'defaultFilterKey' => 'doraemon',
                'badgePrefix' => 'Bảo Bối',
                'badgeRankHigh' => 'Thế Kỷ 22',
                'badgeRankBase' => 'Kinh Điển',
                'navLinks' => [
                    ['label' => 'Thế Kỷ 22', 'hash' => '#future', 'targetId' => 'about'],
                    ['label' => 'Phim Điện Ảnh', 'hash' => '#movies', 'targetId' => 'straw-hats'],
                    ['label' => 'Cánh Cửa Thần Kỳ', 'hash' => '#door', 'targetId' => 'story'],
                    ['label' => 'Tủ Truyện Doraemon', 'hash' => '#bounties', 'targetId' => 'bounties'],
                    ['label' => 'Tuổi Thơ', 'hash' => '#contact', 'targetId' => 'contact'],
                ],
                'heroTopTitle' => 'TUỔI THƠ',
                'heroBottomTitle' => 'THẦN KỲ',
                'heroLine1' => 'Chú mèo máy đến từ Thế Kỷ 22',
                'heroLine2' => 'Mở cánh cửa phiêu lưu bất tận cùng nhóm bạn Nobita',
                'heroCta' => 'Mua Truyện Doraemon',
                'heroCtaScrollToStore' => true,
                'heroPoster' => '/anime-lab/classics/doraemon-hero.webp',
                'heroVideos' => [
                    '/anime-lab/worlds/doraemon/hero-1.mp4?v=2',
                    '/anime-lab/worlds/doraemon/hero-2.mp4?v=2',
                    '/anime-lab/worlds/doraemon/hero-3.mp4?v=2',
                ],
                'aboutEyebrow' => 'Chào mừng trở về bầu trời tuổi thơ cùng Doraemon',
                'aboutTitle' => 'Chỉ cần mở ngăn kéo bàn học, <br /> cả vũ trụ diệu kỳ <br /> sẽ dang tay đón chờ',
                'aboutLead' => 'Tác phẩm kinh điển vượt thời gian của Fujiko F. Fujio gắn bó với mọi thế hệ gia đình Việt.',
                'aboutDesc' => 'Từ những câu chuyện ngắn ấm áp tình bạn giữa Doraemon, Nobita, Shizuka, Jaian, Suneo đến loạt Truyện Dài phiêu lưu khắp kỷ Jura và ngân hà.',
                'aboutImg' => '/anime-lab/classics/doraemon-hero.webp',
                'bentoHeading' => 'Những Chuyến Phiêu Lưu Điện Ảnh Đẹp Lung Linh Của Nhóm Bạn Nobita',
                'bentoSub' => 'Xem lại những thước phim Doraemon Movie 1080p ấm áp sắc màu rồi kéo xuống chọn mua đủ bộ Doraemon Truyện Ngắn & Truyện Dài chính hãng NXB Kim Đồng.',
                'bentoHero' => [
                    'src' => '/anime-lab/worlds/doraemon/feature-1.mp4?v=2',
                    'title' => 'THẾ GIỚI TRONG TRANH',
                    'description' => 'Bước qua khung tranh phép thuật tiến vào vương quốc rực rỡ sắc màu cùng chiếc chuông vàng và Chong Chóng Tre.',
                    'ctaLabel' => 'Đọc Thử Chương Doraemon',
                    'chapterKey' => 'doraemon-door',
                ],
                'bentoCards' => [
                    [
                        'src' => '/anime-lab/worlds/doraemon/feature-2.mp4?v=2',
                        'title' => 'ĐÔI BẠN MÃI BÊN NHAU',
                        'description' => 'Khoảnh khắc Stand By Me xúc động nhắc nhở rằng bảo bối quý giá nhất chính là tình bạn chân thành.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'doraemon-door',
                    ],
                    [
                        'src' => '/anime-lab/worlds/doraemon/feature-3.mp4?v=2',
                        'title' => 'TÚI THẦN KỲ 4 CHIỀU',
                        'description' => 'Cánh Cửa Thần Kỳ, Đèn Pin Thu Nhỏ, Bánh Mì Chuyển Ngữ và hàng ngàn phép màu Thế Kỷ 22.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'doraemon-door',
                    ],
                    [
                        'src' => '/anime-lab/worlds/doraemon/hero-2.mp4?v=2',
                        'title' => 'CHÚ KHỦNG LONG PISUKE',
                        'description' => 'Hành trình xuyên thời gian 100 triệu năm về kỷ Phấn Trắng mở đầu cho chuỗi Truyện Dài huyền thoại.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'doraemon-door',
                    ],
                ],
                'bentoStorePrompt' => 'CHỌN TRỌN BỘ DORAEMON!',
                'bentoExtraVideo' => '/anime-lab/worlds/doraemon/hero-3.mp4?v=2',
                'storyEyebrow' => 'Món quà tuyệt vời nhất dành tặng tuổi thơ và cả những người lớn từng là trẻ nhỏ.',
                'storyTitle' => 'Cánh Cửa <br /> Kỳ Diệu.',
                'entranceVideo' => '/anime-lab/worlds/doraemon/entrance.mp4?v=2',
                'entrancePoster' => '/anime-lab/classics/doraemon-hero.webp',
                'storyDesc' => 'Đủ bộ Doraemon Truyện Ngắn và Truyện Dài (Chú Khủng Long Của Nobita, Hành Tinh Muông Thú, Vương Quốc Gió) sẵn hàng ngay bên dưới.',
                'storyCta' => 'Xem Tủ Truyện Doraemon',
                'storyScrollToStore' => true,
                'storeEyebrow' => 'Tủ Sách Tuổi Thơ • Ấn Bản NXB Kim Đồng Chính Hãng',
                'storeTitle' => 'Tủ Truyện Doraemon <br /> Ngắn & Dài Sẵn Kho',
                'storeDesc' => 'Đặt mua ngay các tập Doraemon bản quyền giấy tốt, in sắc nét từ NXB Kim Đồng cho bé và gia đình.',
                'contactImg1' => '/anime-lab/worlds/doraemon/card-1.webp',
                'contactImg2' => '/anime-lab/worlds/doraemon/card-2.webp',
                'contactCharImg' => '/anime-lab/worlds/doraemon/card-3.webp',
                'contactEyebrow' => 'Mang Cả Túi Thần Kỳ Về Tủ Sách Gia Đình',
                'contactTitle' => 'Mở cửa bước vào <br /> bầu trời <br /> tuổi thơ!',
                'footerTitle' => '🔔 Thế Giới Doraemon — Nhà Sách Phúc Thịnh',
                'footerLeft' => '🔔 Bản quyền NXB Kim Đồng chính hãng',
                'footerRight' => 'Quà tặng tuổi thơ ý nghĩa nhất!',
            ],

            'vo-luong-khong-xu' => [
                'slug' => 'vo-luong-khong-xu',
                'seriesName' => 'Chú Thuật Hồi Chiến',
                'logo' => '/anime-lab/worlds/gojo/logo.svg',
                'audioSrc' => '/anime-lab/worlds/gojo/theme.mp3?v=2',
                'audioLabel' => 'Bật / Tắt nhạc nền Chú Thuật Hồi Chiến — Gojo Satoru',
                'defaultChapter' => 'jjk-domain',
                'defaultFilterKey' => 'jujutsu',
                'badgePrefix' => 'Đặc Cấp',
                'badgeRankHigh' => 'Lục Nhãn',
                'badgeRankBase' => 'Chú Thuật',
                'navLinks' => [
                    ['label' => 'Cao Đẳng Tokyo', 'hash' => '#tokyo', 'targetId' => 'about'],
                    ['label' => 'Gojo Satoru', 'hash' => '#gojo', 'targetId' => 'straw-hats'],
                    ['label' => 'Lãnh Địa', 'hash' => '#domain', 'targetId' => 'story'],
                    ['label' => 'Tủ Truyện Chú Thuật', 'hash' => '#bounties', 'targetId' => 'bounties'],
                    ['label' => 'Đặc Cấp', 'hash' => '#contact', 'targetId' => 'contact'],
                ],
                'heroTopTitle' => 'VÔ LƯỢNG',
                'heroBottomTitle' => 'CHÚ THUẬT',
                'heroLine1' => 'Lục Nhãn & Vô Hạ Hạn khai mở',
                'heroLine2' => 'Đỉnh cao chú thuật sư mạnh nhất thời đại',
                'heroCta' => 'Mua Truyện Chú Thuật',
                'heroCtaScrollToStore' => true,
                'heroPoster' => '/anime-lab/realms/gojo-domain.webp',
                'heroVideos' => [
                    '/anime-lab/worlds/gojo/hero-1.mp4?v=2',
                    '/anime-lab/worlds/gojo/hero-2.mp4?v=2',
                ],
                'aboutEyebrow' => 'Chào mừng đến với thế giới Chú Thuật Hồi Chiến — Jujutsu Kaisen',
                'aboutTitle' => 'Giữa thiên thượng thiên hạ, <br /> Lục Nhãn tỏa sáng <br /> vô lượng không xứ',
                'aboutLead' => '“Đừng lo lắng... bởi vì thầy là kẻ mạnh nhất.” — Satoru Gojo.',
                'aboutDesc' => 'Siêu phẩm hành động tối tân của Gege Akutami: cuộc chiến khốc liệt giữa các Chú Thuật Sư Cao Đẳng Tokyo và Vua Nguyền Hồn Ryomen Sukuna.',
                'aboutImg' => '/anime-lab/realms/gojo-domain.webp',
                'bentoHeading' => 'Bành Trướng Lãnh Địa & Hư Thức Tử 4K Sắc Lẹm',
                'bentoSub' => 'Thưởng thức hiệu ứng thị giác đỉnh cao của Satoru Gojo rồi kéo xuống rinh ngay 24 tập Chú Thuật Hồi Chiến (Tập 0 đến Tập 25) chính hãng.',
                'bentoHero' => [
                    'src' => '/anime-lab/worlds/gojo/feature-1.mp4?v=2',
                    'title' => 'VÔ LƯỢNG KHÔNG XỨ',
                    'description' => 'Khoảnh khắc tháo băng bịt mắt bành trướng lãnh địa nghiền nát mọi nguyền hồn đặc cấp trong 0.2 giây.',
                    'ctaLabel' => 'Đọc Thử Chú Thuật Hồi Chiến',
                    'chapterKey' => 'jjk-domain',
                ],
                'bentoCards' => [
                    [
                        'src' => '/anime-lab/worlds/gojo/feature-2.mp4?v=2',
                        'title' => 'HƯ THỨC TỬ',
                        'description' => 'Sự giao thoa giữa Thương và Hách khai sinh khối chú lực tưởng tượng xóa sổ mọi vật cản.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'jjk-domain',
                    ],
                    [
                        'src' => '/anime-lab/worlds/gojo/hero-2.mp4?v=2',
                        'title' => 'BIẾN CỐ SHIBUYA',
                        'description' => 'Đêm Halloween định mệnh làm thay đổi vĩnh viễn trật tự giới chú thuật Nhật Bản.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'jjk-domain',
                    ],
                    [
                        'src' => '/anime-lab/worlds/gojo/hero-1.mp4?v=2',
                        'title' => 'CAO ĐẲNG CHÚ THUẬT',
                        'description' => 'Hành trình của Yuji Itadori, Megumi Fushiguro, Nobara và Yuta Okkotsu từ Tập 0.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'jjk-domain',
                    ],
                ],
                'bentoStorePrompt' => 'RINH NGAY CHÚ THUẬT HỒI CHIẾN!',
                'bentoExtraVideo' => '/anime-lab/worlds/gojo/feature-1.mp4?v=2',
                'storyEyebrow' => 'Nỗi thống khổ và lời nguyền đan xen thành sức mạnh chú lực tuyệt đối.',
                'storyTitle' => 'Bành Trướng <br /> Lãnh Địa.',
                'entranceVideo' => '/anime-lab/worlds/gojo/entrance.mp4?v=2',
                'entrancePoster' => '/anime-lab/realms/gojo-domain.webp',
                'storyDesc' => 'Các tập Chú Thuật Hồi Chiến hot nhất từ Tập 0 đến Tập 20 bản quyền NXB Kim Đồng đang sẵn kệ ngay bên dưới.',
                'storyCta' => 'Xem Tủ Truyện Chú Thuật',
                'storyScrollToStore' => true,
                'storeEyebrow' => 'Hồ Sơ Chú Thuật Đặc Cấp • Ấn Bản NXB Kim Đồng Chính Hãng',
                'storeTitle' => 'Tủ Truyện Chú Thuật <br /> Hồi Chiến Sẵn Kho',
                'storeDesc' => 'Đọc thử và đặt mua ngay các tập Chú Thuật Hồi Chiến chính hãng giao tận tay.',
                'contactImg1' => '/anime-lab/worlds/gojo/card-1.webp',
                'contactImg2' => '/anime-lab/worlds/gojo/card-2.webp',
                'contactCharImg' => '/anime-lab/worlds/gojo/card-3.webp',
                'contactEyebrow' => 'Khai Mở Chú Lực Đặc Cấp',
                'contactTitle' => 'Bành Trướng <br /> Lãnh Địa <br /> Vô Lượng Không Xứ!',
                'footerTitle' => '👁️ Chú Thuật Hồi Chiến — Nhà Sách Phúc Thịnh',
                'footerLeft' => '👁️ Bản quyền NXB Kim Đồng',
                'footerRight' => 'Sẵn kho giao nhanh toàn quốc!',
            ],

            'kiem-khi-cuc-y' => [
                'slug' => 'kiem-khi-cuc-y',
                'seriesName' => 'Thanh Gươm Diệt Quỷ',
                'logo' => '/anime-lab/worlds/blade/logo.svg',
                'audioSrc' => '/anime-lab/worlds/blade/theme.mp3?v=2',
                'audioLabel' => 'Bật / Tắt nhạc nền Thanh Gươm Diệt Quỷ',
                'defaultChapter' => 'kny-hinokami',
                'defaultFilterKey' => 'demon-slayer',
                'badgePrefix' => 'Trụ Cột',
                'badgeRankHigh' => 'Nhật Luân Kiếm',
                'badgeRankBase' => 'Sát Quỷ Đoàn',
                'navLinks' => [
                    ['label' => 'Sát Quỷ Đoàn', 'hash' => '#corps', 'targetId' => 'about'],
                    ['label' => 'Hỏa Thần Lạc Vũ', 'hash' => '#hinokami', 'targetId' => 'straw-hats'],
                    ['label' => 'Vô Hạn Thành', 'hash' => '#castle', 'targetId' => 'story'],
                    ['label' => 'Tủ Truyện Diệt Quỷ', 'hash' => '#bounties', 'targetId' => 'bounties'],
                    ['label' => 'Trảm Kích', 'hash' => '#contact', 'targetId' => 'contact'],
                ],
                'heroTopTitle' => 'HỎA THẦN',
                'heroBottomTitle' => 'DIỆT QUỶ',
                'heroLine1' => 'Nhật Luân Kiếm rực cháy giữa màn đêm',
                'heroLine2' => 'Hơi Thở Mặt Trời kết nối trái tim bất khuất',
                'heroCta' => 'Mua Truyện Diệt Quỷ',
                'heroCtaScrollToStore' => true,
                'heroPoster' => '/anime-lab/realms/soul-reaper.webp',
                'heroVideos' => [
                    '/anime-lab/worlds/blade/hero-1.mp4?v=2',
                    '/anime-lab/worlds/blade/hero-2.mp4?v=2',
                    '/anime-lab/worlds/blade/hero-3.mp4?v=2',
                ],
                'aboutEyebrow' => 'Chào mừng đến với thế giới Thanh Gươm Diệt Quỷ — Kimetsu no Yaiba',
                'aboutTitle' => 'Thắp lửa trái tim, <br /> vung thanh Nhật Luân Kiếm <br /> chém tan bóng tối',
                'aboutLead' => 'Tình anh em Kamado Tanjiro — Nezuko và khí phách bất diệt của cửu đại Trụ Cột Sát Quỷ Đoàn.',
                'aboutDesc' => 'Từ vũ điệu Hỏa Thần Lạc Vũ, Chuyến Tàu Vô Tận của Viêm Trụ Rengoku đến đại chiến sinh tử tại Vô Hạn Thành trong 23 tập truyện kinh điển của Koyoharu Gotouge.',
                'aboutImg' => '/anime-lab/realms/soul-reaper.webp',
                'bentoHeading' => 'Tuyệt Kỹ Nhật Luân Kiếm 4K Đỉnh Cao Màn Ảnh Anime',
                'bentoSub' => 'Đắm chìm trong những nhát chém rực lửa của Tanjiro, Viêm Trụ Rengoku, Âm Trụ Tengen rồi kéo xuống rinh trọn bộ Thanh Gươm Diệt Quỷ chính hãng NXB Kim Đồng.',
                'bentoHero' => [
                    'src' => '/anime-lab/worlds/blade/feature-1.mp4?v=2',
                    'title' => 'HỎA THẦN LẠC VŨ',
                    'description' => 'Nhát kiếm rồng lửa xoay chuyển đất trời nối liền hơi thở từ ngàn xưa để bảo vệ em gái Nezuko.',
                    'ctaLabel' => 'Đọc Thử Thanh Gươm Diệt Quỷ',
                    'chapterKey' => 'kny-hinokami',
                ],
                'bentoCards' => [
                    [
                        'src' => '/anime-lab/worlds/blade/hero-2.mp4?v=2',
                        'title' => 'KỸ PHỐ ÂM TRỤ',
                        'description' => 'Bản giao hưởng thuốc nổ và song đao mãn nhãn bậc nhất lịch sử hoạt hình Nhật Bản.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'kny-hinokami',
                    ],
                    [
                        'src' => '/anime-lab/worlds/blade/feature-2.mp4?v=2',
                        'title' => 'NHẬT HÀO LONG VŨ',
                        'description' => 'Thanh kiếm đỏ rực chém đứt xiềng xích Thượng Huyền Quỷ giữa biển lửa.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'kny-hinokami',
                    ],
                    [
                        'src' => '/anime-lab/worlds/blade/hero-1.mp4?v=2',
                        'title' => 'VÔ HẠN THÀNH',
                        'description' => 'Trận tổng tấn công sinh tử cuối cùng của toàn bộ Sát Quỷ Đoàn đối đầu Chúa Quỷ Muzan.',
                        'ctaLabel' => 'Đọc Thử Ngay',
                        'chapterKey' => 'kny-hinokami',
                    ],
                ],
                'bentoStorePrompt' => 'SƯU TẦM THANH GƯƠM DIỆT QUỶ!',
                'bentoExtraVideo' => '/anime-lab/worlds/blade/hero-3.mp4?v=2',
                'storyEyebrow' => 'Dù thân xác gục ngã, ngọn lửa ý chí của Trụ Cột vẫn truyền mãi về sau.',
                'storyTitle' => 'Thắp Lửa <br /> Trái Tim.',
                'entranceVideo' => '/anime-lab/worlds/blade/entrance.mp4?v=2',
                'entrancePoster' => '/anime-lab/realms/soul-reaper.webp',
                'storyDesc' => 'Trọn bộ đủ 23/23 tập Thanh Gươm Diệt Quỷ từ Tập 1 đến Tập 23 (Tập Cuối) bản quyền NXB Kim Đồng sẵn hàng ngay bên dưới.',
                'storyCta' => 'Xem Tủ Truyện Diệt Quỷ',
                'storyScrollToStore' => true,
                'storeEyebrow' => 'Kho Tàng Sát Quỷ Đoàn • Ấn Bản NXB Kim Đồng Chính Hãng',
                'storeTitle' => 'Tủ Truyện Thanh Gươm Diệt Quỷ <br /> Chính Hãng Sẵn Kho',
                'storeDesc' => 'Đọc thử chương đặc biệt Hỏa Thần Lạc Vũ và đặt mua trọn bộ Thanh Gươm Diệt Quỷ chính hãng ngay hôm nay.',
                'contactImg1' => '/anime-lab/worlds/blade/card-1.webp',
                'contactImg2' => '/anime-lab/worlds/blade/card-2.webp',
                'contactCharImg' => '/anime-lab/worlds/blade/card-3.webp',
                'contactEyebrow' => 'Gia Nhập Sát Quỷ Đoàn',
                'contactTitle' => 'Hãy thắp sáng <br /> ngọn lửa <br /> trong tim!',
                'footerTitle' => '🔥 Thanh Gươm Diệt Quỷ — Nhà Sách Phúc Thịnh',
                'footerLeft' => '🔥 Bản quyền NXB Kim Đồng',
                'footerRight' => 'Trọn bộ 23 tập sẵn kho!',
            ],
        ];
    }

    /**
     * Phân loại nghiêm ngặt 1-1: cuốn nào thuộc đúng bộ truyện đó, tuyệt đối không pha tạp bộ khác.
     */
    public static function belongsToSeries(string $title, string $slug): bool
    {
        $hay = mb_strtolower(trim($title), 'UTF-8');
        return match ($slug) {
            'conan' => str_contains($hay, 'thám tử lừng danh conan') || str_starts_with($hay, 'conan'),
            'doraemon' => str_starts_with($hay, 'doraemon'),
            'dragon-ball' => str_starts_with($hay, 'dragon ball') || str_contains($hay, '7 viên ngọc rồng'),
            'one-piece' => str_starts_with($hay, 'one piece'),
            'naruto' => str_starts_with($hay, 'naruto'),
            'shingeki' => str_contains($hay, 'đại chiến titan') || str_contains($hay, 'attack on titan'),
            'vo-luong-khong-xu', 'jujutsu' => str_starts_with($hay, 'chú thuật hồi chiến'),
            'kiem-khi-cuc-y', 'demon-slayer' => str_starts_with($hay, 'thanh gươm diệt quỷ'),
            default => str_starts_with($hay, 'one piece'),
        };
    }

    /**
     * Sắp xếp các tập trong cùng một bộ theo đúng thứ tự Tập 0 -> Tập 1 -> Tập 2 -> ... -> Tập cuối.
     */
    public static function compareVolumes(array $a, array $b): int
    {
        $ta = mb_strtolower((string) ($a['title'] ?? ''), 'UTF-8');
        $tb = mb_strtolower((string) ($b['title'] ?? ''), 'UTF-8');

        $subRank = static function (string $t): int {
            if (str_contains($t, 'dragon ball super')) return 2;
            if (str_contains($t, 'truyện dài')) return 2;
            return 1;
        };

        $ra = $subRank($ta);
        $rb = $subRank($tb);
        if ($ra !== $rb) {
            return $ra <=> $rb;
        }

        $va = preg_match('/tập\s*(\d+)/u', $ta, $ma) ? (int) $ma[1] : 9999;
        $vb = preg_match('/tập\s*(\d+)/u', $tb, $mb) ? (int) $mb[1] : 9999;
        if ($va !== $vb) {
            return $va <=> $vb;
        }

        return strnatcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
    }

    /**
     * @return array{mangaWorldPayload:array<string,mixed>}
     */
    public static function build(Database $db, int $cartCount, string $csrf, string $slug = 'one-piece'): array
    {
        $rows = $db->run(
            "SELECT id, title, price, stock, sold_count, cover_path, catalog
             FROM books
             WHERE active = 1
               AND json_extract(catalog, '$.categoryName') = 'Manga - Comic'
             ORDER BY id ASC
             LIMIT 600"
        )->fetchAll();

        $seriesBooks = [];

        foreach ($rows as $row) {
            $title = (string) $row['title'];
            if (!self::belongsToSeries($title, $slug)) {
                continue;
            }
            $det = Catalog::details($row);
            $price = (int) ($row['price'] ?? 0);
            $orig = (int) ($det['originalPrice'] ?? 0);
            $discount = ($orig > $price && $orig > 0) ? (int) round(100 * (1 - $price / $orig)) : 0;
            $stock = (int) ($row['stock'] ?? 0);
            $sold = (int) ($row['sold_count'] ?? 0);
            $id = (string) $row['id'];

            $seriesBooks[] = [
                'id' => $id,
                'title' => $title,
                'price' => $price,
                'priceFormatted' => number_format($price, 0, ',', '.') . ' ₫',
                'originalPrice' => $orig,
                'originalFormatted' => $orig > $price ? (number_format($orig, 0, ',', '.') . ' ₫') : '',
                'discount' => $discount,
                'stock' => $stock,
                'inStock' => $stock > 0,
                'soldCount' => $sold,
                'soldFormatted' => number_format($sold, 0, ',', '.'),
                'cover' => (string) $row['cover_path'],
                'author' => (string) ($det['author'] ?? 'Shonen Jump'),
                'publisher' => (string) ($det['publisher'] ?? 'NXB Kim Đồng'),
                'url' => '/books/' . rawurlencode($id),
            ];
        }

        usort($seriesBooks, [self::class, 'compareVolumes']);

        $configs = self::seriesConfigs();
        $worldConfig = ($slug !== 'one-piece' && isset($configs[$slug])) ? $configs[$slug] : null;

        return [
            'mangaWorldPayload' => [
                'csrf' => $csrf,
                'cartCount' => $cartCount,
                'books' => $seriesBooks,
                'world' => $worldConfig,
            ],
        ];
    }
}
