# Currency Module (OpenCart 3.0.3.7)

Ручные «красивые» цены, акции и фикс-скидки промокодов **по каждой валюте**, вместо
автоматического пересчёта по курсу. Задал `$0.99` — покупатель видит и платит ровно `$0.99`
на всём пути: витрина → корзина → оформление → заказ → письмо.

## Как это работает: reverse-rate

OpenCart везде считает от базовой цены в валюте по умолчанию (грн) × курс валюты. Чтобы
ручная цена работала сквозь весь конвейер (а не только как текст), модуль в самой ранней точке
подставляет **эффективную базовую цену** = `ручная_цена / курс_валюты`. Дальше стандартный
OpenCart умножает её обратно на курс и показывает ровно ручную цену.

Пример: курс USD = `0.02229177`, хотим `$0.99` → база `0.99 / 0.02229177 ≈ 44.41 грн`;
`44.41 × 0.02229177 = 0.99000` → округление до 2 знаков = `$0.99`.

Цена трактуется **до налога** (как стандартное поле «Цена»).

## Таблицы (контракт для импорта / API)

Модуль хранит валютные значения в 4 собственных таблицах (префикс `oc_`). Гривна (валюта по
умолчанию) в них НЕ хранится — используются стандартные поля OpenCart. Нет строки для валюты →
**fallback** на стандартный пересчёт по курсу.

```sql
-- Базовая цена товара в валюте
oc_product_currency_price (
  product_id    INT,
  currency_code CHAR(3),          -- 'USD','EUR' (код из oc_currency.code)
  price         DECIMAL(15,4),
  PRIMARY KEY (product_id, currency_code)
)

-- Цена акции в валюте — ПО ГРУППЕ ПОКУПАТЕЛЯ.
-- Действует, когда для этой группы активна стандартная акция (oc_product_special).
oc_product_special_currency (
  product_id        INT,
  customer_group_id INT,
  currency_code     CHAR(3),
  price             DECIMAL(15,4),
  PRIMARY KEY (product_id, customer_group_id, currency_code)
)

-- Цена скидки в валюте — ПО ГРУППЕ + КОЛИЧЕСТВУ (тир).
-- Действует, когда активна стандартная скидка (oc_product_discount) этого тира.
oc_product_discount_currency (
  product_id        INT,
  customer_group_id INT,
  quantity          INT,          -- порог количества тира (как в oc_product_discount.quantity)
  currency_code     CHAR(3),
  price             DECIMAL(15,4),
  PRIMARY KEY (product_id, customer_group_id, quantity, currency_code)
)

-- Фикс-сумма скидки промокода в валюте — только для купонов type='F' (Fixed Amount).
oc_coupon_currency (
  coupon_id     INT,
  currency_code CHAR(3),
  discount      DECIMAL(15,4),
  PRIMARY KEY (coupon_id, currency_code)
)
```

Гривна/стандартные значения по-прежнему пишутся в штатные `oc_product.price`,
`oc_product_special`, `oc_product_discount`, `oc_coupon.discount`.

### Идемпотентная запись (для API/импорта)
```sql
REPLACE INTO oc_product_currency_price    (product_id, currency_code, price) VALUES (?,?,?);
REPLACE INTO oc_product_special_currency  (product_id, customer_group_id, currency_code, price) VALUES (?,?,?,?);
REPLACE INTO oc_product_discount_currency (product_id, customer_group_id, quantity, currency_code, price) VALUES (?,?,?,?,?);
REPLACE INTO oc_coupon_currency           (coupon_id, currency_code, discount) VALUES (?,?,?);
```
(эквивалент — `INSERT ... ON DUPLICATE KEY UPDATE price=VALUES(price)`).

## Приоритет цены

Во всех точках (витрина, таблица тиров, корзина, оформление, заказ):

**акция > скидка (активный тир по количеству) > базовая цена**

Для каждого уровня: если задана валютная цена этого уровня — берётся она (reverse-rate);
иначе стандартное значение уровня пересчитывается по курсу (fallback). Витрина и оплата
всегда согласованы (падают в один и тот же вариант).

## Точки внедрения

События OpenCart 3 (там, где есть модели) + OCMOD (там, где событий нет).

**7 событий** (регистрируются при установке модуля):

