<?php
// Запуск: php.exe -n 'C:\Users\saw-f\desktop\currency_module\tests\price_resolver_test.php'
require __DIR__ . '/../upload/system/library/currency_module/price_resolver.php';

$fails = 0;
function check($name, $cond) {
    global $fails;
    if ($cond) { echo "PASS: $name\n"; }
    else { echo "FAIL: $name\n"; $fails++; }
}

$R = 'CurrencyModulePriceResolver';

// 1. Валюта по умолчанию (грн) — всегда стандартная база, reverse-rate не применяется.
check('default currency returns standard base',
    $R::effectiveBase(30.0, 1.0, 40.0, 'UAH', 'UAH') === 40.0);

// 2. Нет ручной цены (null) — fallback на стандартную базу.
check('null manual returns standard base',
    $R::effectiveBase(null, 0.02229177, 40.0, 'USD', 'UAH') === 40.0);

// 3. Пустая строка ручной цены — тоже fallback.
check('empty manual returns standard base',
    $R::effectiveBase('', 0.02229177, 40.0, 'USD', 'UAH') === 40.0);

// 4. Курс 0 — защита от деления на ноль, fallback.
check('zero rate returns standard base',
    $R::effectiveBase(0.99, 0.0, 40.0, 'USD', 'UAH') === 40.0);

// 5. Главное свойство: manual/rate, затем *rate и округление до 2 знаков = ровно manual.
$eff = $R::effectiveBase(0.99, 0.02229177, 40.0, 'USD', 'UAH');
check('reverse-rate roundtrips to 0.99',
    round($eff * 0.02229177, 2) === 0.99);

// 6. Евро пример: 0.75 при курсе 0.01955761.
$effEur = $R::effectiveBase(0.75, 0.01955761, 40.0, 'EUR', 'UAH');
check('reverse-rate roundtrips to 0.75 (EUR)',
    round($effEur * 0.01955761, 2) === 0.75);

echo $fails === 0 ? "\nALL PASS\n" : "\n$fails FAILED\n";
exit($fails === 0 ? 0 : 1);
