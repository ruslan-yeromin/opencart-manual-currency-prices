<?php
class ModelExtensionModuleCurrencyModule extends Model {
    public function install() {
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "product_currency_price` (
            `product_id` INT(11) NOT NULL,
            `currency_code` CHAR(3) NOT NULL,
            `price` DECIMAL(15,4) NOT NULL DEFAULT '0.0000',
            PRIMARY KEY (`product_id`, `currency_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "product_special_currency` (
            `product_id` INT(11) NOT NULL,
            `customer_group_id` INT(11) NOT NULL,
            `currency_code` CHAR(3) NOT NULL,
            `price` DECIMAL(15,4) NOT NULL DEFAULT '0.0000',
            PRIMARY KEY (`product_id`, `customer_group_id`, `currency_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "coupon_currency` (
            `coupon_id` INT(11) NOT NULL,
            `currency_code` CHAR(3) NOT NULL,
            `discount` DECIMAL(15,4) NOT NULL DEFAULT '0.0000',
            PRIMARY KEY (`coupon_id`, `currency_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "product_discount_currency` (
            `product_id` INT(11) NOT NULL,
            `customer_group_id` INT(11) NOT NULL,
            `quantity` INT(11) NOT NULL,
            `currency_code` CHAR(3) NOT NULL,
            `price` DECIMAL(15,4) NOT NULL DEFAULT '0.0000',
            PRIMARY KEY (`product_id`, `customer_group_id`, `quantity`, `currency_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    }
}
