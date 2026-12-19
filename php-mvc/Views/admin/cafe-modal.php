<?php
/**
 * Admin Modal: Thêm / Sửa món Thực đơn Café Tầng 6 (#cafeModalDialog)
 */
$cafeGroupMap = is_array($cafeGroups ?? null) ? $cafeGroups : [
    'banh' => 'Bánh ngọt',
    'sinh-to' => 'Sinh tố',
    'tra-sua' => 'Trà sữa',
    'tra-trai-cay' => 'Trà trái cây',
    'cafe-nuoc' => 'Cafe & nước giải khát',
];
?>
<div class="admin-modal-overlay" id="cafeModalDialog" aria-hidden="true">
    <div class="admin-modal-box" role="dialog" aria-modal="true" aria-labelledby="cafeModalHeading" style="max-width: 720px;">
        <div class="modal-head">
            <h3 id="cafeModalHeading">Thêm món mới vào Thực đơn Café Tầng 6</h3>
            <button type="button" class="modal-btn-close" data-admin-action="close-cafe-modal" aria-label="Đóng hộp thoại">&times;</button>
        </div>

        <form action="/admin" method="post" enctype="multipart/form-data" id="mainCafeForm">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="save_cafe_item">
            <input type="hidden" name="cafe_id" id="fieldCafeId" value="">

            <div class="modal-form-grid">
                <div class="form-group-field span-2">
                    <label for="inputCafeTitle">Tên món đồ uống / bánh ngọt <span style="color: #c92127;">*</span></label>
                    <input type="text" id="inputCafeTitle" name="title" required maxlength="140" placeholder="Ví dụ: Cà Phê Muối Biển Kem Béo Xứ Huế">
                </div>

                <div class="form-group-field">
                    <label for="selectCafeGroup">Nhóm thực đơn <span style="color: #c92127;">*</span></label>
                    <select id="selectCafeGroup" name="group_key" required>
                        <?php foreach ($cafeGroupMap as $gKey => $gLabel): ?>
                            <option value="<?= $e($gKey) ?>"><?= $e($gLabel) ?> (/images/menu/<?= $e($gKey) ?>/)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-field">
                    <label for="inputCafeSlug">Slug tên file ảnh (.webp)</label>
                    <input type="text" id="inputCafeSlug" name="slug" maxlength="80" placeholder="Để trống tự tạo theo tên món (vd: tiramisu)">
                </div>

                <div class="form-group-field">
                    <label for="inputCafePrice">Giá chuẩn Size S (VNĐ) <span style="color: #c92127;">*</span></label>
                    <input type="number" id="inputCafePrice" name="price" min="1000" step="1000" required placeholder="Ví dụ: 45000">
                </div>

                <div class="form-group-field">
                    <label for="selectCafeBadge">Nhãn nổi bật &amp; Thời gian pha (phút)</label>
                    <div style="display:grid;grid-template-columns:1.25fr 0.75fr;gap:0.5rem;">
                        <select id="selectCafeBadge" name="badge" aria-label="Nhãn nổi bật">
                            <option value="">Không gắn nhãn</option>
                            <option value="Best seller">Best seller</option>
                            <option value="Mới">Mới</option>
                            <option value="Chay">Chay</option>
                        </select>
                        <input type="number" id="inputCafePrep" name="prep_minutes" min="1" max="120" value="4" aria-label="Phút chuẩn bị" title="Thời gian chuẩn bị (phút)">
                    </div>
                </div>

                <div class="form-group-field span-2">
                    <label>Chênh giá theo Size (cộng thêm vào giá gốc Size S)</label>
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.6rem;">
                        <div>
                            <span style="display:block;font-size:0.74rem;color:var(--adm-text-muted);margin-bottom:0.2rem;">Size S (VNĐ)</span>
                            <input type="number" id="inputCafeSizeS" name="size_s_delta" min="0" step="1000" value="0">
                        </div>
                        <div>
                            <span style="display:block;font-size:0.74rem;color:var(--adm-text-muted);margin-bottom:0.2rem;">Size M (+VNĐ)</span>
                            <input type="number" id="inputCafeSizeM" name="size_m_delta" min="0" step="1000" value="6000">
                        </div>
                        <div>
                            <span style="display:block;font-size:0.74rem;color:var(--adm-text-muted);margin-bottom:0.2rem;">Size L (+VNĐ)</span>
                            <input type="number" id="inputCafeSizeL" name="size_l_delta" min="0" step="1000" value="12000">
                        </div>
                    </div>
                </div>

                <div class="form-group-field span-2">
                    <label for="inputCafeToppings">Danh sách Topping tùy chọn (mỗi dòng: <code>Tên topping | Giá thêm VNĐ</code>)</label>
                    <textarea id="inputCafeToppings" name="toppings_text" rows="3" placeholder="Kem cheese muối biển | 12000&#10;Trân châu đường đen | 8000&#10;Thạch ô long | 8000"></textarea>
                </div>

                <div class="form-group-field span-2" style="display:flex;gap:1.35rem;flex-wrap:wrap;padding:0.35rem 0;">
                    <label style="display:inline-flex;align-items:center;gap:0.45rem;margin:0;cursor:pointer;">
                        <input type="checkbox" id="checkCafeSugarIce" name="has_sugar_ice" value="1" checked style="width:17px;height:17px;accent-color:#c92127;">
                        <span>Cho khách chọn mức Đường (0–100%) &amp; Đá</span>
                    </label>
                    <label style="display:inline-flex;align-items:center;gap:0.45rem;margin:0;cursor:pointer;">
                        <input type="checkbox" id="checkCafeInStock" name="in_stock" value="1" checked style="width:17px;height:17px;accent-color:#15803d;">
                        <span>Đang còn hàng phục vụ (bỏ tích để báo Hết hàng)</span>
                    </label>
                </div>

                <div class="form-group-field span-2">
                    <label for="fileCafeImageInput">Ảnh món vuông 1:1 (WebP / JPG / PNG — tự cắt tâm ≥ 800×800 WebP)</label>
                    <div style="display: flex; gap: 0.9rem; align-items: center; background: var(--adm-surface-subtle); padding: 0.75rem; border-radius: 8px; border: 1px dashed var(--adm-border);">
                        <img id="imgPreviewCafe" src="/images/menu/placeholder-cafe.svg" alt="Xem trước ảnh món" width="62" height="62" style="width: 62px; height: 62px; object-fit: cover; border-radius: 8px; border: 1px solid var(--adm-border); background: #fbf3e8;">
                        <div style="flex: 1; min-width: 0;">
                            <input type="file" id="fileCafeImageInput" name="cafe_image" accept="image/webp,image/jpeg,image/png">
                            <div id="cafeImageTargetHint" style="font-size: 0.75rem; color: var(--adm-text-muted); margin-top: 0.3rem;">
                                Để trống nếu chưa có ảnh — giao diện sẽ hiện khung kem SVG “Đang cập nhật ảnh” trung thực, không gắn ảnh giả.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group-field span-2">
                    <label for="inputCafeShortDesc">Mô tả hương vị ngắn <span style="color: #c92127;">*</span></label>
                    <textarea id="inputCafeShortDesc" name="short_desc" rows="2" required maxlength="360" placeholder="Ví dụ: Espresso đậm vị hòa quyện lớp kem mặn béo mịn chuẩn vị cố đô..."></textarea>
                </div>

                <div class="form-group-field span-2">
                    <label for="inputCafeIngredients">Thành phần nguyên liệu</label>
                    <input type="text" id="inputCafeIngredients" name="ingredients" maxlength="360" placeholder="Ví dụ: Hạt Arabica Cầu Đất, kem tươi whipping, muối hồng Himalaya">
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn-modal-cancel" data-admin-action="close-cafe-modal">Hủy</button>
                <button type="submit" class="btn-topbar-action">Lưu vào Thực đơn 6F</button>
            </div>
        </form>
    </div>
</div>

<form id="deleteCafeItemForm" action="/admin" method="post" style="display: none;">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="action" value="delete_cafe_item">
    <input type="hidden" name="cafe_id" id="deleteCafeIdInput" value="">
</form>
