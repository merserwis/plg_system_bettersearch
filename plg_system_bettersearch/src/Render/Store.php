<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.bettersearch
 *
 * Gridbox store data for the result cards: product prices after store sales, in the currency the
 * visitor picked, formatted like Gridbox; product and category links with the Itemid Gridbox
 * would choose; intro images.
 */

namespace Merserwis\Plugin\System\BetterSearch\Render;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Associations;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\BetterSearch\Engine\Specs;

final class Store
{
    private DatabaseInterface $db;

    private CMSApplicationInterface $app;

    /** @var int[] */
    private array $levels;

    /** @var object|null|false */
    private $currency = false;

    private ?array $sales = null;

    private ?bool $gridbox3 = null;

    private ?array $menu = null;

    /** @var array<int, object>|null */
    private ?array $categories = null;

    /** @var array<int, string> */
    private array $appTitles = [];

    /** @var array<int, string> */
    private array $appTypes = [];

    /** Administrator preview: links lead nowhere, image addresses are absolute (the site, not /administrator). */
    private bool $preview = false;

    /** Name of the group of the Gridbox pages and single-page apps (app 0 of the index). */
    private string $pagesTitle = 'Pages';

    /** Gridbox field whose value is the delivery time shown with a product (0 = none). */
    private int $deliveryField = 0;

    public function setPagesTitle(string $title): void
    {
        $this->pagesTitle = $title;
    }

    public function setDeliveryField(int $fieldId): void
    {
        $this->deliveryField = max(0, $fieldId);
    }

    public function setPreview(bool $preview): void
    {
        $this->preview = $preview;
    }

    public function isPreview(): bool
    {
        return $this->preview;
    }

    /** A Joomla link routed for the site (or "#" in the preview). */
    public function route(string $link): string
    {
        return $this->preview ? '#' : Route::_($link, false);
    }

    public function __construct(DatabaseInterface $db, CMSApplicationInterface $app, array $levels)
    {
        $this->db     = $db;
        $this->app    = $app;
        $this->levels = array_map('intval', $levels) ?: [1];
    }

    /** Memoised category menu items and resolved intro images of this request. */
    private array $catItemids = [];

    /** @var array<int, string> */
    private array $uploads = [];

    /** @var array<int, array<string, string>> option titles of the fields, by field id */
    private array $fieldOptionsMemo = [];

    /** @var array<string, bool> columns looked up once per request */
    private array $columnMemo = [];

    /** @var array<int, array{0: string, 1: string}> routed product and category links, by page id */
    private array $links = [];

    private bool $linksDirty = false;

    /** @var object|null Joomla cache controller holding the routed links */
    private $linkCache = null;

    private string $linkKey = '';

    /** Links already built in earlier requests: a Gridbox route costs several queries each. */
    public function setLinkCache($cache, string $key): void
    {
        $this->linkCache = $cache;
        $this->linkKey   = $key;
        $hit = $cache->get($key);
        $this->links = is_array($hit) ? $hit : [];
    }

    /** Writes the links built in this request back to the cache (once, at the end of the request). */
    public function saveLinks(): void
    {
        if ($this->linkCache && $this->linksDirty) {
            // bounded: the products shown most recently
            if (count($this->links) > 4000) {
                $this->links = array_slice($this->links, -3000, null, true);
            }
            try {
                $this->linkCache->store($this->links, $this->linkKey);
            } catch (\Throwable $e) {
            }
            $this->linksDirty = false;
        }
    }

    /**
     * Only pages a visitor may see now: the same rules as the search (published, live dates,
     * language, access level, not trashed) — a page unpublished after a result was cached is dropped.
     */
    private function visible($query, string $alias = 'p'): void
    {
        $db   = $this->db;
        $now  = $db->quote((new \DateTime('now', self::siteZone()))->format('Y-m-d H:i:s'));
        $null = $db->quote($db->getNullDate());
        $lang = $this->app->getLanguage()->getTag();
        $query->where("$alias.published = 1")
            ->where("$alias.created <= " . $now)
            ->where("($alias.end_publishing = " . $null . " OR $alias.end_publishing >= " . $now . ')')
            ->where("$alias.language IN (" . $db->quote($lang) . ', ' . $db->quote('*') . ')')
            ->where("$alias.page_access IN (" . implode(',', $this->levels) . ')')
            ->where("$alias.page_category <> " . $db->quote('trashed'));
    }