| Триггер | Действие | Назначение |
|---|---|---|
| `catalog/model/catalog/product/getProduct/after` | `getProductAfter` | цена/акция/скидка(qty1) на витрине |
| `catalog/model/catalog/product/getProductDiscounts/after` | `getProductDiscountsAfter` | таблица тиров скидок на странице товара |
| `catalog/model/extension/total/coupon/getCoupon/after` | `getCouponAfter` | валютная фикс-скидка промокода |
| `admin/model/catalog/product/editProduct/after` | `editProductAfter` | сохранение валютных полей товара |
| `admin/model/catalog/product/addProduct/after` | `addProductAfter` | сохранение при создании товара |
| `admin/model/marketing/coupon/editCoupon/after` | `editCouponAfter` | сохранение валютных сумм купона |
| `admin/model/marketing/coupon/addCoupon/after` | `addCouponAfter` | сохранение при создании купона |

**OCMOD** (`install.xml`, 5 `<file>`-секций): `system/library/cart/cart.php` (цена корзины,
reverse-rate 3-way), `admin/controller/catalog/product.php` (данные формы), `product_form.twig`
(поля валют в Data/Special/Discount), `admin/controller/marketing/coupon.php` + `coupon_form.twig`
(поля валют купона).

Общая логика reverse-rate — `system/library/currency_module/price_resolver.php`
(класс `CurrencyModulePriceResolver::effectiveBase`, покрыт юнит-тестом `tests/`).

## Админ-интерфейс

- **Товар → Data:** поля валютной базовой цены под «Цена». У каждой ячейки (включая грн) —
  addon со знаком валюты.
- **Товар → Special:** в каждой строке акции — валютные поля (привязка к её `customer_group_id`).
- **Товар → Discount:** в каждой строке скидки — валютные поля (привязка к `customer_group_id` + `quantity`).
- **Marketing → Coupons:** для купона — валютные суммы скидки (для `type='F'`).
- Набор валют динамический: поле на каждую включённую валюту из `oc_currency` (кроме валюты по умолчанию).

## Установка (прод)

1. **Extensions → Installer** → загрузить `currency_module.ocmod.zip`.
2. **Extensions → Modifications → Refresh** (применяет OCMOD к ядру).
3. **Extensions → Modules → «Валютные цены» → Install** (создаёт 4 таблицы и регистрирует 7 событий).
4. Открыть настройки модуля и включить (Status = Enabled) — слушатели гейтятся статусом.

Удаление (Uninstall) снимает события, но **таблицы сохраняет** (сохранность данных).
Полное удаление данных — `install/uninstall.sql`.

## Разработка (dev)

- Исходники в этой папке; структура `upload/` зеркалит корень OpenCart.
- `bash sync.sh` — копирует `upload/*` в сайт и кладёт OCMOD в `system/` (единственный dev-источник).
  Затем в админке **Modifications → Refresh**.
- `bash build-ocmod.sh` — собирает `dist/currency_module.ocmod.zip` (`upload/` + `install.xml`).

**ВАЖНО (OCMOD):** OpenCart 3 применяет модификации из ДВУХ источников — файлов `system/*.ocmod.xml`
(dev) и таблицы `oc_modification` (прод, через Installer). Не смешивать на одном сайте, иначе
модификация применится дважды (задвоенные поля). Dev использует только файл в `system/`;
прод — только Installer (файла в `system/` там нет).

## Совместимость с админкой при внешнем импорте

Save-обработчики модуля недеструктивны: валютные строки товара переписываются только если в POST
пришли соответствующие поля формы. Если открыть импортированный товар в админке и нажать Save —
форма подгружает текущие значения из таблиц и записывает их обратно, данные не теряются.

## Мультимагазин (текущее ограничение)

Сайт мультимагазинный (UA/TR/PL), но магазины различаются **валютой по умолчанию**
(UA→UAH, TR→USD, PL→EUR), а не по-магазинными ценами. Поэтому валютные цены = по-магазинные
(USD-цена = магазин TR, EUR = PL). Отдельного измерения `store_id` в модуле нет; колонки
`price_1`/`price_2` и `oc_product_special_multistore` на витрине не работают (существующая
особенность сайта). При необходимости по-магазинного измерения — доработать после починки мультимагазина.

## Тесты

- Юнит: `php.exe -n tests/price_resolver_test.php` (reverse-rate: fallback, деление на 0, round-trip).
- Интеграция: ручной прогон на сайте (переключение валюты: карточка/список/корзина/оформление/акция/скидка/промокод).
