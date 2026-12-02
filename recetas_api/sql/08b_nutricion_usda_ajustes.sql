-- Ajustes de nombres en inglés que USDA no encontraba bien (revisados a mano).
-- Ejecutar después de 08_nutricion_usda.sql y antes de 09_cargar_nutricion_usda.php --todo
SET NAMES utf8mb4;

UPDATE ingrediente SET nombre_usda = 'Beans, pinto, mature seeds, raw (Includes foods for USDA''s Food Distribution Program)'
 WHERE nombre IN ('Frijol pinto', 'Frijol bayo');
UPDATE ingrediente SET nombre_usda = 'Cheese, cheddar, sharp, sliced' WHERE nombre = 'Queso cheddar';
UPDATE ingrediente SET nombre_usda = 'Sausage, pork, chorizo, link or ground, raw' WHERE nombre = 'Chorizo';
UPDATE ingrediente SET nombre_usda = 'Frankfurter, meat' WHERE nombre = 'Salchicha';
UPDATE ingrediente SET nombre_usda = 'Beef, chuck for stew, separable lean and fat, all grades, raw' WHERE nombre = 'Carne para guisar';
UPDATE ingrediente SET nombre_usda = 'Raisins, dark, seedless (Includes foods for USDA''s Food Distribution Program)' WHERE nombre = 'Pasas';
UPDATE ingrediente SET nombre_usda = 'Milk, canned, evaporated, with added vitamin D and without added vitamin A' WHERE nombre = 'Leche evaporada';
UPDATE ingrediente SET nombre_usda = 'Olives, ripe, canned (small-extra large)' WHERE nombre = 'Aceitunas';
