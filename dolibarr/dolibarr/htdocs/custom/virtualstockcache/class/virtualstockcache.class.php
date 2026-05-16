<?php
/* Copyright (C) 2026
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * DB cache for Product::load_virtual_stock() (stats + stock_theorique after hooks).
 *
 * Limitations (v1):
 * - Disabled when STOCK_ALLOW_VIRTUAL_STOCK_PER_WAREHOUSE is on.
 * - Cache hit skips hook loadvirtualstock (uncommon); disable module if you rely on that hook.
 *
 * Stock tab (product/stock/product.php): extra stats for the virtual-stock tooltip plus
 * MAX(stock_mouvement) are cached in the same table with a different param_hash.
 */
class VirtualStockCache
{
	/** @var string Cache row key for product/stock/product.php secondary loads */
	public const STOCK_TAB_PARAM_HASH = 'stock_product_php_tab_v1';

	protected static $statKeys = array(
		'stats_commande',
		'stats_expedition',
		'stats_commande_fournisseur',
		'stats_reception',
		'stats_mrptoproduce',
		'stats_mrptoconsume',
	);

	/**
	 * @param DoliDB    $db	 Database
	 * @param Product   $product Product instance (id set)
	 * @param mixed     $includedraftpoforvirtual Same as load_virtual_stock
	 * @param mixed     $dateofvirtualstock       Same as load_virtual_stock
	 * @return bool True if cache was applied (caller should return early).
	 */
	public static function tryHit($db, $product, $includedraftpoforvirtual, $dateofvirtualstock)
	{
		global $conf;

		if (!self::isActive() || !self::isContextCacheable($includedraftpoforvirtual, $dateofvirtualstock)) {
			return false;
		}
		if (empty($product->id)) {
			return false;
		}

		$ttl = getDolGlobalInt('VIRTUALSTOCKCACHE_TTL_SECONDS', 300);
		if ($ttl <= 0) {
			return false;
		}

		$paramHash = self::paramHash($includedraftpoforvirtual, $dateofvirtualstock);
		$configSig = self::configSignature();
		$entity = (int) $conf->entity;
		$fkProduct = (int) $product->id;

		$sql = "SELECT stock_theorique, payload, date_cached FROM ".$db->prefix()."virtualstock_cache";
		$sql .= " WHERE entity = ".$entity;
		$sql .= " AND fk_product = ".$fkProduct;
		$sql .= " AND param_hash = '".$db->escape($paramHash)."'";
		$sql .= " AND config_sig = '".$db->escape($configSig)."'";

		$resql = $db->query($sql);
		if (!$resql) {
			return false;
		}
		$obj = $db->fetch_object($resql);
		$db->free($resql);
		if (!$obj || empty($obj->date_cached)) {
			return false;
		}

		$cachedTs = strtotime($obj->date_cached);
		if ($cachedTs === false || (time() - $cachedTs) > $ttl) {
			return false;
		}

		$payload = json_decode($obj->payload ?? '', true);
		if (!is_array($payload)) {
			return false;
		}

		foreach (self::$statKeys as $key) {
			if (isset($payload[$key]) && is_array($payload[$key])) {
				$product->$key = $payload[$key];
			}
		}

		$product->stock_theorique = (float) $obj->stock_theorique;
		return true;
	}

