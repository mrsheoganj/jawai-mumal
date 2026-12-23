<?php
require_once __DIR__ . '/includes/db.php';
$r = row("SELECT * FROM jm_rooms WHERE slug = ? AND status='active'", [$_GET['slug'] ?? '']);
if (!$r && in_array($_GET['slug'] ?? '', ['standard-room', 'deluxe-room', 'heritage-suite', 'granite-hill-room', 'family-room', 'terrace-suite'], true)) redirect(url('room?slug=premium-room'));
if (!$r) { http_response_code(404); $pageTitle = 'Room not found'; $active = 'stay'; $bodyClass = 'nav-solid'; include __DIR__ . '/includes/header.php'; echo '<section class="sec" style="padding-top:10rem;text-align:center"><div class="wrap"><h1>Room not found</h1><p><a class="btn btn--dark" href="' . url('rooms.php') . '">See all rooms</a></p></div></section>'; include __DIR__ . '/includes/footer.php'; exit; }
$seo = ['title' => seo_clip($r['name'] . ' in Bera, Jawai | ' . setting('site_name'), 62), 'desc' => seo_clip($r['tagline'] . ', ' . $r['description'], 160), 'image' => $r['image'],
        'canonical' => seo_abs('room?slug=' . $r['slug']), 'keywords' => $r['name'] . ', ' . $r['name'] . ' Jawai, hotel room Bera, ' . ($r['category'] ?? ''), 'alt' => $r['name']];
seo_ld(seo_breadcrumb_ld([['Rooms', 'rooms'], [$r['name'], 'room?slug=' . $r['slug']]]));
seo_ld(['@context' => 'https://schema.org', '@type' => 'HotelRoom', 'name' => $r['name'], 'description' => seo_clip((string)$r['description'], 300), 'image' => seo_img_abs($r['image']),
  'url' => seo_abs('room?slug=' . $r['slug']), 'containedInPlace' => ['@id' => seo_abs('#hotel')],
  'occupancy' => ['@type' => 'QuantitativeValue', 'value' => (int)preg_replace('/\D.*/', '', (string)$r['capacity']) ?: 2],
  'offers' => ['@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => (string)(int)$r['price'], 'availability' => 'https://schema.org/InStock', 'url' => seo_abs('room?slug=' . $r['slug'])]]);
$ogImage = $r['image']; $active = 'stay'; $bookRoom = (int)$r['id']; $bookTab = 'stay';
$imgs = array_values(array_filter(array_merge([$r['image']], lines((string)$r['gallery']))));
$others = rows("SELECT * FROM jm_rooms WHERE status='active' AND id<>? ORDER BY sort_order LIMIT 3", [$r['id']]);
include __DIR__ . '/includes/header.php';
page_head(t('room.head.eyebrow', 'Stay'), $r['name'], $r['tagline'], $r['image']);
?>
<section class="sec">
  <div class="wrap split">
    <div class="rv">
      <div class="rgal">
        <?php foreach ($imgs as $k => $im): ?><a class="rgal__i<?= $k === 0 ? ' rgal__i--main' : '' ?>" href="<?= e(img($im)) ?>" data-title="<?= e($r['name']) ?> (<?= $k + 1 ?>/<?= count($imgs) ?>)"><img src="<?= e(img($im)) ?>" alt="<?= e($r['name']) ?> photo <?= $k + 1 ?>" <?= $k === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>></a><?php endforeach; ?>
      </div>
    </div>
    <div class="rv d1">
      <span class="eyebrow eyebrow--dark"><?= e($r['category']) ?></span>
      <h2><?= e($r['name']) ?></h2>
      <p><?= e($r['description']) ?></p>
      <ul class="meta" style="font-size:1rem"><?= room_meta_li($r, 18) ?></ul>
      <?php if (lines((string)$r['inclusions'])): ?><div class="rinc-box"><h3><?= et('room.incl.title', 'Included in your rate') ?></h3><ul class="checks" style="color:var(--ink-2)"><?php foreach (lines((string)$r['inclusions']) as $inc): ?><li><span style="color:var(--gold-d)"><?= icon('check', 16) ?></span><?= e($inc) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <h3 style="margin-top:1.5rem"><?= et('room.inroom', 'In the room') ?></h3>
      <ul class="checks" style="color:var(--ink-2)"><?php foreach (lines($r['amenities']) as $a): ?><li><span style="color:var(--gold-d)"><?= icon(amenity_icon($a), 16) ?></span><?= e($a) ?></li><?php endforeach; ?></ul>
      <div class="price" style="margin:1.2rem 0"><small><?= et('room.from', 'from') ?></small><?= money($r['price']) ?> <span>/ <?= et('room.night', 'night') ?> + <?= e(rtrim(rtrim(number_format(gst_rate((int)$r['price']), 1), '0'), '.')) ?>% GST</span></div>
      <p class="muted" style="margin:-.6rem 0 1rem;font-size:.92rem"><?= et('room.season', 'Starting rate. It varies with the season, and we confirm the exact rate for your dates on WhatsApp.') ?></p>
      <p class="demo-note"><?= icon('clock', 16) ?> Check-in <?= e(setting('checkin_time')) ?> · Check-out <?= e(setting('checkout_time')) ?></p>
    </div>
  </div>
</section>
<section class="sec sec--sand" id="book" style="padding-top:3rem">
  <div class="wrap"><div class="sechead" style="margin-bottom:1.5rem"><h2><?= et('room.request', 'Request this room') ?></h2></div><?php include __DIR__ . '/includes/booking_panel.php'; ?></div>
</section>
<?php if ($others): ?>
<section class="sec"><div class="wrap"><div class="sechead"><h2><?= et('room.others', 'Other rooms') ?></h2></div><div class="grid">
  <?php foreach ($others as $o): ?><article class="card"><a class="card__img" href="<?= url('room.php?slug=' . urlencode($o['slug'])) ?>"><img src="<?= e(img($o['image'])) ?>" alt="<?= e($o['name']) ?>" loading="lazy"></a><div class="card__body"><h3><?= e($o['name']) ?></h3><div class="card__foot"><div class="price"><small><?= et('room.from', 'from') ?></small><?= money($o['price']) ?></div><a class="btn btn--line btn--sm" href="<?= url('room.php?slug=' . urlencode($o['slug'])) ?>">Details</a></div></div></article><?php endforeach; ?>
</div></div></section>
<?php endif; ?>
<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Image viewer"><button class="lb__x" aria-label="Close"><?= icon('x', 22) ?></button><button class="lb__p" aria-label="Previous"><?= icon('chevron-left', 22) ?></button><img alt=""><button class="lb__n" aria-label="Next"><?= icon('chevron-right', 22) ?></button><p></p></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
