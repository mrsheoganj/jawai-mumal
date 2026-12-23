<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Restaurant & Café, Pure Vegetarian Food in Bera'; $pageDesc = 'Pure vegetarian restaurant and café at Jawai Mumal, Bera: tea and coffee, breakfast, sandwiches, Chinese, rice, rotis, paneer and vegetable curries. Party bookings available.';
$active = 'dining'; $bookTab = 'dine';
$items = rows("SELECT * FROM jm_menu WHERE available=1 ORDER BY sort_order, id");
$cats = array_values(array_unique(array_column($items, 'category')));
seo_ld(seo_breadcrumb_ld([['Restaurant', 'restaurant']]));
seo_ld(seo_restaurant_ld());
include __DIR__ . '/includes/header.php';
page_head(t('restaurant.head.eyebrow', 'Dining'), t('restaurant.head.title', 'Restaurant & Café'), t('restaurant.head.sub', '100% vegetarian. Fresh breakfast, curries, Chinese and an all-day tea and coffee café.'), im('restaurant.head.img', 'assets/images/food-bajra-dal.jpg'));
?>
<section class="sec">
  <div class="wrap">
    <div class="split" style="margin-bottom:4.5rem">
      <div class="rv"><span class="eyebrow eyebrow--dark"><?= et('restaurant.intro.eyebrow', 'Our kitchen') ?></span><h2><?= et('restaurant.intro.title', 'Fresh vegetarian food in Bera') ?></h2>
        <p><?= et('restaurant.intro.p1', 'After a dawn safari or a long drive, our kitchen keeps it simple and generous: hot tea and coffee, a proper breakfast, sandwiches and snacks, Chinese favourites, rice, fresh rotis and a wide range of vegetable and paneer curries, all cooked fresh to order.') ?></p>
        <p><?= et('restaurant.intro.p2', 'The whole kitchen is 100% vegetarian, and Jain preparations are available on request. Ask the team about our Special Haldi Food, and talk to us on WhatsApp for group meals and party menus.') ?></p>
        <ul class="checks" style="color:var(--ink-2)"><li><?= icon('check', 16) ?><?= et('restaurant.intro.c1', '100% pure vegetarian') ?></li><li><?= icon('check', 16) ?><?= et('restaurant.intro.c2', 'Jain options on request') ?></li><li><?= icon('check', 16) ?><?= et('restaurant.intro.c3', 'Tea, coffee & breakfast') ?></li><li><?= icon('check', 16) ?><?= et('restaurant.intro.c4', 'Group, party & catering menus') ?></li></ul>
        <div class="hero__cta"><a class="btn btn--gold" href="#book"><?= et('restaurant.intro.b1', 'Reserve a table') ?></a><a class="btn btn--line" href="<?= url('book.php?type=event') ?>"><?= et('restaurant.intro.b2', 'Plan a party') ?></a></div></div>
      <div class="duo rv d1"><figure class="frame"><img src="<?= imgu('restaurant.intro.img1', 'assets/images/food-dal-baati-churma.jpg') ?>" alt="Vegetarian food at Jawai Mumal restaurant, Bera" loading="lazy"></figure><figure class="frame"><img src="<?= imgu('restaurant.intro.img2', 'assets/images/food-kachori.jpg') ?>" alt="" loading="lazy"></figure></div>
    </div>

    <div class="sechead"><span class="eyebrow eyebrow--dark"><?= et('restaurant.village.eyebrow', 'From our kitchen') ?></span><h2><?= et('restaurant.village.title', 'Four things to try') ?></h2></div>
    <div class="fac" style="margin-bottom:4.5rem">
      <div class="fac__item rv"><span class="fac__ic"><?= icon('flame', 24) ?></span><div><h3><?= et('restaurant.v1.title', 'Masala tea & kulhad tea') ?></h3><p><?= et('restaurant.v1.text', 'Our house special masala tea, and chai in a clay kulhad, the best way to warm up after a dawn drive.') ?></p></div></div>
      <div class="fac__item rv d1"><span class="fac__ic"><?= icon('leaf', 24) ?></span><div><h3><?= et('restaurant.v2.title', 'Special Haldi Food') ?></h3><p><?= et('restaurant.v2.text', 'A house special from our kitchen. Ask the team what is served today.') ?></p></div></div>
      <div class="fac__item rv d2"><span class="fac__ic"><?= icon('utensils', 24) ?></span><div><h3><?= et('restaurant.v3.title', 'Paneer favourites') ?></h3><p><?= et('restaurant.v3.text', 'Shahi paneer, paneer butter masala, kadai paneer, paneer handi and more, with fresh roti or rice.') ?></p></div></div>
      <div class="fac__item rv"><span class="fac__ic"><?= icon('coffee', 24) ?></span><div><h3><?= et('restaurant.v4.title', 'Breakfast') ?></h3><p><?= et('restaurant.v4.text', 'Poha, upma, idli and stuffed parathas to start the day after a safari.') ?></p></div></div>
    </div>

    <div class="sechead"><span class="eyebrow eyebrow--dark"><?= et('restaurant.menu.eyebrow', 'Menu') ?></span><h2><?= et('restaurant.menu.title', 'What we cook') ?></h2><p><span class="vd" style="vertical-align:-2px"></span> <?= et('restaurant.menu.legend', 'Pure vegetarian kitchen · Prices in rupees, taxes extra') ?></p></div>
    <div class="chips" data-filter-group=".dish[data-cat]">
      <button class="chip" data-filter="all" aria-pressed="true"><?= et('restaurant.menu.all', 'All') ?></button>
      <?php foreach ($cats as $c): ?><button class="chip" data-filter="<?= e($c) ?>" aria-pressed="false"><?= e($c) ?></button><?php endforeach; ?>
    </div>
    <div class="menu">
      <?php foreach ($items as $m): ?>
        <div class="dish" data-cat="<?= e($m['category']) ?>">
          <h3><span class="vd <?= $m['veg'] ? '' : 'vd--nv' ?>" title="<?= $m['veg'] ? 'Vegetarian' : 'Non-vegetarian' ?>"></span><?= e($m['name']) ?><?php if ($m['tag']): ?> <span class="pill"><?= e($m['tag']) ?></span><?php endif; ?></h3>
          <span class="price"><?= money($m['price']) ?></span>
          <?php if (trim((string)$m['description']) !== '' || $m['spice']): ?><p><?= e($m['description']) ?><?= $m['spice'] ? ($m['description'] ? ' · ' : '') . '<em>' . e($m['spice']) . '</em>' : '' ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="sec sec--sand" id="book" style="padding-top:3rem"><div class="wrap"><div class="sechead" style="margin-bottom:1.5rem"><h2><?= et('restaurant.book.title', 'Reserve a table') ?></h2></div><?php include __DIR__ . '/includes/booking_panel.php'; ?></div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
