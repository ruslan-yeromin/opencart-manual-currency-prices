<?php
class ControllerExtensionModuleCurrencyModuleEvent extends Controller {

    /**
     * Событие catalog/model/catalog/product/getProduct/after.
     * $output — массив товара с ключами 'price' и 'special'.
     */
    public function getProductAfter(&$route, &$args, &$output) {
        if (!is_array($output) || empty($output['product_id'])) {
            return;
        }
        if (!$this->config->get('module_currency_module_status')) {
            return;
        }

        $code = isset($this->session->data['currency']) ? $this->session->data['currency'] : $this->config->get('config_currency');
        $default = $this->config->get('config_currency');

        if ($code === $default) {
            return; // грн — стандартная логика
        }

        require_once(DIR_SYSTEM . 'library/currency_module/price_resolver.php');
        $rate = (float)$this->currency->getValue($code);
        $product_id = (int)$output['product_id'];

        $group = (int)$this->config->get('config_customer_group_id');

        // Основная цена: приоритет скидка(qty=1) > база
        if (!empty($output['discount'])) {
            // активна стандартная скидка qty=1 -> валютная скидка, иначе оставляем скидку по курсу (базу НЕ применяем)
            $manualDisc = $this->getManualDiscount($product_id, $group, 1, $code);
            if ($manualDisc !== null) {
                $output['price'] = CurrencyModulePriceResolver::effectiveBase($manualDisc, $rate, $output['price'], $code, $default);
            }
        } else {
            $manual = $this->getManualPrice($product_id, $code, 'product_currency_price');
            if ($manual !== null) {
                $output['price'] = CurrencyModulePriceResolver::effectiveBase($manual, $rate, $output['price'], $code, $default);
            }
        }

        // Акция: только если стандартная акция активна
        if (!empty($output['special'])) {
            $manualSpecial = $this->getManualSpecial($product_id, $group, $code);
            if ($manualSpecial !== null) {
                $output['special'] = CurrencyModulePriceResolver::effectiveBase($manualSpecial, $rate, $output['special'], $code, $default);
            }
        }
    }

    public function getManualDiscount($product_id, $customer_group_id, $quantity, $code) {
        $query = $this->db->query("SELECT price FROM `" . DB_PREFIX . "product_discount_currency` WHERE product_id = '" . (int)$product_id . "' AND customer_group_id = '" . (int)$customer_group_id . "' AND quantity = '" . (int)$quantity . "' AND currency_code = '" . $this->db->escape($code) . "' LIMIT 1");
        if ($query->num_rows && $query->row['price'] !== '' && $query->row['price'] !== null) {
            return (float)$query->row['price'];
        }
        return null;
    }

    /**
     * Событие catalog/model/catalog/product/getProductDiscounts/after — таблица тиров скидок на витрине.
     */
    public function getProductDiscountsAfter(&$route, &$args, &$output) {
        if (!is_array($output) || empty($output)) {
            return;
        }
        if (!$this->config->get('module_currency_module_status')) {
            return;
        }
        $code = isset($this->session->data['currency']) ? $this->session->data['currency'] : $this->config->get('config_currency');
        $default = $this->config->get('config_currency');
        if ($code === $default) {
            return;
        }
        require_once(DIR_SYSTEM . 'library/currency_module/price_resolver.php');
        $rate = (float)$this->currency->getValue($code);
        if ($rate <= 0) {
            return;
        }
        $group = (int)$this->config->get('config_customer_group_id');
        $product_id = (int)$args[0];
        foreach ($output as &$cm_row) {
            if (empty($cm_row['quantity'])) { continue; }
            $manual = $this->getManualDiscount($product_id, $group, (int)$cm_row['quantity'], $code);
            if ($manual !== null) {
                $cm_row['price'] = CurrencyModulePriceResolver::effectiveBase($manual, $rate, $cm_row['price'], $code, $default);
            }
        }
        unset($cm_row);
    }

    /**
     * Возвращает ручную цену акции (float) для товара+группы+валюты, либо null.
     */
    public function getManualSpecial($product_id, $customer_group_id, $code) {
        $query = $this->db->query("SELECT price FROM `" . DB_PREFIX . "product_special_currency` WHERE product_id = '" . (int)$product_id . "' AND customer_group_id = '" . (int)$customer_group_id . "' AND currency_code = '" . $this->db->escape($code) . "' LIMIT 1");
        if ($query->num_rows && $query->row['price'] !== '' && $query->row['price'] !== null) {
            return (float)$query->row['price'];
        }
        return null;
    }

    /**
     * Возвращает ручную цену (float) для товара+валюты из указанной таблицы, либо null.
     */
    public function getManualPrice($product_id, $code, $table) {
        $query = $this->db->query("SELECT price FROM `" . DB_PREFIX . $this->db->escape($table) . "` WHERE product_id = '" . (int)$product_id . "' AND currency_code = '" . $this->db->escape($code) . "' LIMIT 1");
        if ($query->num_rows && $query->row['price'] !== '' && $query->row['price'] !== null) {
            return (float)$query->row['price'];
        }
        return null;
    }

    /**
     * Событие catalog/model/extension/total/coupon/getCoupon/after.
     * $output — массив купона (или false). Для type='F' переопределяем discount на
     * reverse-rate валютной суммы, если задана для текущей валюты.
     */
    public function getCouponAfter(&$route, &$args, &$output) {
        if (!is_array($output) || empty($output['coupon_id']) || $output['type'] !== 'F') {
            return;
        }
        if (!$this->config->get('module_currency_module_status')) {
            return;
        }

        $code = isset($this->session->data['currency']) ? $this->session->data['currency'] : $this->config->get('config_currency');
        $default = $this->config->get('config_currency');
        if ($code === $default) {
            return;
        }

        $rate = (float)$this->currency->getValue($code);
        if ($rate <= 0) {
            return;
        }

        $query = $this->db->query("SELECT discount FROM `" . DB_PREFIX . "coupon_currency` WHERE coupon_id = '" . (int)$output['coupon_id'] . "' AND currency_code = '" . $this->db->escape($code) . "' LIMIT 1");
        if ($query->num_rows && $query->row['discount'] !== '' && $query->row['discount'] !== null) {
            $output['discount'] = (float)$query->row['discount'] / $rate;
        }
    }
}
