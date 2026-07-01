<?php
class ControllerExtensionModuleCurrencyModuleEvent extends Controller {

    public function editProductAfter(&$route, &$args, &$output) {
        $this->saveProductCurrencies((int)$args[0], isset($args[1]) ? $args[1] : array());
    }

    public function addProductAfter(&$route, &$args, &$output) {
        // addProduct возвращает новый product_id как $output
        $this->saveProductCurrencies((int)$output, isset($args[0]) ? $args[0] : array());
    }

    private function saveProductCurrencies($product_id, $data) {
        if (!$product_id) {
            return;
        }
        // Базовые валютные цены
        if (isset($data['currency_price'])) {
            $this->db->query("DELETE FROM " . DB_PREFIX . "product_currency_price WHERE product_id = '" . (int)$product_id . "'");
            if (is_array($data['currency_price'])) {
                foreach ($data['currency_price'] as $code => $price) {
                    if ($price === '' || $price === null) { continue; }
                    $this->db->query("INSERT INTO " . DB_PREFIX . "product_currency_price SET product_id = '" . (int)$product_id . "', currency_code = '" . $this->db->escape($code) . "', price = '" . (float)$price . "'");
                }
            }
        }
        // Валютные цены акции (per customer group)
        if (isset($data['product_special'])) {
            $this->db->query("DELETE FROM " . DB_PREFIX . "product_special_currency WHERE product_id = '" . (int)$product_id . "'");
            if (is_array($data['product_special'])) {
                foreach ($data['product_special'] as $ps) {
                    if (!isset($ps['currency']) || !is_array($ps['currency'])) { continue; }
                    $group = (int)$ps['customer_group_id'];
                    foreach ($ps['currency'] as $code => $price) {
                        if ($price === '' || $price === null) { continue; }
                        $this->db->query("REPLACE INTO " . DB_PREFIX . "product_special_currency SET product_id = '" . (int)$product_id . "', customer_group_id = '" . $group . "', currency_code = '" . $this->db->escape($code) . "', price = '" . (float)$price . "'");
                    }
                }
            }
        }
        // Валютные цены скидок (per customer group + quantity)
        if (isset($data['product_discount'])) {
            $this->db->query("DELETE FROM " . DB_PREFIX . "product_discount_currency WHERE product_id = '" . (int)$product_id . "'");
            if (is_array($data['product_discount'])) {
                foreach ($data['product_discount'] as $pd) {
                    if (!isset($pd['currency']) || !is_array($pd['currency'])) { continue; }
                    $group = (int)$pd['customer_group_id'];
                    $qty = (int)$pd['quantity'];
                    foreach ($pd['currency'] as $code => $price) {
                        if ($price === '' || $price === null) { continue; }
                        $this->db->query("REPLACE INTO " . DB_PREFIX . "product_discount_currency SET product_id = '" . (int)$product_id . "', customer_group_id = '" . $group . "', quantity = '" . $qty . "', currency_code = '" . $this->db->escape($code) . "', price = '" . (float)$price . "'");
                    }
                }
            }
        }
    }

    public function editCouponAfter(&$route, &$args, &$output) {
        $this->saveCouponCurrencies((int)$args[0], isset($args[1]) ? $args[1] : array());
    }

    public function addCouponAfter(&$route, &$args, &$output) {
        $this->saveCouponCurrencies((int)$output, isset($args[0]) ? $args[0] : array());
    }

    private function saveCouponCurrencies($coupon_id, $data) {
        if (!$coupon_id) {
            return;
        }
        if (isset($data['coupon_currency'])) {
            $this->db->query("DELETE FROM " . DB_PREFIX . "coupon_currency WHERE coupon_id = '" . (int)$coupon_id . "'");
            if (is_array($data['coupon_currency'])) {
                foreach ($data['coupon_currency'] as $code => $discount) {
                    if ($discount === '' || $discount === null) { continue; }
                    $this->db->query("INSERT INTO " . DB_PREFIX . "coupon_currency SET coupon_id = '" . (int)$coupon_id . "', currency_code = '" . $this->db->escape($code) . "', discount = '" . (float)$discount . "'");
                }
            }
        }
    }
}