	/**
	 * Store snapshot after hooks; stock_theorique on $product must already reflect hooks.
	 *
	 * @param DoliDB  $db
	 * @param Product $product
	 * @param mixed   $includedraftpoforvirtual
	 * @param mixed   $dateofvirtualstock
	 * @return void
	 */
	public static function persist($db, $product, $includedraftpoforvirtual, $dateofvirtualstock)
	{
		global $conf;

		if (!self::isActive() || !self::isContextCacheable($includedraftpoforvirtual, $dateofvirtualstock)) {
			return;
		}
		if (empty($product->id)) {
			return;
		}

		$ttl = getDolGlobalInt('VIRTUALSTOCKCACHE_TTL_SECONDS', 300);
		if ($ttl <= 0) {
			return;
		}

		$payload = array();
		foreach (self::$statKeys as $key) {
			if (isset($product->$key) && is_array($product->$key)) {
				$payload[$key] = $product->$key;
			} else {
				$payload[$key] = array();
			}
		}

		$payloadJson = json_encode($payload);
		if ($payloadJson === false) {
			return;
		}

		$paramHash = self::paramHash($includedraftpoforvirtual, $dateofvirtualstock);
		$configSig = self::configSignature();
		$entity = (int) $conf->entity;
		$fkProduct = (int) $product->id;
		$stockTheorique = (float) $product->stock_theorique;
		$nowquoted = "'".$db->escape($db->idate(dol_now()))."'";

		$sql = "INSERT INTO ".$db->prefix()."virtualstock_cache (entity, fk_product, param_hash, config_sig, stock_theorique, payload, date_cached)";
		$sql .= " VALUES (".$entity.", ".$fkProduct.", '".$db->escape($paramHash)."', '".$db->escape($configSig)."', ".((float) $stockTheorique).", '".$db->escape($payloadJson)."', ".$nowquoted.")";
		$sql .= " ON DUPLICATE KEY UPDATE stock_theorique = ".((float) $stockTheorique).", payload = '".$db->escape($payloadJson)."', date_cached = ".$nowquoted;

		$db->query($sql);
	}

	/**
	 * @param DoliDB $db
	 * @param int    $entity 0 = all entities (superadmin maintenance)
	 * @return int Rows deleted
	 */
	public static function purgeAll($db, $entity = null)
	{
		global $conf;

		$sql = "DELETE FROM ".$db->prefix()."virtualstock_cache";
		if ($entity !== null) {
			$sql .= " WHERE entity = ".((int) $entity);
		} elseif (isset($conf->entity)) {
			$sql .= " WHERE entity = ".((int) $conf->entity);
		}
		$resql = $db->query($sql);
		if (!$resql) {
			return -1;
		}
		return $db->affected_rows($resql);
	}

	/**
	 * Purge cache rows for one product.
	 *
	 * @param DoliDB $db
	 * @param int    $fk_product
	 * @return void
	 */
	public static function purgeProduct($db, $fk_product)
	{
		global $conf;

		$sql = "DELETE FROM ".$db->prefix()."virtualstock_cache WHERE entity = ".((int) $conf->entity)." AND fk_product = ".((int) $fk_product);
		$db->query($sql);
	}

	/**
	 * @return bool
	 */
	public static function isActive()
	{
		if (!isModEnabled('virtualstockcache')) {
			return false;
		}
		if (getDolGlobalInt('VIRTUALSTOCKCACHE_DISABLED')) {
			return false;
		}
		return true;
	}

	/**
	 * @param mixed $includedraftpoforvirtual
	 * @param mixed $dateofvirtualstock
	 * @return bool
	 */
	public static function isContextCacheable($includedraftpoforvirtual, $dateofvirtualstock)
	{
		if (getDolGlobalString('STOCK_ALLOW_VIRTUAL_STOCK_PER_WAREHOUSE')) {
			return false;
		}
		return true;
	}

	/**
	 * @param mixed $includedraftpoforvirtual
	 * @param mixed $dateofvirtualstock
	 * @return string
	 */
	public static function paramHash($includedraftpoforvirtual, $dateofvirtualstock)
	{
		$pair = array(
			'inc' => $includedraftpoforvirtual,
			'dt' => $dateofvirtualstock,
		);
		return md5((string) json_encode($pair));
	}

