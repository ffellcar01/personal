ALTER TABLE llx_virtualstock_cache ADD PRIMARY KEY (entity, fk_product, param_hash, config_sig);
ALTER TABLE llx_virtualstock_cache ADD INDEX idx_virtualstock_cache_date_cached (date_cached);
