<?php
require __DIR__ . '/_init.php'; require __DIR__ . '/_crud.php';
admin_crud([
  'table' => 'jm_safaris', 'active' => 'safaris', 'title' => 'Safari packages', 'singular' => 'safari', 'slug' => 'title', 'thumb' => 'image', 'order' => 'sort_order, id',
  'required' => 'title',
  'fields' => [
    'title' => ['Safari name', 'text', '', null, 6], 'badge' => ['Badge', 'text', 'e.g. Most popular (optional)', null, 3], 'status' => ['Visibility', 'select', '', ['active' => 'Visible', 'hidden' => 'Hidden'], 3],
    'duration' => ['Duration', 'text', 'e.g. 3 hours', null, 3], 'timing' => ['Timing', 'text', 'e.g. 5:30 AM – 8:30 AM', null, 3],
    'vehicle' => ['Vehicle', 'text', '', null, 4], 'difficulty' => ['Difficulty', 'text', 'Easy / Moderate', null, 4], 'sort_order' => ['Display order', 'number', '', null, 4],
    'price_old' => ['Normal price (₹)', 'text', 'Shown struck through when an offer price is set. Leave empty to hide.', null, 3, ['max' => 12]],
    'price_now' => ['Offer / selling price (₹)', 'text', 'The price guests pay. Leave both prices empty to show no price.', null, 3, ['max' => 12]],
    'price_prefix' => ['Word before the price', 'text', 'e.g. from (optional)', null, 3, ['max' => 20]], 'price_suffix' => ['Word after the price', 'text', 'e.g. onwards or per jeep (optional)', null, 3, ['max' => 20]],
    'offer_tag' => ['Offer tag', 'text', 'e.g. Christmas & New Year offer. Empty = no tag.', null, 6, ['max' => 60]], 'price_note' => ['Small note under the price', 'text', 'e.g. Private jeep, up to 6 guests (optional)', null, 6, ['max' => 100]],
    'description' => ['Description', 'textarea'], 'highlights' => ['Highlights (one per line)', 'textarea'], 'image' => ['Photo', 'image'],
  ],
  'rules' => function (array $v) {
      $e = []; $o = trim((string)($v['price_old'] ?? '')); $n = trim((string)($v['price_now'] ?? ''));
      foreach (['price_old' => 'Normal price', 'price_now' => 'Offer price'] as $k => $l) { $x = trim((string)($v[$k] ?? '')); if ($x !== '' && (!preg_match('/^[₹\\s]*\\d[\\d,\\s]*$/u', $x) || price_val($x) < 1 || price_val($x) > 1000000)) $e[] = $l . ' must be a number between 1 and 1,000,000, for example 5000.'; }
      if ($o !== '' && $n !== '' && price_val($n) >= price_val($o)) $e[] = 'The offer price should be lower than the normal price (or clear one of them).';
      return $e; },
  'defaults' => ['status' => 'active', 'sort_order' => 10],
  'list' => [['Safari', fn($r) => '<strong>' . e($r['title']) . '</strong><br><span class="muted">' . e($r['timing']) . '</span>'], ['Price', fn($r) => safari_price_html($r) ?: '<span class="muted">hidden</span>'], ['Status', fn($r) => $r['status'] === 'active' ? pill_status('Confirmed') : pill_status('hidden')]],
]);