	/**
	 * Invalidate cache when stock rules or relevant modules change.
	 *
	 * @return string
	 */
	public static function configSignature()
	{
		$parts = array(
			isModEnabled('order') ? '1' : '0',
			isModEnabled('shipping') ? '1' : '0',
			isModEnabled('supplier_order') ? '1' : '0',
			isModEnabled('supplier_invoice') ? '1' : '0',
			isModEnabled('mrp') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_SHIPMENT') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_SHIPMENT_CLOSE') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_VALIDATE_ORDER') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_VALIDATE_ORDER_INCLUDE_DRAFT') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_BILL') ? '1' : '0',
			getDolGlobalString('STOCK_DO_WE_BILL_ORDER_OR_SHIPMENTECEPTION_FOR_VIRTUALSTOCK', 'order'),
			getDolGlobalString('STOCK_CALCULATE_ON_RECEPTION') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_RECEPTION_CLOSE') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_SUPPLIER_DISPATCH_ORDER') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_SUPPLIER_VALIDATE_ORDER') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_SUPPLIER_VALIDATE_ORDER_INCLUDE_DRAFT') ? '1' : '0',
			getDolGlobalString('STOCK_CALCULATE_ON_SUPPLIER_BILL') ? '1' : '0',
			getDolGlobalString('SUPPLIER_ORDER_STATUS_FOR_VIRTUAL_STOCK', '3,4'),
		);
		return md5(implode('|', $parts));
	}

	/**
	 * Try to reuse cached tooltip stats + last movement for product/stock/product.php.
	 *
	 * @param DoliDB  $db
	 * @param Product $product
	 * @return array<string,mixed>|null Payload array or null if miss/expired/disabled
	 */
	public static function tryHitStockProductTab($db, $product)
	{
		global $conf;

		if (!self::isActive() || !self::isContextCacheable(true, null)) {
			return null;
		}
		if (empty($product->id)) {
			return null;
		}

		$ttl = getDolGlobalInt('VIRTUALSTOCKCACHE_TTL_SECONDS', 300);
		if ($ttl <= 0) {
			return null;
		}

		$configSig = self::configSignature();
		$entity = (int) $conf->entity;
		$fkProduct = (int) $product->id;
		$ph = $db->escape(self::stockTabParamHash($configSig));

		$sql = "SELECT payload, date_cached FROM ".$db->prefix()."virtualstock_cache";
		$sql .= " WHERE entity = ".$entity;
		$sql .= " AND fk_product = ".$fkProduct;
		$sql .= " AND param_hash = '".$ph."'";
		$sql .= " AND config_sig = '".$db->escape($configSig)."'";

		$resql = $db->query($sql);
		if (!$resql) {
			return null;
		}
		$obj = $db->fetch_object($resql);
		$db->free($resql);
		if (!$obj || empty($obj->date_cached)) {
			return null;
		}

		$cachedTs = strtotime($obj->date_cached);
		if ($cachedTs === false || (time() - $cachedTs) > $ttl) {
			return null;
		}

		$payload = json_decode($obj->payload ?? '', true);
		if (!is_array($payload)) {
			return null;
		}

		return $payload;
	}

	/**
	 * Persist tooltip stats + last movement after product/stock/product.php ran the heavy queries.
	 *
	 * @param DoliDB  $db
	 * @param Product $product
	 * @param array   $payload stats_commande_draft, stats_expedition, stats_cf_running, stats_cf_draft, lastmovement_datem (raw DB datetime or null)
	 * @return void
	 */
	public static function persistStockProductTab($db, $product, array $payload)
	{
		global $conf;

		if (!self::isActive() || !self::isContextCacheable(true, null)) {
			return;
		}
		if (empty($product->id)) {
			return;
		}

		$ttl = getDolGlobalInt('VIRTUALSTOCKCACHE_TTL_SECONDS', 300);
		if ($ttl <= 0) {
			return;
		}

		$payloadJson = json_encode($payload);
		if ($payloadJson === false) {
			return;
		}

		$configSig = self::configSignature();
		$entity = (int) $conf->entity;
		$fkProduct = (int) $product->id;
		$nowquoted = "'".$db->escape($db->idate(dol_now()))."'";
		$ph = $db->escape(self::stockTabParamHash($configSig));

		$sql = "INSERT INTO ".$db->prefix()."virtualstock_cache (entity, fk_product, param_hash, config_sig, stock_theorique, payload, date_cached)";
		$sql .= " VALUES (".$entity.", ".$fkProduct.", '".$ph."', '".$db->escape($configSig)."', 0, '".$db->escape($payloadJson)."', ".$nowquoted.")";
		$sql .= " ON DUPLICATE KEY UPDATE stock_theorique = 0, payload = '".$db->escape($payloadJson)."', date_cached = ".$nowquoted;

		$db->query($sql);
	}

	/**
	 * md5 length 32 for PRIMARY KEY (param_hash column)
	 *
	 * @param string $configSig
	 * @return string
	 */
	public static function stockTabParamHash($configSig)
	{
		return md5(self::STOCK_TAB_PARAM_HASH.'|'.$configSig);
	}

	/**
	 * Build helpondiff HTML like product/stock/product.php (virtual stock tooltip), using
	 * $product stats from load_virtual_stock (already loaded) plus cached draft/expedition/CF stats.
	 *
	 * @param Translate     $langs
	 * @param HookManager   $hookmanager
	 * @param Product       $product
	 * @param string        $action
	 * @param array         $cached From tryHitStockProductTab
	 * @return string
	 */
	public static function buildStockTabHelpondiff($langs, $hookmanager, $product, $action, array $cached)
	{
		$found = 0;
		$helpondiff = '<strong>'.$langs->trans("StockDiffPhysicTeoric").':</strong><br>';

		if (isModEnabled('order')) {
			if ($found) {
				$helpondiff .= '<br>';
			} else {
				$found = 1;
			}
			$qcRun = isset($product->stats_commande['qty']) ? $product->stats_commande['qty'] : 0;
			$helpondiff .= $langs->trans("ProductQtyInCustomersOrdersRunning").': '.$qcRun;
			$draft = isset($cached['stats_commande_draft']) && is_array($cached['stats_commande_draft']) ? $cached['stats_commande_draft'] : array('qty' => 0);
			$helpondiff .= ' <span class="opacitymedium">('.$langs->trans("ProductQtyInDraft").': '.(isset($draft['qty']) ? $draft['qty'] : 0).')</span>';
		}

		if (isModEnabled('shipping')) {
			if ($found) {
				$helpondiff .= '<br>';
			} else {
				$found = 1;
			}
			$se = isset($cached['stats_expedition']) && is_array($cached['stats_expedition']) ? $cached['stats_expedition'] : array('qty' => 0);
			$helpondiff .= $langs->trans("ProductQtyInShipmentAlreadySent").': '.(isset($se['qty']) ? $se['qty'] : 0);
		}

		if (isModEnabled('supplier_order') || isModEnabled('supplier_invoice')) {
			if ($found) {
				$helpondiff .= '<br>';
			} else {
				$found = 1;
			}
			$cfr = isset($cached['stats_cf_running']) && is_array($cached['stats_cf_running']) ? $cached['stats_cf_running'] : array('qty' => 0);
			$cfd = isset($cached['stats_cf_draft']) && is_array($cached['stats_cf_draft']) ? $cached['stats_cf_draft'] : array('qty' => 0);
			$helpondiff .= $langs->trans("ProductQtyInSuppliersOrdersRunning").': '.(isset($cfr['qty']) ? $cfr['qty'] : 0);
			$helpondiff .= ' <span class="opacitymedium">('.$langs->trans("ProductQtyInDraftOrWaitingApproved").': '.(isset($cfd['qty']) ? $cfd['qty'] : 0).')</span>';
		}

		if (isModEnabled('supplier_order') || isModEnabled('supplier_invoice')) {
			if ($found) {
				$helpondiff .= '<br>';
			} else {
				$found = 1;
			}
			$sr = isset($product->stats_reception) && is_array($product->stats_reception) ? $product->stats_reception : array('qty' => 0);
			$helpondiff .= $langs->trans("ProductQtyInSuppliersShipmentAlreadyRecevied").': '.(isset($sr['qty']) ? $sr['qty'] : 0);
		}

		if (isModEnabled('mrp')) {
			if ($found) {
				$helpondiff .= '<br>';
			} else {
				$found = 1;
			}
			$m1 = isset($product->stats_mrptoconsume) && is_array($product->stats_mrptoconsume) ? $product->stats_mrptoconsume : array('qty' => 0);
			$m2 = isset($product->stats_mrptoproduce) && is_array($product->stats_mrptoproduce) ? $product->stats_mrptoproduce : array('qty' => 0);
			$helpondiff .= $langs->trans("ProductQtyToConsumeByMO").': '.(isset($m1['qty']) ? $m1['qty'] : 0).'<br>';
			$helpondiff .= $langs->trans("ProductQtyToProduceByMO").': '.(isset($m2['qty']) ? $m2['qty'] : 0);
		}

		$parameters = array('found' => &$found, 'id' => $product->id, 'includedraftpoforvirtual' => null);
		$reshook = $hookmanager->executeHooks('virtualStockHelpOnDiff', $parameters, $product, $action);
		if ($reshook > 0) {
			$helpondiff = $hookmanager->resPrint;
		} elseif ($reshook == 0) {
			$helpondiff .= $hookmanager->resPrint;
		} else {
			// keep $helpondiff; core would setEventMessages — caller may check hookmanager->error
		}

		return $helpondiff;
	}
}