    /**
     * Everything a result card shows, for the given page ids (order kept).
     *
     * @param int[] $ids
     *
     * @return array<int, object>
     */
    public function items(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $db    = $this->db;
        $list  = implode(',', $ids);
        $query = $db->createQuery()
            ->select(['p.id', 'p.title', 'p.app_id', 'p.page_category', 'p.intro_image', 'p.image_alt', 'p.hits', 'p.created',
                'i.excerpt', 'i.in_stock', 'd.sku', 'd.price', 'd.sale_price', 'd.stock', 'd.variations', 'd.product_type', 'd.extra_options'])
            ->from($db->quoteName('#__gridbox_pages', 'p'))
            ->leftJoin($db->quoteName('#__bettersearch_items', 'i') . ' ON i.id = p.id')
            ->leftJoin($db->quoteName('#__gridbox_store_product_data', 'd') . ' ON d.product_id = p.id')
            ->where('p.id IN (' . $list . ')');
        $this->visible($query);
        $rows = $db->setQuery($query)->loadObjectList('id') ?: [];
        if (!$rows) {
            return [];
        }
        // uploaded field images are stored by number: one lookup for the whole page of results
        $this->loadUploads(array_filter(array_map(fn ($r) => trim((string) $r->intro_image), $rows), 'is_numeric'));

        $cats     = $this->categories();
        $delivery = $this->deliveryField > 0 ? $this->fieldValues(array_keys($rows), $this->deliveryField) : [];
        $badges   = $this->badges(array_keys($rows));
        $out      = [];
        foreach ($ids as $id) {
            $row = $rows[$id] ?? null;
            if (!$row) {
                continue;
            }
            $catId           = (int) $row->page_category;
            $row->id         = (int) $row->id;
            $row->app_id     = (int) $row->app_id;
            $row->category   = $cats[$catId]->title ?? '';
            $row->categoryId = $catId;
            if ($this->preview) {
                $row->link    = '#';
                $row->catLink = '#';
            } elseif (isset($this->links[$row->id])) {
                [$row->link, $row->catLink] = $this->links[$row->id];
            } else {
                $row->link    = $this->route($this->pageLink($row->id, $row->app_id, $catId));
                $row->catLink = $catId > 0 ? $this->route($this->categoryLink($row->app_id, $catId)) : '';
                $this->links[$row->id] = [$row->link, $row->catLink];
                $this->linksDirty      = true;
            }
            // an address that is not an image address (e.g. climbing out of its folder) is no image
            $row->image      = $this->introImage((string) $row->intro_image);
            if ($row->image !== '' && $this->imageUrl($row->image) === '') {
                $row->image = '';
            }
            $row->isProduct  = $this->appType($row->app_id) === 'products' && $row->product_type !== null;
            // store sales on categories apply to the product's own category and its parents (as Gridbox does)
            $row->prices     = $row->isProduct ? $this->prices($row, $this->categoryPathIds($catId)) : null;
            $this->stockInfo($row);
            $row->delivery   = $delivery[$row->id] ?? '';
            $row->featured   = false;
            $row->badges     = $row->isProduct ? $this->badgeTexts($badges[$row->id] ?? [], $row) : [];
            $out[$id]        = $row;
        }

        return $out;
    }

    /**
     * Gridbox store badges of the products ("New", "Recommended", "Bestseller", the sale badge), in
     * the order set on each product.
     *
     * @param int[] $ids
     *
     * @return array<int, object[]> product id => badges (title, color, type)
     */
    private function badges(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $out = [];
        try {
            $query = $this->db->createQuery()
                ->select(['bm.product_id', 'b.title', 'b.color', 'b.type'])
                ->from($this->db->quoteName('#__gridbox_store_badges_map', 'bm'))
                ->innerJoin($this->db->quoteName('#__gridbox_store_badges', 'b') . ' ON b.id = bm.badge_id')
                ->where('bm.product_id IN (' . implode(',', array_map('intval', $ids)) . ')')
                ->order('bm.product_id ASC, bm.order_list ASC, bm.id ASC');
            if ($this->gridbox3()) {
                // Gridbox 3 badges can be unpublished (the column is new in it)
                $query->where('b.published = 1');
            }
            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $out[(int) $row->product_id][] = $row;
            }
        } catch (\Throwable $e) {
            return [];
        }

