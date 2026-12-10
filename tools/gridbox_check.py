#!/usr/bin/env python3
"""Prices and badges of Better Search against Gridbox's own, on a test site with Gridbox 2 or 3.

    python3 -I tools/gridbox_check.py gbx-web 18091        # Gridbox 3
    python3 -I tools/gridbox_check.py gbx-zn-test 18098    # Gridbox 2

For one product: its prices in Better Search's live results are compared with Gridbox's own live search
(store.getLiveSearchData) as they are, with two overlapping sales (Gridbox 2: the first one counts,
Gridbox 3: the last one), and in a second currency picked by the visitor (Gridbox 3: its table of
currencies, Gridbox 2: the store settings). On Gridbox 3 an unpublished badge must not show. Every row
added or changed is put back at the end. Exit 1 when a check fails.
"""
import json
import re
import subprocess
import sys
import urllib.parse
import urllib.request

C, PORT = sys.argv[1], sys.argv[2]
BASE = f'http://localhost:{PORT}/index.php'

# SQL in the container with the site's own credentials (never printed); rows as JSON
PHP = r'''
require "/var/www/html/configuration.php"; $c = new JConfig;
$m = new mysqli($c->host, $c->user, $c->password, $c->db);
$m->query("SET SESSION sql_mode = ''"); // as Joomla: Gridbox writes zero dates
$out = [];
foreach (json_decode(stream_get_contents(STDIN)) as $sql) {
    $r = $m->query(str_replace("#__", $c->dbprefix, $sql));
    $out[] = $r === true ? $m->insert_id : $r->fetch_all(MYSQLI_ASSOC);
}
echo json_encode($out);
'''


def sql(*queries):
    res = subprocess.run(['docker', 'exec', '-i', C, 'php', '-r', PHP], input=json.dumps(queries),
                         capture_output=True, text=True)
    if res.returncode:
        sys.exit('SQL failed: ' + res.stdout[-300:] + res.stderr[-300:])
    return json.loads(res.stdout)


def q(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


def get(params, currency=''):
    req = urllib.request.Request(BASE + '?' + urllib.parse.urlencode(params))
    if currency:
        req.add_header('Cookie', 'gridbox-currency=' + currency)
    with urllib.request.urlopen(req, timeout=60) as r:
        return r.read().decode('utf-8')


def price(token):
    """One price as shown: digits with spaces, dots or commas; the last dot or comma followed by one
    or two digits is the decimal point, every other one separates thousands."""
    token = token.replace(' ', '')
    m = re.fullmatch(r'(.*?)[.,](\d{1,2})', token)
    whole, cents = (m.group(1), m.group(2)) if m else (token, '0')
    return round(float(re.sub(r'[.,]', '', whole) + '.' + cents), 2)


def numbers(html):
    text = re.sub(r'<[^>]+>', ' ', html).replace('\u00a0', ' ')
    return sorted(price(n) for n in re.findall(r'\d(?:[\d .,]*\d)?', text))


# shortcut: a price with 3 or 4 decimals reads as thousands ("1,234" = 1234); upgrade if a test shop shows them
assert numbers('123.45') == [123.45] and numbers('1234,56') == [1234.56] and numbers('200.00') == [200.0]
assert numbers('9 800,00 zł') == [9800.0] and numbers('1 691 zł netto') == [1691.0] and numbers('XB 297,50') == [297.5]
assert numbers('1.234,56') == [1234.56] and numbers('1,234.56') == [1234.56] and numbers('<del>12 645 zł</del> <b>11 001 zł</b>') == [11001.0, 12645.0]


def gridbox_prices(title, currency=''):
    html = get({'option': 'com_gridbox', 'task': 'store.getLiveSearchData', 'type': 'store-search', 'search': title}, currency)
    for row in re.split(r'(?=<a [^>]*class="ba-live-search-item-row|<div class="ba-live-search-product-row)', html):
        if f'aria-label="{title}"' in row:
            cell = re.search(r'class="ba-live-search-(?:item-price|product-price-cell)"(.*?)(?:ba-live-search-add-to-cart|</a>|$)', row, re.S)
            return numbers(cell.group(1)) if cell else []
    return None


def bs_card(pid, title, currency=''):
    clear_cache()
    data = json.loads(get({'option': 'com_ajax', 'plugin': 'bettersearch', 'group': 'system', 'format': 'json', 'task': 'live', 'q': title}, currency))
    html = data['data'][0]['html']
    m = re.search(r'<a [^>]*data-bs-id="%d".*?</a>' % pid, html, re.S)
    return m.group(0) if m else None


def bs_prices(card):
    m = re.search(r'class="bs-price">(.*?)</span></span>(?:</a>|$)', card, re.S)
    return numbers(re.sub(r'<span class="bs-sr">.*?</span>', '', m.group(1))) if m else []


def clear_cache():
    subprocess.run(['docker', 'exec', C, 'sh', '-c', 'rm -rf /var/www/html/cache/plg_system_bettersearch /var/www/html/administrator/cache/plg_system_bettersearch'], check=True)


failures = []


def check(name, ok, detail=''):
    print(('ok   ' if ok else 'FAIL ') + name + (f'  ({detail})' if detail else ''))
    if not ok:
        failures.append(name)


version = sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) v FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0]['v']
gb3 = int(version.split('.')[0]) >= 3
print(f'{C}: Gridbox {version}')

