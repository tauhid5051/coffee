-- Links a return to the sale it came from. Set when editing a sale lowers or removes items.
-- Returns made on the Returns screen keep sale_id NULL.
ALTER TABLE sma_returns
    ADD COLUMN sale_id INT(11) NULL DEFAULT NULL AFTER reference_no,
    ADD INDEX sale_id (sale_id);
