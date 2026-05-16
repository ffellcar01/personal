-- Virtual stock cache (custom module virtualstockcache)

CREATE TABLE llx_virtualstock_cache(
	entity integer NOT NULL DEFAULT 0,
	fk_product integer NOT NULL,
	param_hash varchar(32) NOT NULL,
	config_sig varchar(64) NOT NULL,
	stock_theorique double NOT NULL DEFAULT 0,
	payload longtext,
	date_cached datetime NOT NULL
) ENGINE=innodb;
