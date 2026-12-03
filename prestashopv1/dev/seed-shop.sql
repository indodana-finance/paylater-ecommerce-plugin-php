-- Dev shop data for Indodana checkout tests. Safe to re-run; make prestashopv1-seed runs it.
-- Indodana PayLater only accepts totals from IDR 10,000 to IDR 25,000,000, and the demo products
-- cost a few IDR, so the first demo product costs IDR 150,000.
UPDATE ps_product SET price = 150000 WHERE id_product = 1;
UPDATE ps_product_shop SET price = 150000 WHERE id_product = 1;

-- The demo carrier "My carrier" (id 2) does not deliver to Indonesia's zone (Asia, id 3).
-- Let it deliver there for IDR 10,000.
INSERT IGNORE INTO ps_carrier_zone (id_carrier, id_zone) VALUES (2, 3);
DELETE FROM ps_delivery WHERE id_carrier = 2 AND id_zone = 3;
INSERT INTO ps_delivery (id_shop, id_shop_group, id_carrier, id_range_price, id_range_weight, id_zone, price)
  SELECT NULL, NULL, 2, id_range_price, id_range_weight, 3, 10000 FROM ps_delivery WHERE id_carrier = 2 AND id_zone = 1;