# a product with a price, no sale of its own, no variations, a title of its own, which both searches find
cands = sql("SELECT p.id, p.title FROM #__gridbox_pages p JOIN #__gridbox_store_product_data d ON d.product_id = p.id"
            " JOIN #__gridbox_app a ON a.id = p.app_id AND a.type = 'products'"
            " WHERE p.published = 1 AND d.price + 0 > 100 AND d.sale_price = '' AND d.variations IN ('', '{}', '[]')"
            " AND (SELECT COUNT(*) FROM #__gridbox_pages t WHERE t.title = p.title) = 1 ORDER BY p.id LIMIT 40")[0]
undo = []


def restore(n=None):
    """Puts back the last n changes (all by default), each on its own: one that fails does not stop the others."""
    while undo and (n is None or n > 0):
        try:
            sql(undo[-1])
        except SystemExit as e:
            print(f'NOT RESTORED: {undo[-1]}  ({e})')
            failures.append('restore')
        undo.pop()
        n = None if n is None else n - 1


try:
    # the shop's own sales are switched off for the check
    own = [r['id'] for r in sql("SELECT id FROM #__gridbox_store_sales WHERE published = 1")[0]]
    if own:
        undo.append(f"UPDATE #__gridbox_store_sales SET published = 1 WHERE id IN ({','.join(own)})")
        sql(f"UPDATE #__gridbox_store_sales SET published = 0 WHERE id IN ({','.join(own)})")
    product = None
    for c in cands:
        pid, title = int(c['id']), c['title']
        card = bs_card(pid, title)
        if card and gridbox_prices(title) and '"' not in title:
            product = (pid, title)
            break
    if not product:
        sys.exit('no product found by both searches')
    pid, title = product
    print(f'product {pid} "{title}"')

    base = gridbox_prices(title)
    check('prices as Gridbox', bs_prices(bs_card(pid, title)) == base, f'gridbox {base}')

    # two sales for every product: 10 % (lower id) and 30 % (higher id)
    cols = ', order_list' if gb3 else ''
    vals = ', 0' if gb3 else ''
    for d in (10, 30):
        sid = sql(f"INSERT INTO #__gridbox_store_sales (title, published, applies_to, discount, unit, access, publish_up, publish_down{cols})"
                  f" VALUES ('bs-check {d}', 1, '*', '{d}', '%', 1, '0000-00-00 00:00:00', '0000-00-00 00:00:00'{vals})")[0]
        undo.append(f"DELETE FROM #__gridbox_store_sales WHERE id = {sid}")
    sale = gridbox_prices(title)
    expected = round(base[-1] * (0.7 if gb3 else 0.9), 2)
    check('overlapping sales as Gridbox', bs_prices(bs_card(pid, title)) == sale, f'gridbox {sale}')
    check(f'Gridbox applies the {"last" if gb3 else "first"} sale', abs(min(sale) - expected) < 1, f'{min(sale)} vs {expected}')  # the shop may show no decimals
    restore(2)

    # a second currency, picked in the switcher: 1 PLN = 0.25 XBS
    if gb3:
        cid = sql("INSERT INTO #__gridbox_store_currencies (published, title, symbol, code, position, thousand, `separator`, decimals, `default`, rate, language, order_list)"
                  " VALUES (1, 'bs-check', 'XB', 'XBS', 'left-currency-position', ' ', ',', 2, 0, '0.25', '*', 99)")[0]
        undo.append(f"DELETE FROM #__gridbox_store_currencies WHERE id = {cid}")
    else:
        store = sql("SELECT `key` FROM #__gridbox_api WHERE service = 'store'")[0][0]['key']
        data = json.loads(store)
        data['currencies']['list'].append({'symbol': 'XB', 'code': 'XBS', 'position': 'left-currency-position', 'thousand': ' ',
                                           'separator': ',', 'decimals': '2', 'default': False, 'rate': 0.25, 'title': 'bs-check', 'language': '*'})
        undo.append(f"UPDATE #__gridbox_api SET `key` = {q(store)} WHERE service = 'store'")
        sql(f"UPDATE #__gridbox_api SET `key` = {q(json.dumps(data, ensure_ascii=False))} WHERE service = 'store'")
    money = gridbox_prices(title, 'XBS')
    card = bs_card(pid, title, 'XBS')
    check('second currency as Gridbox', bs_prices(card) == money and money == [round(base[-1] * 0.25, 2)], f'gridbox {money}, bs {bs_prices(card)}')
    check('symbol of the second currency', 'XB' in re.sub(r'<[^>]+>', ' ', card or ''))
    restore(1)

    # a badge of the product, unpublished (Gridbox 3) / always shown (Gridbox 2, no such column)
    bid = sql("INSERT INTO #__gridbox_store_badges (title, color, type" + (', published, order_list' if gb3 else '') + ")"
              " VALUES ('BsCheckBadge', '#123456', ''" + (', 0, 99' if gb3 else '') + ")")[0]
    undo.append(f"DELETE FROM #__gridbox_store_badges WHERE id = {bid}")
    mid = sql(f"INSERT INTO #__gridbox_store_badges_map (badge_id, product_id, order_list) VALUES ({bid}, {pid}, 0)")[0]
    undo.append(f"DELETE FROM #__gridbox_store_badges_map WHERE id = {mid}")
    shown = 'BsCheckBadge' in (bs_card(pid, title) or '')
    check('unpublished badge hidden' if gb3 else 'badge shown', shown != gb3)
    if gb3:
        sql(f"UPDATE #__gridbox_store_badges SET published = 1 WHERE id = {bid}")
        check('published badge shown', 'BsCheckBadge' in (bs_card(pid, title) or ''))
finally:
    restore()
    clear_cache()

print('all checks passed' if not failures else f'{len(failures)} failed')
sys.exit(1 if failures else 0)
