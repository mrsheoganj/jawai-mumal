<?php
/**
 * The five room types with their real photos (assets/images/rooms/) and what each rate includes.
 * Used on a fresh install and by the one-time update in db.php (jm_migrate_rooms_v15).
 * Everything here can be changed afterwards in Admin > Rooms (names, rates, photos, inclusions, order).
 */
function jm_room_defs(): array {
    $am = "Air conditioning\nWi-Fi\nWall-mounted TV\nElectric kettle\nAttached bathroom with shower\nHot water (geyser)\nWash basin with mirror\nWork table and chairs\nBlackout window blinds\nBedside tables";
    $d = 'A clean, comfortable double room with a dark-wood bed, soft linen, a wall-mounted TV, a work table with chairs and an attached bathroom with hot water.';
    $table = [
        // slug, name, category, tagline, rate, number of photos, description, included in the rate
        ['premium-room', 'Premium Room', 'Premium', 'Simple, clean and great value', 2500, 7, $d . ' Our starting rate; rates vary with the season and we confirm the exact rate for your dates on WhatsApp.', ''],
        ['deluxe-room', 'Deluxe Room', 'Deluxe', 'Comfortable, bright and made for easy stays', 3000, 7, $d, ''],
        ['super-deluxe-room', 'Super Deluxe Room', 'Super Deluxe', 'Stay with tea and breakfast included', 3500, 7, $d . ' Tea and breakfast are included in the rate.', "Tea\nBreakfast"],
        ['executive-room', 'Executive Room', 'Executive', 'Breakfast and dinner included', 4000, 7, $d . ' Tea, breakfast and dinner are included in the rate.', "Tea\nBreakfast\nDinner"],
        ['signature-room', 'Signature Room', 'Signature', 'Meals, tea and water included', 5500, 8, $d . ' A water bottle, tea, breakfast and dinner are included in the rate.', "Water bottle\nTea\nBreakfast\nDinner"],
    ];
    $out = [];
    foreach ($table as $i => [$slug, $name, $cat, $tag, $price, $count, $desc, $inc]) {
        $gal = []; for ($k = 2; $k <= $count; $k++) $gal[] = "assets/images/rooms/$slug-$k.jpg";
        $out[] = ['slug' => $slug, 'name' => $name, 'category' => $cat, 'tagline' => $tag, 'price' => $price, 'size' => '', 'capacity' => '', 'beds' => 'Double bed', 'view_type' => '',
                  'image' => "assets/images/rooms/$slug-1.jpg", 'gallery' => implode("\n", $gal), 'description' => $desc, 'amenities' => $am, 'inclusions' => $inc, 'sort_order' => $i + 1];
    }
    return $out;
}
/** Inserts or updates the five rooms (matched by slug) and hides any other room. */
function jm_rooms_apply(): void {
    $keep = [];
    foreach (jm_room_defs() as $r) {
        $keep[] = $r['slug'];
        $ex = row('SELECT id FROM jm_rooms WHERE slug = ?', [$r['slug']]);
        $vals = [$r['name'], $r['category'], $r['tagline'], $r['price'], $r['size'], $r['capacity'], $r['beds'], $r['view_type'], $r['image'], $r['gallery'], $r['description'], $r['amenities'], $r['inclusions'], 'active', 1, $r['sort_order']];
        if ($ex) {
            q('UPDATE jm_rooms SET name=?, category=?, tagline=?, price=?, size=?, capacity=?, beds=?, view_type=?, image=?, gallery=?, description=?, amenities=?, inclusions=?, status=?, featured=?, sort_order=? WHERE id=?', array_merge($vals, [(int)$ex['id']]));
        } else {
            q('INSERT INTO jm_rooms (name,category,tagline,price,size,capacity,beds,view_type,image,gallery,description,amenities,inclusions,status,featured,sort_order,slug,inventory) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [$r['slug'], 2]));
        }
    }
    $in = implode(',', array_fill(0, count($keep), '?'));
    q("UPDATE jm_rooms SET status = 'hidden', featured = 0 WHERE slug NOT IN ($in)", $keep);
    // gallery page: real room photos instead of the placeholder ones
    q("DELETE FROM jm_gallery WHERE category = 'Rooms'");
    $st = db()->prepare('INSERT INTO jm_gallery (title,category,image,sort_order) VALUES (?,?,?,?)');
    $n = (int)val('SELECT COALESCE(MAX(sort_order),0) FROM jm_gallery');
    foreach (jm_room_defs() as $r) {
        $st->execute([$r['name'], 'Rooms', $r['image'], ++$n]);
        $g = lines($r['gallery']);
        if (count($g) >= 6) $st->execute([$r['name'] . ', bathroom', 'Rooms', $g[count($g) - 1], ++$n]);
    }
}
