<?php
/**
 * The restaurant's printed menu (category => [dish, price in rupees]), in the order of the printed card.
 * Used for a fresh install and by the one-time "replace the menu" update (see jm_migrate_menu_v13 in db.php).
 * Everything here is editable in Admin > Restaurant menu: add or remove dishes, change prices, create new sections
 * (a section is simply the "Category" typed on its dishes) and reorder with "Display order".
 */
function jm_menu_card(): array {
    return [
        'Tea & Coffee' => [['Cup Tea', 20], ['Mumal Masala Special Tea', 30], ['Kulhad Tea', 10], ['Coffee', 25], ['Mumal Special Coffee', 35], ['Green Tea', 40]],
        'Breakfast' => [['Poha', 40], ['Upma', 80], ['Idli', 40], ['Aloo Paratha', 80], ['Paneer Paratha', 140], ['Mix Veg Bhajiya', 120], ['Mix Bhajiya', 150], ['Paneer Pakoda', 200]],
        'Sandwich' => [['Bread Butter', 50], ['Bread Butter Jam', 70], ['Veg Sandwich', 90], ['Veg Grilled Sandwich', 120], ['Veg Cheese Sandwich', 150], ['Veg Cheese Grilled Sandwich', 170]],
        'Chinese' => [['Chowmein', 90], ['Manchow Soup', 130], ['Hot & Sour Soup', 100], ['Paneer Chilli Dry', 210], ['Paneer Chilli Gravy', 200], ['Manchurian Dry', 200], ['Manchurian Gravy', 190], ['Veg Fried Rice', 180], ['Maggi', 40], ['Masala Maggi', 70]],
        'Rice' => [['Plain Rice', 80], ['Jeera Rice', 100], ['Veg Pulao', 140], ['Veg Biryani', 170]],
        'Papad' => [['Roasted Papad', 20], ['Masala Papad', 50], ['Plain Khichiya', 35], ['Masala Khichiya', 70]],
        'Salad' => [['Tomato Salad', 50], ['Green Salad', 70]],
        'Raita' => [['Veg Raita', 120], ['Boondi Raita', 130], ['Dahi Raita', 100], ['Dahi', 70], ['Chhach', 25]],
        'Roti' => [['Plain Roti', 12], ['Butter Roti', 15]],
        'Special' => [['Special Haldi Food', 350]],
        'Veg Stuff' => [['Veg Kolhapuri', 200], ['Mix Veg', 190], ['Veg Jaipuri', 170], ['Aloo Rasam Wala', 160], ['Aloo Matar', 190], ['Aloo Pyaz', 180], ['Lahsun Pyaz Aloo', 150], ['Chana Masala', 180], ['Sev Dahi Bhaji', 200], ['Sev Tamatar', 160], ['Dal Fry', 150], ['Dal Tadka', 170]],
        'Paneer Stuff' => [['Paneer Tikka', 280], ['Kadai Paneer', 260], ['Paneer Handi', 270], ['Shahi Paneer', 250], ['Paneer Butter Masala', 280], ['Palak Paneer', 240], ['Paneer Lajawab', 280], ['Kaju Curry', 300], ['Kaju Masala', 280]],
    ];
}
/** Inserts the whole card. Returns the number of dishes added. */
function jm_menu_insert_card(): int {
    $st = db()->prepare('INSERT INTO jm_menu (name,category,price,veg,spice,description,image,tag,available,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $i = 0;
    foreach (jm_menu_card() as $cat => $dishes) foreach ($dishes as $d) {
        $st->execute([$d[0], $cat, $d[1], 1, '', '', '', $cat === 'Special' ? 'Special' : '', 1, ++$i * 10]);
    }
    return $i;
}
