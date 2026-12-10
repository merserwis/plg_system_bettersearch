// The page script of Better Search on a test site with Gridbox 2 or 3, in a headless browser.
//
//   NODE_PATH=<dir with playwright-core> CHROME=<headless_shell> node tools/gridbox_browser_check.mjs gbx-web 18091
//
// On the results page: the microphone sits inside the search field, apart from the magnifier; a click on
// the magnifier (Gridbox 2: <i>, Gridbox 3: <svg>) opens the results of the typed words; "Add to cart"
// of a result puts the product into Gridbox's cart and its count in the cart element grows (Gridbox 2:
// app.storeCart, Gridbox 3: PluginCart). Gridbox 3 pages of the test site have no search field and no
// cart: they are added as Gridbox 3 renders them. For the run voice search is on and Joomla's strict
// routing off (it redirects every POST, Gridbox's own included); both are put back. Exit 1 on a failure.
import { execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';

const { chromium } = createRequire(process.env.NODE_PATH + '/')('playwright-core');
const [C, PORT] = process.argv.slice(2);
const SITE = `http://localhost:${PORT}`;

// SQL in the container with the site's own credentials (never printed); rows as JSON
const PHP = `require "/var/www/html/configuration.php"; $c = new JConfig;
$m = new mysqli($c->host, $c->user, $c->password, $c->db); $out = [];
foreach (json_decode(stream_get_contents(STDIN)) as $sql) {
    $r = $m->query(str_replace("#__", $c->dbprefix, $sql)); $out[] = $r === true ? true : $r->fetch_all(MYSQLI_ASSOC);
}
echo json_encode($out);`;
const sql = (...q) => JSON.parse(execFileSync('docker', ['exec', '-i', C, 'php', '-r', PHP], { input: JSON.stringify(q) }));
const esc = (s) => "'" + s.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const clearCache = () => execFileSync('docker', ['exec', C, 'sh', '-c',
    'rm -rf /var/www/html/cache/plg_system_bettersearch /var/www/html/administrator/cache/plg_system_bettersearch']);

const failures = [];
const check = (name, ok, detail = '') => {
    console.log((ok ? 'ok   ' : 'FAIL ') + name + (detail ? `  (${detail})` : ''));
    if (!ok) failures.push(name);
};

const [[{ v: version }], [bs], [sef]] = sql(
    "SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) v FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'",
    "SELECT extension_id id, params FROM #__extensions WHERE element = 'bettersearch' AND folder = 'system'",
    "SELECT extension_id id, params FROM #__extensions WHERE element = 'sef' AND folder = 'system'");
const gb3 = parseInt(version, 10) >= 3;
console.log(`${C}: Gridbox ${version}`);
// a product with a price, no variations and stock
const [[product]] = sql("SELECT p.id FROM #__gridbox_pages p JOIN #__gridbox_store_product_data d ON d.product_id = p.id"
    + " JOIN #__gridbox_app a ON a.id = p.app_id AND a.type = 'products' WHERE p.published = 1 AND d.price + 0 > 0"
    + " AND d.variations IN ('', '{}', '[]') AND (d.stock = '' OR d.stock + 0 > 5) ORDER BY p.id LIMIT 1");

const set = (row, change) => {
    const params = JSON.parse(row.params || '{}');
    Object.assign(params, change);
    return `UPDATE #__extensions SET params = ${esc(JSON.stringify(params))} WHERE extension_id = ${row.id}`;
};
const undo = [`UPDATE #__extensions SET params = ${esc(bs.params)} WHERE extension_id = ${bs.id}`];
const setup = [set(bs, { voice_search: 'all' })];
if (sef) {
    undo.push(`UPDATE #__extensions SET params = ${esc(sef.params)} WHERE extension_id = ${sef.id}`);
    setup.push(set(sef, { strictrouting: '0' }));
}

const browser = await chromium.launch({ executablePath: process.env.CHROME });
try {
    sql(...setup);
    clearCache();
    // not a bot to the statistics (a headless browser is one): the cart addition is counted for the query
    const page = await browser.newPage({ viewport: { width: 1400, height: 900 },
        userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36' });
    // headless Chrome has no speech service: a recogniser that is there is enough for the microphone to show
    await page.addInitScript(() => {
        window.SpeechRecognition = window.webkitSpeechRecognition = function () {};
    });
    const results = `${SITE}/index.php?option=com_gridbox&view=system&id=7&query=sonel`;
    const open = async () => {
        await page.goto(results, { waitUntil: 'load' });
        if (gb3 && !(await page.$('.ba-search-wrapper input'))) {
            // Gridbox 3's search field (Search::buildHtml) and cart (Cart, HasCartButtonTrait, initCart.js)
            await page.evaluate(() => {
                document.body.insertAdjacentHTML('afterbegin',
                    '<div class="ba-item-store-search ba-item" id="item-bstest" style="width:420px;margin:20px">'
                    + '<div class="ba-search-wrapper ba-border-reset ba-shadow-reset">'
                    + '<input type="text" placeholder="Search" aria-label="Search" class="ba-border ba-shadow" style="width:100%;height:40px;padding:0 12px"'
                    + ' data-search-url="' + location.pathname + '?option=com_gridbox&view=system&id=7&query=">'
                    + '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="right:10px">'
                    + '<circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></div></div>'
                    + '<div class="ba-item-cart ba-item" id="item-bscart"><div class="ba-button-wrapper">'
                    + '<a class="ba-border ba-shadow ba-border-reset ba-shadow-reset" role="button" tabindex="0" data-url="/">'
                    + '<div class="ba-badge-count ba-flex-center" data-products-count="0"><svg width="24" height="24"></svg></div></a></div></div>');
                app.modules.initCart = { data: { layout: 'lightbox', desktop: { view: { subtotal: false, empty: false } } }, selector: 'item-bscart' };
                const s = document.createElement('script');
                s.src = '/media/com_gridbox/site/libraries/modules/initCart.js';
                document.body.appendChild(s);
            });
            await page.waitForFunction(() => typeof PluginCart !== 'undefined');
        }
        // the microphone of each field is placed when the script sees it
        await page.waitForSelector('.ba-search-wrapper .bs-voice', { state: 'attached', timeout: 5000 }).catch(() => {});
    };

    await open();
    const field = await page.evaluateHandle(() => [...document.querySelectorAll('.ba-search-wrapper input')]
        .find((i) => i.checkVisibility({ visibilityProperty: true }) && i.getBoundingClientRect().width > 0));
    const icon = await page.evaluateHandle((f) => f && f.parentNode.querySelector(':scope > i, :scope > svg'), field);
    check('a visible Gridbox search field with its magnifier', !!(await field.evaluate((f) => f)) && !!(await icon.evaluate((i) => i)),
        await icon.evaluate((i) => i && i.tagName));

    // the microphone: inside the field, its icon centred in the button, apart from the magnifier
    const boxes = await page.evaluate((f) => {
        const b = f.parentNode.querySelector('.bs-voice');
        if (!b || b.hidden) {
            return null;
        }
        const r = (el) => el.getBoundingClientRect().toJSON();
        return { field: r(f), mic: r(b), svg: r(b.querySelector('svg')), icon: r(f.parentNode.querySelector(':scope > i, :scope > svg')) };
    }, field);
    check('microphone shown in the field', !!boxes);
    if (boxes) {
        const { field: f, mic, svg, icon: ic } = boxes;
        const mid = (r) => [r.left + r.width / 2, r.top + r.height / 2];
        check('microphone inside the field', mic.left >= f.left && mic.right <= f.right && mic.top + mic.height / 2 > f.top && mic.top + mic.height / 2 < f.bottom, `mic ${Math.round(mic.top)}-${Math.round(mic.bottom)}, field ${Math.round(f.top)}-${Math.round(f.bottom)}`);
        check('microphone icon centred in its button', Math.abs(mid(svg)[0] - mid(mic)[0]) < 2 && Math.abs(mid(svg)[1] - mid(mic)[1]) < 2,
            `svg ${mid(svg).map(Math.round)} button ${mid(mic).map(Math.round)}`);
        check('microphone apart from the magnifier', mic.right <= ic.left + 1 || mic.left >= ic.right - 1, `mic ${Math.round(mic.left)}-${Math.round(mic.right)}, magnifier ${Math.round(ic.left)}-${Math.round(ic.right)}`);
    }

    // a click on the magnifier opens the results of the typed words
    await field.evaluate((f) => f.focus());
    await page.keyboard.type('metrel');
    await Promise.all([
        page.waitForURL(/query=metrel/, { timeout: 10000 }).catch(() => {}),
        icon.evaluate((i) => i.querySelector('circle, line') ? i.querySelector('circle').dispatchEvent(new MouseEvent('click', { bubbles: true }))
            : i.dispatchEvent(new MouseEvent('click', { bubbles: true }))),
    ]);
    check('magnifier opens the results', /query=metrel/.test(page.url()), page.url().replace(SITE, ''));

    // "Add to cart" of a result: the count of Gridbox's cart grows
    await open();
    const count = () => page.evaluate(() => Number(document.querySelector('.ba-item-cart [data-products-count]')?.dataset.productsCount ?? -1));
    const before = await count();
    await page.evaluate((id) => {
        document.querySelector('.bettersearch-results[data-query]').insertAdjacentHTML('afterbegin', `<button type="button" id="bs-cart-test" data-bs-cart="${id}" data-bs-id="${id}">Add</button>`);
    }, product.id);
    await page.$eval('#bs-cart-test', (b) => b.click());
    await page.waitForFunction(() => document.querySelector('#bs-cart-test').textContent !== 'Add', null, { timeout: 15000 }).catch(() => {});
    const label = await page.textContent('#bs-cart-test');
    await page.waitForFunction((b) => Number(document.querySelector('.ba-item-cart [data-products-count]')?.dataset.productsCount) > b, before, { timeout: 15000 }).catch(() => {});
    check('cart count after "Add to cart"', (await count()) === before + 1, `${before} -> ${await count()}`);
    check('the button says the product was added', label.startsWith('✓'), label);
    // the cart Gridbox opened for this browser in this run: a row of an earlier run cannot count
    const cart = Number((await page.context().cookies()).find((c) => c.name === 'gridbox_store_cart')?.value) || 0;
    const [rows] = cart ? sql(`SELECT query FROM #__bettersearch_carts WHERE cart_id = ${cart} AND item_id = ${product.id}`) : [[]];
    check('the addition counted for the query', rows.length === 1 && rows[0].query === 'sonel', `cart ${cart}`);
} finally {
    await browser.close();
    sql(...undo);
    clearCache();
}
console.log(failures.length ? `${failures.length} failed` : 'all checks passed');
process.exit(failures.length ? 1 : 0);