        return $out;
    }

    /**
     * Badges as shown: title and colour; the sale badge shows the discount as Gridbox does
     * ("- 15%" from the product's price and sale price).
     *
     * @return array<int, array{title: string, color: string}>
     */
    private function badgeTexts(array $badges, object $row): array
    {
        $out = [];
        foreach ($badges as $badge) {
            $title = trim((string) $badge->title);
            if ((string) $badge->type === 'sale') {
                $price = (float) $row->price;
                $sale  = trim((string) $row->sale_price);
                if ($price <= 0 || $sale === '' || (float) $sale >= $price) {
                    // no discount on the product itself: Gridbox would show "- 0%", left out here
                    continue;
                }
                $title = '- ' . round(100 - ((float) $sale * 100 / $price)) . '%';
            }
            if ($title === '') {
                continue;
            }
            $color = trim((string) $badge->color);
            $out[] = ['title' => $title, 'color' => preg_match('/^(#[0-9a-f]{3,8}|rgba?\([0-9.,\s%]+\))$/i', $color) ? $color : ''];
        }

        return $out;
    }

    /**
     * Stock and cart data of a card: quantity (null = not tracked), whether the product has variants or
     * extra options to choose (then the cart button leads to the product), whether one click can put
     * it into the Gridbox cart.
     */
    private function stockInfo(object $row): void
    {
        $row->stockQty   = null;
        $row->hasOptions = false;
        $row->cartable   = false;
        if (!$row->isProduct) {
            return;
        }
        $variations = json_decode((string) $row->variations);
        $variations = is_object($variations) ? array_filter((array) $variations, 'is_object') : [];
        $extras     = json_decode((string) ($row->extra_options ?? ''));
        $hasExtras  = (is_object($extras) && array_filter((array) $extras)) || (is_array($extras) && $extras);
        $row->hasOptions = $variations || $hasExtras;

        // the quantity Gridbox keeps: the product's, or with variants the sum of theirs (empty = not tracked)
        $stocks = $variations ? array_map(fn ($v) => trim((string) ($v->stock ?? '')), $variations) : [trim((string) $row->stock)];
        if (!in_array('', $stocks, true)) {
            $row->stockQty = (int) array_sum(array_map('floatval', $stocks));
        }
        $row->cartable = !$row->hasOptions && (int) $row->in_stock === 1 && $row->prices !== null
            && in_array((string) $row->product_type, ['', 'physical', 'digital'], true);
    }

    /**
     * Values of one Gridbox field for the given pages: option titles for list fields, plain text otherwise.
     *
     * @param int[] $ids
     *
     * @return array<int, string>
     */
    public function fieldValues(array $ids, int $fieldId): array
    {
        return array_map(fn ($labels) => $labels[0], $this->fieldValueLists($ids, $fieldId));
    }

    /**
     * Every value of one Gridbox field for the given pages: a field of several values (checkbox) gives
     * all its option titles, the others one value.
     *
     * @param int[] $ids
     *
     * @return array<int, string[]>
     */
    public function fieldValueLists(array $ids, int $fieldId): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids || $fieldId <= 0) {
            return [];
        }
        $options = $this->fieldOptions($fieldId);
        $out     = [];
        try {
            $query = $this->db->createQuery()
                ->select(['page_id', 'value'])
                ->from($this->db->quoteName('#__gridbox_page_fields'))
                ->where('field_id = ' . $fieldId)
                ->where('page_id IN (' . implode(',', $ids) . ')');
            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $value  = trim((string) $row->value);
                $json   = json_decode($value);
                $keys   = is_array($json) ? array_map('strval', array_filter($json, 'is_scalar')) : [$value];
                $labels = [];
                foreach ($options ? $keys : [$value] as $key) {
                    $label = $options ? trim($options[$key] ?? '') : trim(html_entity_decode(strip_tags($key), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($label !== '') {
                        $labels[] = mb_substr($label, 0, 120);
                    }
                }
                if ($labels) {
                    $out[(int) $row->page_id] = array_values(array_unique($labels));
                }
            }
        } catch (\Throwable $e) {
        }

        return $out;
    }

    // ---------------------------------------------------------------- prices

    /**
     * What the filters of the results page need for each item: the current price (in the default
     * currency, after sales), whether it is on sale, in stock, and the value of the brand field.
     *
     * @param int[] $ids
     *
     * @return array<int, array{price: ?float, sale: bool, stock: bool, brand: string[]}>
     */
    public function facets(array $ids, int $brandField = 0, bool $specs = false): array
    {
        // the values of the technical-data filters (1.11.0: column f_params, added by the update)
        $specs = $specs && $this->hasColumn('#__bettersearch_items', 'f_params');
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $db   = $this->db;
        $out  = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $list  = implode(',', $chunk);
            $query = $db->createQuery()
                ->select(['p.id', 'p.app_id', 'p.page_category', 'i.in_stock', 'd.price', 'd.sale_price', 'd.variations', 'd.product_type'])
                ->from($db->quoteName('#__gridbox_pages', 'p'))
                ->leftJoin($db->quoteName('#__bettersearch_items', 'i') . ' ON i.id = p.id')
                ->leftJoin($db->quoteName('#__gridbox_store_product_data', 'd') . ' ON d.product_id = p.id')
                ->where('p.id IN (' . $list . ')');
            if ($specs) {
                $query->select('i.f_params');
            }
            foreach ($db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $isProduct = $this->appType((int) $row->app_id) === 'products' && $row->product_type !== null;
                $values    = $isProduct ? $this->priceValues($row, $this->categoryPathIds((int) $row->page_category)) : null;
                $out[(int) $row->id] = [
                    'price' => $values ? $values[1] : null,
                    'sale'  => $values ? $values[1] < $values[0] : false,
                    'stock' => (int) $row->in_stock === 1,
                    'brand' => [],
                    'specs' => $specs ? Specs::decode((string) ($row->f_params ?? '')) : [],
                ];
            }
            if ($brandField > 0) {
                // a field of several values (checkbox): the product has every brand ticked
                foreach ($this->fieldValueLists($chunk, $brandField) as $pageId => $labels) {
                    if (isset($out[$pageId])) {
                        $out[$pageId]['brand'] = array_map(fn ($l) => mb_substr($l, 0, 80), $labels);
                    }
                }
            }
        }

        return $out;
    }

    /** Whether a table has a column (one added by an update whose script may not have run yet). */
    private function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!isset($this->columnMemo[$key])) {
            try {
                $this->columnMemo[$key] = (bool) $this->db->setQuery('SHOW COLUMNS FROM ' . $this->db->quoteName($table) . ' LIKE ' . $this->db->quote($column))->loadRow();
            } catch (\Throwable $e) {
                $this->columnMemo[$key] = false;
            }
        }

        return $this->columnMemo[$key];
    }

    /** Option titles of a select / radio / checkbox field (key => title); empty for other fields. */
    public function fieldOptions(int $fieldId): array
    {
        if (isset($this->fieldOptionsMemo[$fieldId])) {
            return $this->fieldOptionsMemo[$fieldId];
        }
        $options = [];
        try {
            $query   = $this->db->createQuery()->select('options')->from($this->db->quoteName('#__gridbox_fields'))->where('id = ' . $fieldId);
            $decoded = json_decode((string) $this->db->setQuery($query)->loadResult());
            foreach ((is_object($decoded) ? ($decoded->items ?? []) : []) as $item) {
                if (is_object($item) && isset($item->key)) {
                    $options[(string) $item->key] = (string) ($item->title ?? '');
                }
            }
        } catch (\Throwable $e) {
        }

        return $this->fieldOptionsMemo[$fieldId] = $options;
    }

    /** Exchange rate of the visitor's currency (prices are stored in the default currency). */
    public function rate(): float
    {
        return (float) ($this->currency()->rate ?? 1) ?: 1.0;
    }

    /** Symbol of the visitor's currency. */
    public function currencySymbol(): string
    {
        return trim((string) ($this->currency()->symbol ?? ''));
    }

    /** Decimals of the visitor's currency. */
    public function decimals(): int
    {
        return max(0, min(4, (int) ($this->currency()->decimals ?? 2)));
    }

    /**
     * Regular and current price of the cheapest option (product or variation), in the default
     * currency, and whether the options have different prices.
     *
     * @return array{0: float, 1: float, 2: bool}|null
     */
    private function priceValues(object $row, array $categories): ?array
    {
        $candidates = [['', (string) $row->price, (string) $row->sale_price]];
        $variations = json_decode((string) $row->variations);
        if (is_object($variations)) {
            foreach ($variations as $key => $variation) {
                if (is_object($variation)) {
                    $candidates[] = [(string) $key, (string) ($variation->price ?? ''), (string) ($variation->sale_price ?? '')];
                }
            }
        }

        $best   = null;
        $values = [];
        foreach ($candidates as [$variation, $price, $sale]) {
            if (!is_numeric($price) || (float) $price <= 0) {
                continue;
            }
            $current  = is_numeric($sale) && (float) $sale > 0 ? (float) $sale : $this->salePrice((float) $price, (int) $row->id, $variation, $categories);
            $values[] = $current;
            if ($best === null || $current < $best[1]) {
                $best = [(float) $price, $current];
            }
        }

        return $best === null ? null : [$best[0], $best[1], count(array_unique(array_map(fn ($v) => round($v, 2), $values))) > 1];
    }

    /**
     * Regular and current price, formatted (null when the product has no price).
     *
     * @return array{regular: string, price: string, sale: bool, from: bool}|null
     */
    private function prices(object $row, array $categories): ?array
    {
        $values = $this->priceValues($row, $categories);
        if ($values === null) {
            return null;
        }

        return [
            'regular' => $this->format($values[0]),
            'price'   => $this->format($values[1]),
            'sale'    => $values[1] < $values[0],
            'from'    => $values[2],
        ];
    }

    /**
     * Price after the store sales, computed from the regular price by one applicable sale: Gridbox 2
     * takes the first one (lowest id), Gridbox 3 the last one (DiscountCalculator::calculate).
     */
    private function salePrice(float $price, int $productId, string $variation, array $categories): float
    {
        $result = $price;
        foreach ($this->sales() as $sale) {
            if (empty($sale->discount)) {
                continue;
            }
            $applies = match ((string) $sale->applies_to) {
                '*'        => true,
                'category' => (bool) array_intersect_key($sale->catSet, array_flip($categories)),
                'product'  => isset($sale->prodSet[$productId . '|' . $variation]),
                default    => false,
            };
            if ($applies) {
                $result = $price - ($sale->unit === '%' ? $price * ((float) $sale->discount / 100) : (float) $sale->discount);
                if (!$this->gridbox3()) {
                    return $result;
                }
            }
        }

        return $result;
    }

    private function sales(): array
    {
        if ($this->sales !== null) {
            return $this->sales;
        }
        $this->sales = [];
        try {
            $db    = $this->db;
            $now   = $db->quote((new \DateTime('now', self::siteZone()))->format('Y-m-d H:i:s'));
            $null  = $db->quote($db->getNullDate());
            $query = $db->createQuery()
                ->select('*')
                ->from($db->quoteName('#__gridbox_store_sales'))
                ->where('published = 1')
                ->where('(publish_down = ' . $null . ' OR publish_down IS NULL OR publish_down >= ' . $now . ')')
                ->where('(publish_up = ' . $null . ' OR publish_up IS NULL OR publish_up <= ' . $now . ')')
                ->where('access IN (' . implode(',', $this->levels) . ')')
                ->order('id ASC');
            $this->sales = $db->setQuery($query)->loadObjectList('id') ?: [];
            if ($this->sales) {
                // the product / category maps of all sales in one query, indexed for O(1) checks
                foreach ($this->sales as $sale) {
                    $sale->catSet  = [];
                    $sale->prodSet = [];
                }
                $query = $db->createQuery()
                    ->select(['sale_id', 'item_id', 'variation'])
                    ->from($db->quoteName('#__gridbox_store_sales_map'))
                    ->where('sale_id IN (' . implode(',', array_map('intval', array_keys($this->sales))) . ')');
                foreach ($db->setQuery($query)->loadObjectList() ?: [] as $m) {
                    $sale = $this->sales[(int) $m->sale_id] ?? null;
                    if ($sale) {
                        $sale->catSet[(int) $m->item_id] = true;
                        $sale->prodSet[(int) $m->item_id . '|' . (string) $m->variation] = true;
                    }
                }
                $this->sales = array_values($this->sales);
            }
        } catch (\Throwable $e) {
            $this->sales = [];
        }

        return $this->sales;
    }

    /** The store currency the visitor sees (default, the language's, or the one picked in the currency switcher). */
    private function currency(): ?object
    {
        if ($this->currency !== false) {
            return $this->currency;
        }
        $this->currency = null;
        // Gridbox 3 keeps the currencies in a table of their own (the list of the store settings only
        // fed its one-time migration); before that migration, and in Gridbox 2, the store settings
        $list = [];
        $auto = false;
        if ($this->gridbox3()) {
            try {
                $list = $this->db->setQuery($this->db->createQuery()
                    ->select('*')
                    ->from($this->db->quoteName('#__gridbox_store_currencies'))
                    ->where('published = 1')
                    ->order('id ASC'))->loadObjectList() ?: [];
                $auto = !empty(json_decode((string) $this->apiKey('currency_settings'))->auto);
            } catch (\Throwable $e) {
                $list = [];
            }
        }
        $store = null;
        if (!$list) {
            try {
                $store = json_decode((string) $this->apiKey('store'));
            } catch (\Throwable $e) {
                return null;
            }
            if (!is_object($store)) {
                return null;
            }
            $list = is_object($store->currencies ?? null) ? array_values(array_filter((array) ($store->currencies->list ?? []), 'is_object')) : [];
            $auto = !empty($store->currencies->auto);
        }

        // the same choice as Gridbox (StoreHelper::setCurrency, Currencies::get): the default currency, the
        // first one of the page language (only with Associations on), the first one matching the switcher cookie
        $default  = null;
        foreach ($list as $item) {
            if (!empty($item->default)) {
                $default = $item;
                break;
            }
        }
        $currency = $default;
        if (Associations::isEnabled()) {
            $lang = $this->app->getLanguage()->getTag();
            foreach ($list as $item) {
                if (($item->language ?? '') === $lang) {
                    $currency = $item;
                    break;
                }
            }
        }
        $code = $this->app->getInput()->cookie->getString('gridbox-currency', '');
        if ($code !== '') {
            foreach ($list as $item) {
                if ((string) ($item->code ?? '') === $code) {
                    $currency = $item;
                    break;
                }
            }
        }

        $this->currency = $currency ?? (is_object($store->currency ?? null) ? $store->currency : null);

        // with automatic exchange rates Gridbox replaces the rate of every non-default currency with the
        // fetched one (Gridbox 3 only while the exchange rates service has a key)
        if ($this->currency && $this->currency !== $default && $auto && isset($this->currency->code)) {
            try {
                if ($this->gridbox3() && trim((string) $this->apiKey('exchangerates', true)) === '') {
                    return $this->currency;
                }
                $rates = json_decode((string) $this->apiKey('exchangerates_data'));
                $rate  = $rates->rates->{$this->currency->code} ?? null;
                if (is_numeric($rate) && (float) $rate > 0) {
                    $this->currency       = clone $this->currency;
                    $this->currency->rate = (float) $rate;
                }
            } catch (\Throwable $e) {
            }
        }

        return $this->currency;
    }

    /** Settings of a Gridbox service (#__gridbox_api); $published: only a published one (the column is new in Gridbox 3). */
    private function apiKey(string $service, bool $published = false): ?string
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('key'))
            ->from($this->db->quoteName('#__gridbox_api'))
            ->where($this->db->quoteName('service') . ' = ' . $this->db->quote($service));
        if ($published) {
            $query->where('published = 1');
        }

        return $this->db->setQuery($query)->loadResult();
    }

    /**
     * Gridbox 3 or later, by the version Joomla keeps for the component: its rules for sales, badges and
     * currencies differ from Gridbox 2's. Unknown = Gridbox 2's rules, as before.
     */
    private function gridbox3(): bool
    {
        if ($this->gridbox3 === null) {
            try {
                $manifest = json_decode((string) $this->db->setQuery($this->db->createQuery()
                    ->select($this->db->quoteName('manifest_cache'))
                    ->from($this->db->quoteName('#__extensions'))
                    ->where($this->db->quoteName('element') . ' = ' . $this->db->quote('com_gridbox'))
                    ->where($this->db->quoteName('type') . ' = ' . $this->db->quote('component')))->loadResult());
                $this->gridbox3 = version_compare((string) ($manifest->version ?? '0'), '3', '>=');
            } catch (\Throwable $e) {
                $this->gridbox3 = false;
            }
        }

        return $this->gridbox3;
    }

    public function format(float $price): string
    {
        $c        = $this->currency();
        $decimals = max(0, min(4, (int) ($c->decimals ?? 2)));
        $rate     = (float) ($c->rate ?? 1) ?: 1.0;
        $number   = number_format(round($price * $rate, $decimals), $decimals, (string) ($c->separator ?? '.'), (string) ($c->thousand ?? ' '));
        $symbol   = trim((string) ($c->symbol ?? ''));
        if ($symbol === '') {
            return $number;
        }

        return ($c->position ?? '') === 'left-currency-position' ? $symbol . "\u{00A0}" . $number : $number . "\u{00A0}" . $symbol;
    }

    // ---------------------------------------------------------------- links

    /** Link of a Gridbox page in an app, with the Itemid Gridbox would pick (GridboxHelper::getGridboxPageLinks). */
    public function pageLink(int $id, int $appId, int $categoryId): string
    {
        $itemId = $this->menuItem(fn ($q) => ($q['view'] ?? '') === 'page' && (int) ($q['id'] ?? 0) === $id);
        $link   = $appId > 0
            ? 'index.php?option=com_gridbox&view=page&blog=' . $appId . '&category=' . $categoryId . '&id=' . $id
            : 'index.php?option=com_gridbox&view=page&id=' . $id;
        if ($itemId === 0 && $appId > 0) {
            $itemId = $this->categoryItemid($appId, $categoryId);
        }

        return $link . '&Itemid=' . ($itemId ?: $this->defaultItemid());
    }

    public function categoryLink(int $appId, int $categoryId): string
    {
        $itemId = $this->categoryItemid($appId, $categoryId);

        return 'index.php?option=com_gridbox&view=blog&app=' . $appId . '&id=' . $categoryId . '&Itemid=' . ($itemId ?: $this->defaultItemid());
    }

    /** Menu item of the category, else of its nearest parent, else of the whole app. */
    private function categoryItemid(int $appId, int $categoryId): int
    {
        return $this->catItemids[$appId . ':' . $categoryId] ??= $this->findCategoryItemid($appId, $categoryId);
    }

    private function findCategoryItemid(int $appId, int $categoryId): int
    {
        $cats  = $this->categories();
        $id    = $categoryId;
        $guard = 0;
        while ($id > 0 && $guard++ < 50) {
            $found = $this->menuItem(fn ($q) => ($q['view'] ?? '') === 'blog' && (int) ($q['app'] ?? 0) === $appId && isset($q['id']) && (int) $q['id'] === $id);
            if ($found) {
                return $found;
            }
            $id = $cats[$id]->parent ?? 0;
        }

        return $this->menuItem(fn ($q) => ($q['view'] ?? '') === 'blog' && (int) ($q['app'] ?? 0) === $appId && (int) ($q['id'] ?? 0) === 0);
    }

    private function defaultItemid(): int
    {
        $home = $this->app->getMenu('site')->getDefault();

        return $home ? (int) $home->id : 0;
    }

    private function menuItem(callable $match): int
    {
        if ($this->menu === null) {
            // AbstractMenu::getItems() reads a deprecated user getter in Joomla 6: filter here
            $componentId = (int) ComponentHelper::getComponent('com_gridbox')->id;
            $lang        = $this->app->getLanguage()->getTag();
            $this->menu  = array_values(array_filter(
                $this->app->getMenu('site')->getMenu(),
                fn ($item) => (int) $item->component_id === $componentId && in_array((int) $item->access, $this->levels, true)
                    && in_array((string) $item->language, ['*', $lang], true) && (int) ($item->published ?? 1) === 1
            ));
        }
        foreach ($this->menu as $item) {
            if ($match($item->query ?? [])) {
                return (int) $item->id;
            }
        }

        return 0;
    }

    // ---------------------------------------------------------------- categories and apps

    /** @return array<int, object> every Gridbox category (id, title, parent, app_id, published, access, language) */
    public function categories(): array
    {
        if ($this->categories === null) {
            $query = $this->db->createQuery()
                ->select(['id', 'title', 'parent', 'app_id', 'published', 'access', 'language', 'image'])
                ->from($this->db->quoteName('#__gridbox_categories'))
                ->order('order_list ASC, id ASC');
            $this->categories = [];
            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
                $row->id     = (int) $row->id;
                $row->parent = (int) $row->parent;
                $row->app_id = (int) $row->app_id;
                $this->categories[$row->id] = $row;
            }
        }

        return $this->categories;
    }

    /**
     * Categories a visitor can reach (published, visible, whole parent chain too) in the given apps.
     *
     * @param int[] $apps
     *
     * @return array<int, object>
     */
    public function visibleCategories(array $apps): array
    {
        $lang = $this->app->getLanguage()->getTag();
        $all  = $this->categories();
        $ok   = fn ($c) => (int) $c->published === 1 && in_array((int) $c->access, $this->levels, true)
            && in_array((string) $c->language, ['*', $lang], true);
        $out  = [];
        foreach ($all as $id => $cat) {
            if (!in_array($cat->app_id, $apps, true) || !$ok($cat)) {
                continue;
            }
            $parent = $cat->parent;
            $guard  = 0;
            while ($parent > 0 && isset($all[$parent]) && $ok($all[$parent]) && $guard++ < 50) {
                $parent = $all[$parent]->parent;
            }
            if ($parent === 0) {
                $out[$id] = $cat;
            }
        }

        return $out;
    }

    /** @return int[] the category and its parents (the category first) */
    public function categoryPathIds(int $id): array
    {
        $cats  = $this->categories();
        $path  = [];
        $guard = 0;
        while ($id > 0 && isset($cats[$id]) && $guard++ < 50) {
            $path[] = $id;
            $id     = $cats[$id]->parent;
        }

        return $path;
    }

    /** Link of a Gridbox system page (search results) with the Itemid Gridbox would pick. */
    public function systemLink(int $id): string
    {
        $itemId = $this->menuItem(fn ($q) => ($q['view'] ?? '') === 'system' && (int) ($q['id'] ?? 0) === $id);

        return 'index.php?option=com_gridbox&view=system&id=' . $id . '&Itemid=' . ($itemId ?: $this->defaultItemid());
    }

    /** Names of the category and its parents, top first. */
    public function categoryPath(int $id): array
    {
        $cats  = $this->categories();
        $path  = [];
        $guard = 0;
        while ($id > 0 && isset($cats[$id]) && $guard++ < 50) {
            array_unshift($path, $cats[$id]->title);
            $id = $cats[$id]->parent;
        }

        return $path;
    }

    public function appTitle(int $appId): string
    {
        if ($appId === 0) {
            return $this->pagesTitle;
        }
        $this->loadApps();

        return $this->appTitles[$appId] ?? '';
    }

    public function appType(int $appId): string
    {
        $this->loadApps();

        return $this->appTypes[$appId] ?? '';
    }

    /** @return array<int, object> Gridbox apps (id, title, type) */
    public function apps(): array
    {
        $query = $this->db->createQuery()
            ->select(['id', 'title', 'type'])
            ->from($this->db->quoteName('#__gridbox_app'))
            ->order('order_list ASC, id ASC');

        return $this->db->setQuery($query)->loadObjectList('id') ?: [];
    }

    private function loadApps(): void
    {
        if ($this->appTitles) {
            return;
        }
        foreach ($this->apps() as $id => $app) {
            $this->appTitles[(int) $id] = (string) $app->title;
            $this->appTypes[(int) $id]  = (string) $app->type;
        }
    }

    // ---------------------------------------------------------------- images

    /** Intro image path (Gridbox stores uploaded field images by number). */
    public function introImage(string $image): string
    {
        $image = trim($image);
        if ($image === '' || !is_numeric($image)) {
            return $image;
        }
        $this->loadUploads([$image]);

        return $this->uploads[(int) $image] ?? '';
    }

    /** Paths of uploaded field images by number, loaded once for the ids not seen yet. */
    private function loadUploads(array $ids): void
    {
        $ids = array_values(array_filter(array_unique(array_map('intval', $ids)), fn ($id) => $id > 0 && !array_key_exists($id, $this->uploads)));
        if (!$ids) {
            return;
        }
        foreach ($ids as $id) {
            $this->uploads[$id] = '';
        }
        try {
            $query = $this->db->createQuery()
                ->select(['id', 'app_id', 'filename'])
                ->from($this->db->quoteName('#__gridbox_fields_desktop_files'))
                ->where('id IN (' . implode(',', $ids) . ')');
            foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $file) {
                $this->uploads[(int) $file->id] = 'components/com_gridbox/assets/uploads/app-' . (int) $file->app_id . '/' . $file->filename;
            }
        } catch (\Throwable $e) {
        }
    }

    /** Address of an image for the page (site-relative paths become root-relative, segments encoded). */
    public function imageUrl(string $image, bool $absolute = false): string
    {
        $image = trim($image);
        if ($image === '' || preg_match('#^([a-z][a-z0-9+.-]*:)?//#i', $image)) {
            return $image;
        }
        $image = preg_replace('/#.*$/', '', $image) ?? $image;
        // already under the installation folder (/shop/images/a.jpg): it is added below, not twice
        $base = Uri::root(true);
        if ($base !== '' && str_starts_with($image, $base . '/')) {
            $image = substr($image, strlen($base));
        }
        $parts = array_map(fn ($s) => rawurldecode($s), explode('/', ltrim($image, '/')));
        // a path that climbs out of its folder is not an image address; nor is one with control characters (also encoded: %00)
        if (in_array('..', $parts, true) || preg_match('/[\x00-\x1F]/', implode('/', $parts))) {
            return '';
        }
        $path = implode('/', array_map('rawurlencode', $parts));

        return ($absolute || $this->preview ? rtrim(Uri::root(), '/') : Uri::root(true)) . '/' . $path;
    }

    /** Gridbox compares publishing dates with the time of the site's time zone (DateHelper::make()). */
    private static function siteZone(): \DateTimeZone
    {
        try {
            return new \DateTimeZone((string) \Joomla\CMS\Factory::getApplication()->get('offset', 'UTC') ?: 'UTC');
        } catch (\Throwable $e) {
            return new \DateTimeZone('UTC');
        }
    }
}
