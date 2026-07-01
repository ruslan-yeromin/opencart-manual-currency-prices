<?php
/**
 * Чистая логика reverse-rate. Без зависимостей от OpenCart — тестируется изолированно.
 */
class CurrencyModulePriceResolver {
    /**
     * Возвращает эффективную базовую цену (в валюте по умолчанию), которую нужно передать
     * стандартному конвейеру OpenCart, чтобы в валюте $code показалась ровно $manualPrice.
     *
     * @param mixed  $manualPrice ручная цена в валюте $code, либо null/'' если не задана
     * @param float  $rate        курс валюты $code из oc_currency.value
     * @param float  $standardBase стандартная базовая цена (fallback)
     * @param string $code        код текущей валюты (напр. 'USD')
     * @param string $defaultCode код валюты по умолчанию (config_currency, напр. 'UAH')
     * @return float
     */
    public static function effectiveBase($manualPrice, $rate, $standardBase, $code, $defaultCode) {
        if ($code === $defaultCode) {
            return (float)$standardBase;
        }
        if ($manualPrice === null || $manualPrice === '') {
            return (float)$standardBase;
        }
        if ((float)$rate <= 0) {
            return (float)$standardBase;
        }
        return (float)$manualPrice / (float)$rate;
    }
}
