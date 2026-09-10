<?php
declare(strict_types=1);

// Explicit test fixtures. Production initialization never loads this file.
function load_checkout_fixtures(PDO $db): void {
    $products = [
      ['Ceramic Coffee Mug','MUG-001','Drinkware',1200,48,10,'Studio Supply',1,'mug'],
      ['Basic T-Shirt','TSH-001','Apparel',2400,32,10,'Everyday Goods',1,'shirt'],
      ['Water Bottle','BOT-001','Drinkware',1850,8,10,'AquaPure',1,'bottle'],
      ['Notebook','NOT-001','Stationery',800,120,15,'Paper & Co.',1,'notebook'],
      ['Desk Plant','PLT-001','Home & Office',1600,0,5,'Greenhouse',0,'plant'],
      ['Americano (Regular)','COF-001','Coffee & Food',450,64,15,'BrewCo Supplies',1,'coffee'],
      ['Chicken Sandwich','SND-001','Coffee & Food',800,18,5,'Fresh Farms',1,'sandwich'],
      ['Caesar Salad','SAL-001','Coffee & Food',750,12,5,'Fresh Farms',1,'salad'],
      ['Bottled Water (500ml)','WAT-001','Coffee & Food',200,120,30,'AquaPure',1,'water'],
      ['Dark Chocolate Bar','CHO-001','Coffee & Food',350,0,15,'SweetGoods Co.',1,'chocolate'],
      ['Whole Milk (1L)','MLK-001','Coffee & Food',400,6,10,'Fresh Farms',1,'milk'],
      ['Arabica Coffee Beans (1kg)','BEA-001','Coffee & Food',2200,48,20,'BrewCo Supplies',1,'beans']
    ];
    $q=$db->prepare('INSERT INTO products(name,sku,category,price,stock,reorder_level,supplier,active,image) VALUES(?,?,?,?,?,?,?,?,?)');
    foreach($products as $product) $q->execute($product);
    $settings=json_decode($db->query('SELECT value FROM settings WHERE id=1')->fetchColumn(),true);
    $settings['tax_rate']=8;
    $db->prepare('UPDATE settings SET value=? WHERE id=1')->execute([json_encode($settings)]);
}
