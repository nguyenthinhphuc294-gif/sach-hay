<?php
$payloadJson = json_encode(
    $mangaWorldPayload ?? ['csrf' => $csrf ?? '', 'cartCount' => $cartCount ?? 0, 'books' => []],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
$hudJson = json_encode(
    $animeHudPayload ?? null,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div id="root"></div>
<script id="sachhay-manga-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $payloadJson ?></script>
<?php if (!empty($animeHudPayload)): ?>
<script id="sachhay-anime-hud-data" type="application/json" nonce="<?= $e($cspNonce ?? '') ?>"><?= $hudJson ?></script>
<?php endif; ?>
