# Better Search for Balbooa Gridbox (Joomla 6 Package)

[![Joomla Version](https://img.shields.io/badge/Joomla-6.x-blue?style=for-the-badge&logo=joomla)](https://www.joomla.org)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%20--%208.5-777BB4?style=for-the-badge&logo=php)](https://www.php.net)
[![Gridbox](https://img.shields.io/badge/Balbooa%20Gridbox-2.20.3.1%20(Store)-orange?style=for-the-badge)](https://www.balbooa.com/joomla-gridbox)
[![Version](https://img.shields.io/badge/Release-v2.0.0-brightgreen?style=for-the-badge)](https://github.com/merserwis/plg_system_bettersearch/releases)
[![License](https://img.shields.io/badge/License-GPL--3.0-green?style=for-the-badge)](https://www.gnu.org/licenses/gpl-3.0.html)

A native Joomla 6 extension that replaces the **Balbooa Gridbox store search** — the live results under the search fields and the search results page — with a search that finds products **the way shoppers type them**, from its own index.

Out of the box, Gridbox splits the query into words and looks for each of them separately. A model code typed differently than in the product name is not found or finds unrelated products: on a measurement equipment store `MI3155` finds one product, `MI-3155` another one, and `MI 3155` a dozen meters that contain “mi” somewhere. Better Search treats **`MI 3155`, `MI3155`, `MI-3155` and `mi.3155` as the same product**, even when the description writes only one of these forms — and lets the shop owner decide what comes first.

---

## ⚡ Key Highlights & Capabilities

* **Model codes match however they are typed:** Neighbouring parts of a code are joined (`MI 3155` → `mi3155`, `MPI 530` → `mpi530`) and compared with the product text without spaces, dashes or dots. A short word after another one is its ending written apart: `eurotest xd` finds *EurotestXD*.
* **Own search index:** Names, product codes (also of variants), chosen product fields, categories with their parent categories, tags and — with a much lower weight — intro texts, meta data and the text of the product page. Descriptions use a MySQL full-text index when the server allows it.
* **Always up to date, without cron:** Gridbox saves products without notifying other extensions. The plugin compares a signature of every product (name, save time, categories, codes, prices, stock, fields, tags) with the index **after the page has been sent** to the visitor, and indexes new and changed products in batches. Publishing, access and dates are checked live, so they need no reindex.
* **Shoppers' habits in six languages:** word endings — Polish always, plus English, German, French, Czech or Dutch by the language of the site (`mierników` → *miernik*, `Messgeräten` → *Messgerät*, `appareils` → *appareil*), typo correction (`eurotset` → *eurotest*, `miernk` → *miernik*), synonyms (`multimetr, miernik uniwersalny`; one-way `rcd => wyłącznik różnicowoprądowy`), ignored words (a built-in list per language), partial matches with a note when no product has all the words.
* **Manual ranking:** **Query rules** pin products to the top of chosen queries **in the order you set** (drag and drop) or hide them; the query is matched exactly, by its start or anywhere, and spaces or dashes in it do not matter. **Product boosts** and **category boosts** move products up or down in every search.
* **Exclusions:** excluded categories (with or without their subcategories), excluded products, products out of stock shown normally, at the end or hidden. Subscription add-ons hidden by Gridbox stay hidden.
* **Explainable relevance:** weights per field (code, name, fields, categories, descriptions), a factor for words with digits, popularity (page views) and a cut-off of weak matches. The **test console** shows every result with its score and the reasons.
* **Relevance tests (new in 1.9.0):** the searches that must keep working, with the products they must (or must not) find among the first N results. One button runs them all with the settings of the page — also unsaved ones — and compares them with the saved settings: what a change of the weights, synonyms or ignored words would break, before it is saved. **+ Test** beside a result of the test console keeps that result as a test.
* **Live results under every Gridbox search field:** categories matching the query, products grouped by app (store, blog…), price, category, code, availability, short description, a *show all results* button; keyboard navigation (arrows, Enter, Escape) and ARIA combobox semantics; a **full-screen search on phones** with its own field — the keyboard opens with the first tap (fixed in 1.1.0).
* **Appearing effects (new in 1.1.0):** the panel fades in, slides up or down, zooms, flips down or unrolls from the top; the results inside it fade in, rise, slide in, zoom or sharpen from blur, one after another — each with its own duration and delay. Visitors who ask their system for less motion see none.
* **Live preview in the settings (new in 1.1.0):** the live results and the results page rendered from the settings in the form, before you save — real products, at desktop, tablet and phone width.
* **Results page in the Gridbox results element:** category and app filters with counts, sorting (best match, name, price, newest, most viewed), page numbers and/or *load more*, grid or list. Gridbox does no search work on that page at all.
* **Full visual control:** width (as the field / at least / fixed), height, alignment and distance of the live results; list or grid; image left / right / top, size, proportions, fit, shape and background; columns for desktop / tablet / phone; card colours, border, radius, padding, shadow and hover effect; text alignment; what each result shows; every text shown on the site.
* **SEO of the results page (new in 1.3.0):** robots `noindex, follow` by default, a canonical address of the query alone (no sorting, filters, page numbers or tracking parameters — it also replaces a theme's canonical that points to the home page), a title and meta description with the query and the number of results, schema.org `SearchResultsPage` with the products listed, `rel="nofollow"` on sorting, filter and page links, an OpenSearch description (browsers can search the shop from the address bar), `X-Robots-Tag: noindex` on the search endpoints, an optional WebSite SearchAction on the home page.
* **6 languages:** English (default), German, Polish, French, Czech and Dutch — chosen automatically by the language of the administrator (settings) and of the site (texts shown to shoppers); any other language falls back to English, text by text. Right-to-left layouts are supported.
* **Prices like in the store:** sale prices, active store sales and variations (“from …”), in the currency picked in Gridbox's currency switcher, formatted like Gridbox.
* **Fast WebP thumbnails:** a 64 px result image is a ~1.5 KB WebP copy instead of a full-size photo — made once, kept on the server, EXIF rotation and transparency preserved.
* **Old names through redirects (new in 1.6.3):** when a product is replaced and its address is redirected to the new one (Joomla *Redirects*), a search for the old name finds the new product with the badge **“Replaced”** (the old name on hover); chains of redirects are followed.
* **Staff left out of the statistics (new in 1.6.2):** IP addresses, networks or `10.48.*` patterns (also behind Cloudflare) and chosen user groups are not counted in statistics, conversions and the e-mail report.
* **Search statistics:** most searched queries, **queries without results** (what shoppers miss) and recent ones — no personal data. **(1.4.0)** Each query without results has two buttons: *Synonym* (the phrase will also find another word) and *Redirect* (the phrase opens a page).
* **Synonym and redirect editors (new in 1.4.0):** a table editor for the synonym dictionary (two-way groups or one-way “also finds”) and for **redirects** — a phrase (written in any way) that opens a chosen page, e.g. a brand page, instead of the results; the live results show it as the first option. Both can still be edited as text.
* **Suggestions (new in 1.4.0):** popular searches that start like the typed text above the live results, and **“Did you mean…”** when nothing is found — from what other shoppers searched successfully.
* **Filters beside the results (new in 1.4.0):** brand (any Gridbox list field), price from–to in the visitor's currency (current price after sales), *sale only*, *in stock only* — with counts, as a sidebar (folded on phones) or above the results; plain links and a GET form, works without JavaScript.
* **Filters of technical data (new in 1.11.0):** maximum voltage, IP rating, measurement category, operating temperature and temperature measuring range, read from the product's table of technical data by its row labels and column headers (a supply voltage, a surge or a fuse rating is not the rating of the instrument), with a preview of what is read before they are switched on.
* **To improve (new in 1.9.0):** phrases with results but no clicks — shoppers saw products on the results page and opened none (only clicks on the results page count) — with a button to pin the right product, and **synonym suggestions** from shoppers who reworded a search without results and then found what they looked for (kept only in the shopper's browser tab, nothing personal).
* **Conversions (new in 1.4.0):** clicks on results and products put into the cart after such a click, per query and per product, with click and cart rates (a first-party cookie links the cart to the query; no personal data).
* **Google Search Console (new in 1.4.0):** the queries people use on Google, fetched daily with a service account or imported from a CSV export, next to what this search finds for them — queries with no results here first, with the same synonym and redirect buttons.
* **Instant reindex (new in 1.4.0):** saving, publishing or trashing a page or product in Gridbox updates the index right after that request.
* **A module for any place:** `mod_bettersearch` — a search field with the same live results, for places without a Gridbox search element.
* **Help where you need it (1.4.1):** a “?” beside every option shows its description on hover, click or keyboard focus.
* **Technical values (new in 1.5.0):** values with a unit are compared as numbers, not as words — `1000 V` = `1 kV` = `1000V`, `200 GΩ`, `50 Hz`, `CAT IV` = `kat. IV`, `IP67`; a range in the query (`-20…50 °C`) finds the products whose range covers it (`-20…+60 °C`). `5 kV` no longer finds `2,5 kV`.
* **Featured products (new in 1.5.0):** a rule with the action *Feature* puts chosen products at the top of chosen phrases (e.g. your own meter first for “miernik uniwersalny”) and marks them with a badge, a frame and a tint.
* **Pages too (new in 1.5.0):** single Gridbox pages (services, contact, about us; Pages and single-page apps) are found as their own group “Pages”; single pages can be excluded.
* **Voice search (new in 1.7.0, off by default):** a microphone at the end of every search field — the visitor says what they are looking for and the spoken words are searched (live results, or the results page at once). On all devices or **on mobile devices only** (phones and tablets, recognised by the device, not by the width of the window). Uses the speech recognition of the browser (Chrome, Edge, Safari, Samsung Internet); where the browser cannot do it (Firefox, a site without HTTPS), no microphone is shown.
* **Recent searches (new in 1.5.0):** a click into an empty search field lists the visitor's last searches — kept only in the visitor's browser, removable one by one or all at once.
* **Availability and delivery time (new in 1.5.0, off by default):** in stock / last items / out of stock from the Gridbox stock, optionally the quantity, and the delivery time from a product field or a text for products in and out of stock.
* **“Add to cart” and “Ask for a quote” (new in 1.5.0, off by default):** one click puts a product into the Gridbox cart from the results (products with variants get “Choose options”); “Ask for a quote” opens your contact page or an e-mail with the product named — for products without a price, out of stock, or all.
* **E-mail report (new in 1.5.0):** every week, two weeks or month: searches compared with the period before, the most searched phrases with their change, phrases without results, phrases that led to the cart and — **since 1.6.11** — the orders placed on the site with their cart value and the orders that came from the search; preview and “send now” in the settings — **for any period since 1.6.2** (calendar from – to, last 7 / 30 days, previous or this month, this year).
* **Sortable Search Console table (new in 1.5.0):** sort the Google queries by query, clicks, impressions, CTR, position or results here; filter them and show up to 1 000.
* **Themes (new in 1.6.0):** five modern looks — Minimal, Soft, Glass, Dark and Bold — beside the unchanged **Basic** look, chosen from a gallery with miniatures; a **visual theme editor** (colours, corners, shadows, hover effects, font, buttons, glass blur) and a **CSS editor** for each theme, both with the live preview.
* **Order of the result sections (new in 1.6.1):** drag categories, each app (store, blog…) and pages into the order you want in the live results; optionally group the results page the same way.
* **Basic and advanced settings (new in 1.6.0):** a switch above the tabs shows only the settings most sites need, or all of them.
* **Administrator menu entry:** *Better Search for Gridbox* appears in the Joomla 6 administrator menu: a control panel, a quick setup and a page for each tool (see *The Administrator*).

---

## 🛠️ How It Works

```mermaid
flowchart LR
    A[Visitor types in a<br/>Gridbox search field] --> B{bettersearch.js<br/>takes over the field}
    B -->|typing| C[com_ajax: live results<br/>from the index]
    B -->|Enter / show all| D[Gridbox search<br/>results page]
    D --> E{onAfterRoute<br/>after Gridbox}
    E --> F[Query taken from Gridbox:<br/>no Gridbox search work]
    F --> G{onAfterRender<br/>after Gridbox}
    G --> H[Results, filters and sorting<br/>in the Gridbox results element]
    H -.after the response.-> I[onAfterRespond: index<br/>checked and updated]
```

1. **Index.** `#__bettersearch_items` keeps, per Gridbox page, the words of each field and the same text with every separator removed. Neighbouring parts of model codes are also stored joined and split (`MI3155` → *mi*, *3155*, *mi3155*).
2. **Query.** Technical values (`1 kV`, `IP67`, `-20…50 °C`) are taken out and compared as numbers with the values read from each product (*v=1000*, *ip=67*, *c=-20..50*). The rest is cut into groups — parts of a model code form one group — and each group gets its alternatives (synonyms, word stem, a joined ending). Every group must be found; candidates come from one SQL query, the ranking is computed in PHP.
3. **Fallbacks.** Nothing found: the parts of a code as separate words → typo correction against the words of the index → products with most of the words (with a note).
4. **Rules.** Pinned products of matching rules go first in the set order, hidden ones are removed, boosts and exclusions apply, then the chosen sorting.
5. **Live results.** The script listens in the capture phase, so Gridbox's own live search never runs; results come from `com_ajax` and are cached per query, visitor access levels, language, device and currency.
6. **Results page.** The plugin runs **after Gridbox** in `onAfterRoute` (Gridbox's redirect to the SEF address keeps the query) and empties the query for Gridbox; in `onAfterRender` (again after Gridbox) it puts its own block into the Gridbox results element and the query into the Gridbox headline.

Gridbox files and tables are never modified. The plugin writes only its own tables (index, state, statistics) and the thumbnails in `media/plg_system_bettersearch/thumbs`. Disabling the plugin restores the Gridbox search instantly.

---

## 🧭 The Administrator

Everything is under **Components → Better Search for Gridbox** (the plugin's own form opens only when the component is off):

| Page | What is there |
|---|---|
| **Control Panel** | The tools as tiles in sections, each with a dot that says whether it is on; the state of the search (version, pages in the index and waiting) and shortcuts: quick setup, configuration, update the index, test a search, clear the cache, open Gridbox. |
| **Quick Setup** | 15 switches, each *recommended* or *optional*; *Turn on the recommended* leaves the optional ones as they are; only the switches you change are saved. |
| **Index** | Index status and the buttons (update, rebuild, clear the caches, remove small images) · Indexing (apps, pages, automatic check, cache) · What is indexed. |
| **Search Engine** | Test console · Relevance tests · Matching (typos, word endings, partial matches, ignored words) · Ranking weights · Synonyms and redirects. |
| **Rules** | Pinned and hidden products, boosts, exclusions. |
| **Live Results** · **Results Page** · **Appearance** | What they show, how they look and move, with the live preview of unsaved changes; themes and the editors. |
| **Statistics** | Search statistics and conversions · To improve (results but no clicks, synonym suggestions) · Collecting · E-mail report · Google Search Console. |
| **Products** (with a store) | Badges, availability and delivery time, add-to-cart and quote buttons. |
| **Configuration** | *Voice search*, *SEO*, *Texts & images*, *Settings file*, *General* — one page, a vertical tab each. |

The settings are the plugin's own (`#__extensions`), saved through Joomla's plugin model: a page saves only its own settings and keeps all the others. After installing, updating and saving a message asks to **check on the site itself** that what was changed works as it should.

---

## 🚀 Installation & Package Structure

1. Download `pkg_bettersearch-1.6.5.zip` from [Releases](https://github.com/merserwis/plg_system_bettersearch/releases).
2. In the Joomla administrator go to **System → Install → Extensions** and upload the package.
3. On a fresh install the plugin is **enabled automatically**; an update keeps whatever you chose before. If Balbooa Gridbox is not installed, the installer says so in a notice.
4. Open **Better Search for Gridbox** in the administrator menu (or *System → Plugins → System - Better Search for Gridbox*).
5. On the **Search engine** tab choose the **product fields to search** (manufacturer, model, parameters). Leave out fields shared by many products, such as contact persons — every product would match their names.
6. On the **Index** page click **Update index** (or the *Update index* button in the top bar). The index is also built automatically on the first visits (in batches of 300 products, the next batch half a minute later) and kept up to date afterwards.

| Extension | Type | Purpose |
|---|---|---|
| `plg_system_bettersearch` | System plugin | Index, live results, results page, administrator tools. |
| `com_bettersearch` | Administrator component | The administrator: control panel, quick setup and the pages of the settings (Components → Better Search for Gridbox). |
| `mod_bettersearch` | Site module | A search field with the live results, e.g. in a Gridbox *Joomla Module* element. |
| `pkg_bettersearch` | Package | Installs and updates all three in one step. |

Uninstalling the package removes all three extensions and the plugin's tables (index, state, statistics).

**Updates:** the package registers the update server `https://raw.githubusercontent.com/merserwis/plg_system_bettersearch/main/update.xml`, so new releases appear in *System → Update → Extensions*. Joomla verifies each download against the SHA-256 checksum in `update.xml`.

---

## 🔎 SEO

Internal search results are thin, ever-changing pages that search engines advise against indexing, while their links lead robots to the products. The *SEO* tab sets how the results page presents itself:

| What | Default | Why |
|---|---|---|
| Robots | `noindex, follow` | Results stay out of the index; the product links are still followed. With `index, follow` sorted, filtered, further and empty pages still get `noindex, follow`. |
| Canonical address | the query alone | `/szukaj?query=mi%203155` for every sorted, filtered or paged view and for addresses with tracking or unknown parameters; replaces a theme's canonical (often the home page). |
| Title | “Search results for “{query}” ({count})” | In the browser tab, in shared links and for search engines; the site name is added as set in the Global Configuration. Patterns with `{query}`, `{count}`, `{site}`. |
| Meta description | “{count} results for “{query}” in {site}: …” | Same patterns. Open Graph / Twitter titles and descriptions of the theme are updated too. |
| Structured data | `SearchResultsPage` + `ItemList` | The products shown, with their positions, names and canonical addresses. |
| `rel="nofollow"` | on sorting, filters, pages | Robots do not crawl the endless combinations of one search. |
| OpenSearch | on | `<link rel="search">` on pages with a search field and an OpenSearch description, so browsers offer the shop search. |
| WebSite SearchAction | off | On the home page only. Google stopped showing the sitelinks search box in November 2024; other services may still use it. |

The live-search and “load more” answers are sent with `X-Robots-Tag: noindex, nofollow`. Every value written into the page is escaped for its place; the structured data cannot close its script element.

---

## 🌍 Languages

| Language | Joomla tag |
|---|---|
| English (default) | `en-GB` |
| German | `de-DE` |
| Polish | `pl-PL` |
| French | `fr-FR` |
| Czech | `cs-CZ` |
| Dutch | `nl-NL` |

The settings follow the language of the administrator, the texts on the site (no results, sorting, buttons, prices) the language of the site page. Joomla loads English first and the translation over it, so any language without a translation — or a text a translation lacks — shows English. The files are installed for the languages the site has and also kept in the plugin folder, so a language added later is found too. Every text shown on the site can still be replaced in the *Texts & images* tab. (Since 1.6.6 Ukrainian is no longer included and French, Czech and Dutch are back; the files of languages that are no longer included are removed on update, and those sites show English.)

---

## 🎨 Themes & Appearance

The *Appearance* tab sets the look of the live results and of the results page at once.

* **Basic** *(default)* — the look of earlier versions, set by the colour and shape options of the *Live results* and *Results page* tabs. Selected after installing and after updating, so nothing changes until you pick another theme.
* **Minimal** — clean lines, hairline borders, dark accent, outlined buttons.
* **Soft** — large rounded corners, airy floating shadows, tinted pill buttons, indigo accent, rounded font.
* **Glass** — a frosted translucent panel with a blurred background; the results page on a soft colour gradient.
* **Dark** — dark surfaces with a sky-blue accent; the results page on its own dark background.
* **Bold** — thick black outlines, hard offset shadows, vivid orange (neo-brutalism).

**Visual editor.** Every theme token can be changed: colours (accent — or **the accent of the Gridbox theme**, which derived colours then follow —, text on accent, panel/card background, results page background, text, secondary text, names, prices, hover, borders, image background, highlight, fields), corners (panel, cards, buttons), border width, shadows (none, soft, strong, floating, hard offset, glow), card hover (lift, shadow, zoom image, border, glow, shift), font (as the site, or one of 13 system font stacks — neo-grotesque, humanist, geometric, rounded, industrial, serif styles, monospace, handwritten — nothing downloaded; or **any Google font**, checked for its weights, loaded with `display=swap` from Google’s servers), **background opacity** (0–100 %), weight of names, section titles (uppercase / normal), buttons (solid, outlined, tinted) and the glass blur. Changed values are marked; ↺ restores one, *Restore theme defaults* all of them.

**CSS editor.** Own CSS for the chosen theme (also for Basic), added after the theme. Start selectors of the live results with `.bs-live` and of the results page with `.bettersearch-results` — the latter get the id of the results block automatically, so they win over the plugin's rules. *Insert theme CSS* pastes the theme's custom properties (`--bs-*`, `--bsr-*`) and rules for editing. The code cannot close the `<style>` element.

Changes are stored per theme (setting `theme_custom`), so switching themes loses nothing. *Back to the Basic theme* restores the earlier look exactly.

---

## 👀 Live Preview

The *Appearance*, *Live results*, *Results page* and *Texts & images* tabs have a **live preview column**. It shows exactly what the plugin renders — real products, categories, prices and images from your store, as a guest of the site sees them — using the values currently in the form, before you save.

* **Live results:** the panel opened under a search field of a mock page header, at its configured width, alignment and distance; on *Phone* the full-screen search. **Replay** shows the appearing effects again.
* **Results page:** the results block under the Gridbox headline, with filters, sorting and cards.
* **Desktop (1280 px), Tablet (820 px) and Phone (390 px):** the preview renders at the real device width, scaled to fit, so columns per device and all responsive rules apply as on the site. The desktop preview of the live results is as wide as the panel, so it stays readable.
* Type any **query for the preview**; it starts with the most searched query with results. Links in the preview are inactive.

---

## 🧰 Index & Tools

The pages **Index** (status and buttons), **Search Engine** (test console) and **Statistics** (statistics, conversions) and the **Settings file** tab of the *Configuration*:

* **Search index** — indexed products / pages, products waiting for indexing, searched apps, time of the last check and of the last complete update. **Update index** (new and changed products) and **Rebuild everything** (every product again; the search keeps working meanwhile) with a progress bar; **Clear cache**; **Delete small images**. **(1.6.10)** The same *Update index* is also a button in the administrator's top bar (next to the Joomla version), so the index can be brought up to date from any screen. **(1.7.0)** The button shows how many pages wait for indexing, and the tab says why they wait (new, changed, after a change of the index settings, changed layout, removed from Gridbox).
* **What reindexes what (1.7.0):** a changed page is indexed again by itself; renaming, adding or moving a category or a tag reindexes only the pages that have it; a new price or stock (an order, an imported price list) is written into the index at once without indexing the text again. Only a change of the index settings (tab *Search engine*) or of an indexed field's options marks every page.
* **Test search** — the results of any query **as a guest sees them**, with the score of each result and its reasons (e.g. `mi3155:title exact +15.0`, `phrase +23.3`, `views +2.9`, `pinned by rule`), the search mode and how the query was understood. It uses the settings of the form **before they are saved**, so weights, rules and boosts can be tried out first.
* **Search statistics** — most searched queries, queries without results and recent ones, as tabs with one full-width table each (counts on the tabs); a click on a query runs it in the test console. Queries without results have *Synonym* and *Redirect* buttons that add an entry to the dictionaries of the form (save the settings to use it).
* **Conversions** (1.4.0) — for the last 7 / 30 / 90 / 365 days: searches, clicks on results, click rate, products put into the cart and cart rate per query, and the products most often clicked and put into the cart.
* **Settings file** (1.4.1) — export the settings of the form to a JSON file, import them (known settings only, saved at once) or reset everything to the defaults; the Search Console key is never exported and a reset keeps it.
* **Google Search Console** (1.4.0, own tab) — fetch now, import a CSV file, show, and *check here*: each Google query searched with this search as a guest, those with no results listed first. **(1.5.0)** A click on a column heading sorts by it (again: the other direction), a filter field and 100 – 1 000 rows.
* **E-mail report** (1.5.0, own tab) — *Preview* of the report of the last finished period (with the settings of the form) and *Send now*.

---

## 🔢 Technical Values

From 1.5.0 the index keeps, besides the words, the values with a unit found in the name, the chosen fields and the description of each product, in one form: `1 kV` and `1000 V` are both *v=1000*, `0–600 V AC` is *v=0..600*, `-10…+50°C` is *c=-10..50*, `CAT IV` / `kat. IV` is *cat=4*, `IP 67` is *ip=67*.

| Kind | Units | Prefixes |
|---|---|---|
| Voltage, current, power | V, A, W, VA, Wh, Ah | p, n, µ (u), m, k, M, G |
| Frequency, resistance, capacitance | Hz, Ω (ohm), F | p, n, µ (u), m, k, M, G |
| Temperature, sound, light | °C, dB, lx | – |
| Pressure, length | Pa, bar, m | k, M (Pa); m, c, k (m) |
| Measurement category, protection | CAT I–IV, kat. I–IV, IP00–IP69 | – |

* A value in the query must be held by the product: the same value, or a range of the product that contains it (a meter for `0–1000 V` is found for `600 V`). A range in the query is found in products whose range covers it.
* In the texts of the products units are read as written (`mA` is milliampere, `MΩ` megaohm, a lone Polish “a” is not an ampere). Queries are typed in lower case: there `10 ma` is 10 mA and `10 mohm` is tried as milli- and megaohm.
* A product that states no value of that kind can still be found by the text as one word (`87V`). When no product has the value at all, the query is searched as words, as before 1.5.0.
* The test console shows the values read from the query (*values: v=5000*) and why each result matched (*v=5000:param in range*).

---

## 📧 E-mail Report

The report is sent to the addresses in the settings (empty = the Super Users who receive system e-mails) through the mail settings of the Global Configuration. It goes out with the first visit of the site after 7:00 site time on Monday (weekly, every other Monday) or on the 1st (monthly) and covers the previous week, two weeks or calendar month, compared with the period before. Switching it on only notes the time: the first report comes at the start of the next period; *Send now* sends one at once without changing the schedule. It counts the searches of the results page made after the update to 1.5.0 (searches per day are kept for 400 days).

**Orders placed on the site (1.6.11):** the report also shows the Gridbox store orders that visitors placed in the period — not those created in the store panel — compared with the period before: their number, the cart value (the products after the discount, without shipping, in the prices of the store: net when the store adds the tax), the average cart and how many of them came from the search. Below, the orders of the period (number, date, status, items, cart value, the phrases that brought their products) and the phrases that led to orders, by the value of their products. Refunded orders are listed but left out of the sums; orders in another currency are summed separately. An order counts for the search when a product of it was put into the cart from the search results (*Add to cart* in the results, or the product page opened from them); the plugin notes the Gridbox cart at that moment, so orders are attributed from the update to 1.6.11 on, also when the payment is confirmed later by the payment gateway.

---

## ⚙️ Configuration Reference

Empty colour fields mean **“use the Gridbox theme value”**; the accent colour defaults to the primary colour of the Gridbox theme. Changing the settings of the *Search engine* tab marks all products for indexing (gradually, or at once with *Rebuild everything*).

### Settings

| Option | Default | Description |
|---|---|---|
| Settings (Basic / Advanced) | Basic | The switch above the tabs: *Basic* shows the settings most sites need, *Advanced* all of them. Hidden settings keep their values. |
| Searched apps | *(empty)* | Gridbox apps whose pages are found. Empty = every store app. Add blog apps to find articles too (they are shown as their own group). |
| Search pages too | No | Single Gridbox pages (Pages and single-page apps), e.g. services, contact, about us, are found too. They are shown as their own group “Pages”, without price or cart. Single pages can be excluded on the tab “Ranking & exclusions”. |
| Live results | Yes | Results under the search field while typing. Off = the field only leads to the results page. |
| Replace the results page | Yes | The Gridbox search results page shows the results of this plugin (Gridbox does not search at all). |
| Results page address | *(empty)* | Where Enter and “Show all results” lead, e.g. /szukaj. Empty = the address set in the Gridbox search element (or the Gridbox store search page). |
| Search fields (CSS selector) | *(empty)* | Fields taken over by the plugin. Empty = the Gridbox search fields and the field of the Better Search module. |
| Load on every page | No | The script is added only to pages with a Gridbox search field. Turn on when you use an own selector for fields of other extensions. |
| Magnifier icon searches | Yes | Clicking the icon of a Gridbox search field opens the results page (Gridbox uses it to clear the field). |
| Update the index automatically | Yes | Gridbox saves products without notifying other extensions. The plugin compares the products with the index after a visitor's page has been sent and indexes new and changed ones. |
| Check every (minutes) | `10` | How often the index is compared with Gridbox. A changed product can be found under its new name after at most this time. |
| Products per check | `300` | At most this many products are indexed in one automatic check; the rest follows in the next ones. |
| Update the index right after a change | Yes | When a Gridbox page or product is saved, published, unpublished or trashed (in the Gridbox editor or the lists), the changed items are indexed again right after that request, so the search shows the change at once instead of after the next check. |
| Cache results (minutes) | `15` | Results of the same query are kept for this time. Every index update and every change of settings starts afresh. 0 = no cache. |
| Search statistics | Yes | Counts the queries of the results page (no personal data): most searched, without results. See Statistics. |
| Conversion statistics | Yes | Count clicks on search results and products put into the cart after such a click, per query (Tools → Conversions). A first-party cookie (bs_src: product id → query, for 30 days) links the cart to the search; no personal data is stored. |
| Leave out of the statistics (IP addresses) | *(empty)* | Searches, clicks and carts from these addresses are not counted (search statistics, conversions, e-mail report) – e.g. the company office, so the statistics show customers only. One per line or separated by commas: an address (`83.1.2.3`, `2001:db8::1`), a network (`91.200.10.0/24`, `2001:db8::/48`) or an IPv4 address with * (`10.48.*`). Text after # is a comment. The search itself works the same for everybody. |
| Leave out logged-in users of the groups | *(empty)* | Searches of logged-in members of these user groups (e.g. staff) are not counted, from any address. |
| Visitor address from | Automatic (also behind Cloudflare / a proxy) | Where the visitor’s address is read. Automatic: behind Cloudflare or another proxy the address it passes on (CF-Connecting-IP, X-Real-IP, X-Forwarded-For), else the connection’s. Connection only: when the site has no proxy in front of it. |

### Appearance

| Option | Default | Description |
|---|---|---|
| Theme | Basic | Basic (the colour and shape options of the Live results and Results page tabs), Minimal, Soft, Glass, Dark or Bold. With another theme than Basic, the colour, corner, shadow and hover options of those tabs are replaced by the theme. |
| Theme editor | *(theme values)* | Visual editor of the theme tokens and own CSS per theme (stored together in `theme_custom`). |
| Query in the results | Bold + highlighted (as before) | How the words of the query look in the names of the results: bold, highlighted, underlined, any of them together, or not marked. |
| Mark background | *(theme)* | Basic theme only. |
| Mark colour | *(theme)* | Basic theme only. |

### Search engine

| Option | Default | Description |
|---|---|---|
| Description fields | *(empty)* | Gridbox fields with the descriptions of the products (features, technical data…), searched like a description: with the weight of descriptions, far below names, codes and the fields above. Their technical values weigh as descriptions too. Saving a change reindexes the shop. **(1.10.0)** |
| Fields without technical values | *(empty)* | Fields among the searched and description fields whose values are not values of the product (equipment, accessories with their own voltages and currents); their words are still searched. **(1.10.0)** |
| Product fields to search | *(empty)* | Values of these Gridbox fields are found (e.g. manufacturer, model, parameters). Leave out fields shared by many products, such as contact persons — they would make every product match their names. |
| Search variant codes (SKU) | Yes |  |
| Search parent category names | Yes | A query with a category name also finds the products of its subcategories. |
| Search tags | Yes |  |
| Find products by redirects | Yes | Redirects of Joomla (Redirects component): a product whose address is redirected to another one gives that product its old name. A search for the old name (e.g. AAA) shows the new product (BBB) with the badge “Replaced”. The old name is the title of the old product (when it is still in Gridbox, e.g. unpublished), else the words of its address, plus the note of the redirect. |
| Search descriptions | Yes | Words found only in descriptions count much less than in names, codes, fields and categories. |
| Intro text | Yes |  |
| Meta description and keywords | Yes |  |
| Page content | Yes | The text of the product page layout (tabs, descriptions, specifications). |
| Characters of description per product | `20000` |  |
| Minimum query length | `2` |  |
| Word endings | Yes | “mierników” also finds “miernik”, “mierniki”. Light rules for Polish. |
| Typo correction | Yes | When nothing is found, words unknown to the index are replaced by the closest known word (“eurotset” → “eurotest”). |
| Partial matches | Yes | When no product has all the words, show the products with most of them (with a note). |
| Technical values | Yes | Values with a unit are compared as values, not as words: **1000 V** = **1 kV** = **1000V**, **200 GΩ**, **50 Hz**, **CAT IV** = **kat. IV**, **IP67**, ranges such as **-20…50 °C** (found in products whose range covers it, e.g. -20…+60 °C). Units: V, A, W, VA, Wh, Ah, Hz, Ω, F, °C, dB, lx, Pa, bar, m with the prefixes p, n, µ, m, k, M, G. When no product has the value, the text is searched as words. |
| Cut weak matches (%) | `15` | Results scoring below this percentage of the best result are left out (e.g. products that only mention the word deep in the description). 0 = keep all. |
| Synonyms | *(empty)* | One group per line, comma separated: `multimetr, miernik uniwersalny` — each finds the others. One-way: `rcd => wyłącznik różnicowoprądowy`. Lines starting with # are ignored. |
| Redirects | *(empty)* | One per line: phrases (comma-separated) => address, optionally \| label. A search for exactly that phrase (written in any way: “MI-3155” = “mi 3155”) opens the address instead of the results page; the live results show it as the first option. Addresses: a path on this site (/oferta/…) or an http(s) address. |
| “Did you mean…” | Yes | When nothing is found, suggest searches with results that are written almost the same (from the search statistics). |
| Ignored words | `i, w, z, ze, na, do, dla, od, po, o, u, a, oraz, lub, czy, the, and, of, for, with, to, in` | Comma separated. Ignored unless the query has nothing else, and never inside a model code (“A 1199”). |
| Product code (SKU) | `12` |  |
| Name | `10` |  |
| Fields | `4` |  |
| Categories and tags | `3` |  |
| Descriptions | `1` |  |
| Weight: technical value | `8` |  |
| Words with digits × | `1.5` | Model numbers say more than words: their weight is multiplied by this factor. |
| Popularity | `1` | Points for page views (logarithmic): with equal matches, the more viewed product goes first. 0 = off. |
| Maximum candidates per query | `20000` | A safeguard: every candidate is scored, so the number of results, the filters and the sortings see them all (3 000 before 1.10.0). |
| Relevance tests | *(none)* | Row: Query, Expectation (*among the first* / *not among the first*), Positions (0 = all results), Products. Without products: the query must find something / must find nothing. *Run the tests* uses the settings of the page (also unsaved) and compares them with the saved ones; rules and exclusions are taken as saved. At most 200. |

### Ranking & exclusions

| Option | Default | Description |
|---|---|---|
| Query rules | *(none)* | Pinned or hidden products for given queries. Row: Enabled, Queries, Query, Action, Products, Note. |
| Product boosts | *(none)* | Points added to the score of a product in every search where it is found (a name match is worth about 10). Row: Product, Points. |
| Category boosts | *(none)* | Points for the products of a category and its subcategories (negative = lower, e.g. accessories). Row: Category, Points. |
| Excluded categories | *(empty)* | Products of these categories are never found. |
| With subcategories | Yes | Yes = also products of the subcategories and products that have the category as an additional one. No = only products whose main category is excluded. |
| Excluded products | *(empty)* | These products are never found. |
| Excluded pages | *(empty)* | Pages never shown in the results (e.g. thank-you pages, the privacy policy, landing pages of campaigns). |
| Products out of stock | No difference | No difference / At the end / Hidden |
| Default order | Best match | Best match / Name A–Z / Name Z–A / Price: lowest first / Price: highest first / Newest / Most viewed |

### Live results

| Option | Default | Description |
|---|---|---|
| Start after characters | `2` |  |
| Delay (ms) | `220` | Pause in typing before the results are asked for. |
| Products shown | `8` |  |
| Suggest popular searches | Yes | Above the live results: searches with results that start like the typed text, most searched first (from the search statistics). A click searches for it. |
| Number of suggestions | `4` |  |
| Recent searches | Yes | A click into an empty search field shows the visitor's last searches. They are kept only in the visitor's own browser (nothing is sent to the site); the visitor can remove them one by one or all at once. |
| Number of recent searches | `5` |  |
| Suggest after … searches | `2` | A phrase is suggested only when it was searched at least this many times (a one-off typo is not suggested to others). |
| Order of the result sections | *(empty)* | Drag the sections (or use the arrows) into the order in which they appear in the live results: matching categories, each app (store, blog…) and the pages. The store shows the most results (“Products shown”), even when the pages or a blog come first; the other apps show “Items of other apps”. The results page lists its app filters in this order too. |
| Group by app | Yes | With several searched apps (store, blog…): one section each. |
| Items of other apps | `3` |  |
| Matching categories | Yes | Categories whose name matches the query, above the products. |
| Categories shown | `4` |  |
| Section titles | Yes |  |
| “Show all results” button | Yes |  |
| Panel appears with | Slide up | How the live results panel appears under the field. Visitors who asked their system for less motion see no effect. Options: No effect / Fade in / Slide up / Slide down / Zoom in / Flip down / Unroll from the top. |
| Panel effect duration (ms) | `200` |  |
| Results appear with | No effect | How the results inside the panel appear, one after another — also each time new results come while typing. Options: No effect / Fade in / Fade in from below / Slide in from the left / Zoom in / Sharpen from blur. |
| Result effect duration (ms) | `260` |  |
| Delay between results (ms) | `35` | Each next result starts this much later. 0 = all at once. |
| Width | At least the given width | Width of the field, at least the given width, or always the given width (never wider than the screen). |
| Width (px) | `640` |  |
| Maximum height (px) | `560` |  |
| Alignment to the field | Left | Left / Centre / Right |
| Distance from the field (px) | `8` |  |
| Layout | List | List / Grid |
| Columns | `3` |  |
| On phones | Full screen | Full screen: the search opens over the whole page with its own field (convenient with the on-screen keyboard). |
| Full screen up to width (px) | `768` |  |
| Image | Yes |  |
| Image position | Left | Left / Right / Top |
| Image size (px) | `64` |  |
| Image shape | Rounded | Square corners / Rounded / Circle |
| Image fit | Whole image | Whole image / Fill (crop) |
| Background under images | `#ffffff` |  |
| Price | Yes |  |
| Category | Yes |  |
| Product code (SKU) | No |  |
| Availability | No |  |
| Short description | No |  |
| Description length (characters) | `90` |  |
| Name: maximum lines | `2` |  |
| Font size (px) | `14` |  |
| Background | `#ffffff` |  |
| Text colour | `#1f2328` |  |
| Secondary text colour | `#6b7280` |  |
| Accent colour | *(theme)* | Buttons, active items, chips. Empty = the primary colour of the Gridbox theme. |
| Background of the pointed item | `#f3f4f6` |  |
| Border colour | `#e5e7eb` |  |
| Corner radius (px) | `10` |  |
| Shadow | Strong | None / Soft / Strong |
| Stacking (z-index) | `99999` |  |

### Voice search

| Setting | Default | Description |
|---|---|---|
| Voice search | Off | A microphone button at the end of the search fields: the visitor says what they are looking for and the spoken words are searched. Off / On all devices / Mobile devices only (phones and tablets, recognised by the device and not by the width of the window). Uses the speech recognition of the browser (Chrome, Edge, Safari, Samsung Internet; not Firefox) on sites served over HTTPS; where it does not work (Firefox, Chromium browsers without Google's speech service such as Vivaldi or Brave) no button is shown or it goes away after the first try. Chrome sends the speech to Google to recognise it. Works also without the live results. |
| After speaking | Show the live results | Show the live results: the words go into the field and the live results appear (on phones in the full-screen search, without the keyboard), so the visitor can correct them. Open the results page: the results page opens at once. Without the live results the results page always opens. |
| Language of speech | *(empty)* | A language tag (`pl-PL`, `en-GB`, `de-DE`…) the browser listens for. Empty: the language of the page. |
| Allow the microphone in the Permissions-Policy header | Yes | A header `Permissions-Policy: microphone=()` (e.g. from *System - HTTP Headers*) forbids the microphone, and the browser does not even ask the visitor. With this on the plugin sends `microphone=(self)` instead — the microphone for the pages of this site only — also on pages sent from a page cache. A header added by the web server or Cloudflare must be changed there. Below it, a check shows the header the site really sends. |

### Results page

| Option | Default | Description |
|---|---|---|
| Heading | Gridbox headline + query | Gridbox = the headline element of the Gridbox page followed by the query. Own = a heading from the tab “Texts & images” (the Gridbox headline is hidden). |
| Number of results | Yes |  |
| Sorting list | Yes |  |
| Sorting options | Best match (always), Name A–Z, Price: lowest first, Price: highest first, Newest | Options of the sorting list. |
| Category filter | Yes | Buttons with the categories of the results and their counts. |
| Categories in the filter | The product's own category | The product's own category / Top-level category |
| Categories in the filter (max) | `12` |  |
| App filter | Yes |  |
| Group by the order of the sections | No | With “Best match”: the results of the first section first, then those of the next one (by relevance inside each). Off = all results mixed by relevance. |
| Filters beside the results | Yes | Brand, price range, sale only and in stock only. Each filter shows how many results it leaves; filters that would change nothing are not shown. |
| Position of the filters | Beside the results (above them on phones) | Beside the results (above them on phones) / Above the results |
| Brand field | — no brand filter — | The Gridbox product field with the brand (a list field, e.g. “Manufacturer”). Empty = no brand filter. |
| Price filter | Yes | From–to, in the visitor’s currency, using the current price (after sales). |
| “Sale only” filter | Yes | Products with a sale price or an active store sale. |
| “In stock only” filter | Yes | Products in stock (as indexed). |
| Fields with technical data | — none — | The fields with the technical data of a product (a table such as “Technical data”). The technical-data filters read their values only from these fields, by the labels of the table rows and columns. Leave out the fields of accessories. Empty = no technical-data filters. |
| Technical-data filters | All five | Maximum voltage (“at least …”), IP rating and measurement category (“… or higher”), operating temperature and temperature measuring range (“covers …”: the product's range covers the chosen one). A filter appears only when the results differ in it. |
| Thresholds (5 fields, advanced) | `50, 300, 600, 1000, 2500, 5000, 10000` V · `54, 65, 67, 68` · `2, 3, 4` · `0..40, -10..50, -20..50, -20..60, -30..60` °C · `-20..100, 0..300, 0..500, 0..1000, 0..1500` °C | Values separated by commas; ranges as from..to. |
| Show the values read | — | Reads the chosen fields with the settings of the form (also not saved): for each filter the products with a value, the count of each threshold and 10 random products with the value and the line it comes from. |
| Results per page | `24` |  |
| More results | Button and page numbers | Page numbers / “Load more” button / Button and page numbers |
| Layout | Grid | Grid / List |
| Columns: desktop | `4` |  |
| Columns: tablet (≤ 1024 px) | `3` |  |
| Columns: phone (≤ 768 px) | `2` |  |
| Gap (px) | `20` |  |
| Maximum width (px) | `0` | 0 = the width of the Gridbox element. |
| Image | Yes |  |
| Image position | Top | Left/right in the list layout or next to the text in the grid. On phones with several columns side images go on top. |
| Image width (% of the card) | `32` |  |
| Image proportions | 1:1 | 1:1 / 4:3 / 3:2 / 16:9 / 3:4 / As the image |
| Image fit | Whole image | Whole image / Fill (crop) |
| Image shape | Square corners | Square corners / Rounded / Circle |
| Background under images | `#ffffff` |  |
| Text alignment | Left | Left / Centre |
| Category | Yes |  |
| App name | No |  |
| Name: HTML tag | H3 | H2 / H3 / H4 / DIV |
| Product code (SKU) | No |  |
| Short description | Yes |  |
| Description length (characters) | `140` |  |
| Price | Yes |  |
| Availability | No |  |
| Button | Yes |  |
| Font size (px) | `14` |  |
| Name: font size (px) | `16` |  |
| Name: maximum lines | `2` |  |
| Name colour | *(theme)* |  |
| Text colour | `#4b5563` |  |
| Price colour | *(theme)* |  |
| Accent colour | *(theme)* | Buttons, active items, chips. Empty = the primary colour of the Gridbox theme. |
| Card background | `#ffffff` |  |
| Border colour | `#e5e7eb` |  |
| Corner radius (px) | `10` |  |
| Card padding (px) | `16` |  |
| Shadow | None | None / Soft / Strong |
| Pointer over a card | Lift | Nothing / Lift / Shadow / Zoom the image / Accent border |

### Products

| Option | Default | Description |
|---|---|---|
| Product badges | Results page and live results | The badges set on the products in Gridbox (e.g. “New”, “Recommended”, “Bestseller”, the sale badge with the discount), in their colours and order — on the cards of the results page and next to the name in the live results. “Featured” of a query rule stays first. |
| Badges per product at most | `3` |  |
| Badge on featured products | Yes | A label (“Recommended”, text on the tab “Texts & images”) on the products featured by a rule. |
| Frame around featured products | Yes |  |
| Colour of featured products | *(theme)* | Badge, frame and background of featured products. Empty = the accent colour. |
| Badge “Replaced” | Yes | On products found by the old name of a product redirected to them (Search engine → Find products by redirects). The old name shows on hover. |
| Colour of the badge “Replaced” | *(theme)* | Empty = grey. |
| Availability and delivery time | No | Shows the stock state of each product from Gridbox (available, last items, out of stock) and the delivery time. Gridbox keeps the stock quantity; the delivery time can come from a product field or from the texts below. |
| Show in | Live results and results page | Live results and results page / Live results only / Results page only |
| “Last items” from | `3` | At this quantity or less “Last items” is shown instead of “Available”. 0 = never. Products without a stock quantity in Gridbox are always “Available”. |
| Show the quantity | No | “Available (12 pcs)” for products with a stock quantity in Gridbox. |
| Delivery time field | – none – | A Gridbox product field that holds the delivery time (e.g. “2–3 working days”). Its value is shown with the product; products without it get the texts below. |
| Delivery: in stock | *(empty)* | Delivery time of products in stock (without a value in the field). Empty = not shown. |
| Delivery: out of stock | *(empty)* | Delivery time of products out of stock (without a value in the field). Empty = not shown. |
| “Add to cart” button | No | Puts one piece of the product into the Gridbox cart without leaving the results. Products with variants or extra options get “Choose options” (a link to the product); products out of stock or without a price get no button. |
| After adding | Open the Gridbox cart (if the page has one) | Open the Gridbox cart (if the page has one) / Only confirm on the button |
| “Ask for a quote” button | No | A link to your contact form or an e-mail with the product named in it. |
| Show for | Products without a price | Products without a price / Products out of stock / Products without a price or out of stock / Every product |
| “Ask for a quote” address | *(empty)* | A page of this site (e.g. /kontakt?produkt={title}), an https:// address or mailto:. Placeholders: {title}, {sku}, {id}, {url} (address of the product), {query}. Empty = an e-mail to the address of the site (Global Configuration) with the product in the subject. |
| Buttons in | Results page only | Results page only / Live results only / Live results and results page |

### SEO

| Option | Default | Description |
|---|---|---|
| Robots | noindex, follow (recommended) | The robots meta tag of the results page. With “index” the sorted, filtered, further and empty pages still get “noindex, follow”. |
| Canonical address | Yes | The canonical address of the results page is the page with the query only — without sorting, filters, page number or other parameters. It replaces a canonical address set by the theme (which often points to the home page). |
| Page title with the query | Yes | The title of the results page (browser tab, search engines, shared links) names the query and the number of results. The site name is added as set in the Global Configuration. |
| Title | *(empty)* | Empty = the text of the site language. `{query}` = the query, `{count}` = the number of results, `{site}` = the site name. |
| Meta description | Yes |  |
| Description | *(empty)* | Empty = the text of the site language. `{query}` = the query, `{count}` = the number of results, `{site}` = the site name. |
| nofollow on sorting, filters and pages | Yes | Links that only re-sort or filter one search get rel=“nofollow”, so search engine robots do not crawl their endless combinations instead of the shop. |
| Structured data of the results | Yes | schema.org SearchResultsPage with the list of the products shown (name and address). |
| OpenSearch | Yes | Browsers can add the shop search to their search engines (and search the shop straight from the address bar). |
| OpenSearch name | *(empty)* | At most 16 characters. Empty = the site name. |
| Search box data on the home page | No | schema.org WebSite with a SearchAction on the home page. Google no longer shows a search box from it (since November 2024); other services may still read it. |

### Texts & images

| Option | Default | Description |
|---|---|---|
| No results | *(empty)* | Default: “No results for %s.”. |
| Corrected query | *(empty)* | Default: “Showing results for %s.”. |
| Partial matches | *(empty)* | Default: “No product matches all the words — showing the closest results.”. |
| Own heading | *(empty)* | Default: “Results for “%s” (%d)”. |
| Number of results | *(empty)* | Default: “Results: %d”. |
| “Show all” button | *(empty)* | Default: “Show all results (%d)”. |
| Categories section | *(empty)* | Default: “Categories”. |
| Products section | *(empty)* | Default: “Products”. |
| Card button | *(empty)* | Default: “View”. |
| Sorting label | *(empty)* | Default: “Sort by”. |
| “Load more” button | *(empty)* | Default: “Load more”. |
| Price “from” | *(empty)* | Default: “from”. |
| Product code label | *(empty)* | Default: “Code:”. |
| Available | *(empty)* | Default: “Available”. |
| Not available | *(empty)* | Default: “Not available”. |
| Empty query | *(empty)* | Default: “Type what you are looking for.”. |
| Group of pages | *(empty)* | Default: “Pages”. |
| Recent searches | *(empty)* | Default: “Recent searches”. |
| Badge of featured products | *(empty)* | Default: “Recommended”. |
| Badge of replacing products | *(empty)* | Default: “Replaced”. |
| Hint of that badge (%s = the old name) | *(empty)* | Default: “Replaces: %s”. |
| Last items (%d = quantity) | *(empty)* | Default: “Last items”. |
| Quantity (%d) | *(empty)* | Default: “%d pcs”. |
| “Add to cart” button | *(empty)* | Default: “Add to cart”. |
| Added to cart | *(empty)* | Default: “Added”. |
| “Choose options” button | *(empty)* | Default: “Choose options”. |
| “Ask for a quote” button | *(empty)* | Default: “Ask for a quote”. |
| Small images (WebP) | Yes | Results load reduced WebP copies of product images instead of the originals (made once, kept in media/plg_system_bettersearch/thumbs). |
| WebP quality | `80` |  |
| Time for new small images per page view (s) | `0.5` | New images are converted while a page is built; after this time the originals are used and the next page view continues. Live results get at most 0.25 s. |

### E-mail report

| Option | Default | Description |
|---|---|---|
| Send the report | No | The first report is sent at the start of the next period after switching on. “Send now” below sends one at once. |
| How often | Every week | Weekly and every two weeks: on Monday, about the previous week(s). Monthly: on the 1st, about the previous month. |
| Recipients | *(empty)* | E-mail addresses separated by commas. Empty = the Super Users who receive system e-mails. |
| Phrases in the report | `20` |  |
| Phrases without results | Yes |  |
| Clicks and cart additions | Yes |  |
| Phrases with results but no clicks | Yes | Phrases searched at least 3 times in the period that found products, but whose results were opened in fewer than 1 search in 10. Needs the conversion statistics. |
| Orders placed on the site | Yes | The number and cart value of the store orders placed on the site in the period, the list of these orders and which of them hold products put into the cart from the search results. Orders are put down to the search from the update to 1.6.11 on. |

### Google Search Console

| Option | Default | Description |
|---|---|---|
| Search Console property | *(empty)* | As in Search Console: “sc-domain:example.com” for a domain property, or the full address (https://www.example.com/) for a URL-prefix property. |
| Service account key (JSON) | *(empty)* | The JSON key file of the service account (read-only access is enough). It is stored in the plugin settings in the database; anyone who may edit plugins can see it. |
| Days of data | `28` |  |

### Module (mod_bettersearch)

| Option | Default | Description |
|---|---|---|
| Placeholder | *(empty)* | Empty = “Search…” in the site language. |
| Width | `100%` | CSS width, e.g. `100%`, `420px`. |
| Height (px) | `44` | |
| Font size (px) | `15` | |
| Corner radius (px) | `8` | |
| Background / Text colour / Border colour | `#ffffff` / `#1f2328` / `#d0d5dd` | |
| Button | Magnifier | *Magnifier* or *None*; Enter always searches. |
| Button colour | *(text colour)* | |

The live results of the module field use the settings of the plugin.

---

## 🧪 Verification & Testing

Version 2.0.0 was tested on **Gridbox 3.0.0 and Gridbox 2.20.5** with `tools/gridbox_check.py` (prices, a second currency, overlapping sales and badges compared with Gridbox's own) and `tools/gridbox_browser_check.mjs` (magnifier, microphone, *Add to cart* with the cart count and the conversion), on copies of the store.

Versions 1.0.0 to 1.5.0 were tested on **Joomla 6.1.3 with PHP 8.5.10**, MySQL 8.0 and **Gridbox 2.20.3.1**, with **636 real products** of a measurement equipment store (179 categories, product codes, prices, variations, a select field and a text field), a blog app, unpublished and registered-only products.

1. **Model codes** — `MI 3155`, `MI3155`, `MI-3155`, `mi.3155` and `metrel mi 3155` return the same product first; `MPI 530` = `MPI530`; `ht 7051` = `HT7051`; `eurotest xd` = *EurotestXD*; `miernik izolacji 5 kv` = `5kv`.
2. **Fallbacks** — `eurotset` → *eurotest*, `miernk izolacji` → *miernik izolacji*; partial matches limited to products with at least half of the words; a fixed list of 41 queries kept as a regression baseline.
3. **Rules and exclusions** — pinned order kept (also for `MPI`, `Sonel-MPI` and *starts with*), hidden products removed, a +100 boost moves the last result to the top, excluded categories with and without subcategories, excluded products, products out of stock hidden; unpublished and registered-only products never shown to guests.
4. **Speed** — with 4 452 products and ~12 KB of description each: **30–70 ms per uncached query** (full-text index; 65–215 ms without it), a few milliseconds from the cache; indexing about 1 000 products per second.
5. **Browser** — live results on desktop and phone (full screen), keyboard navigation, the results page with filters, sorting, page numbers and *load more* (no duplicates, sorting kept), grid and list layouts, the module field; no JavaScript errors, no horizontal scrolling.
6. **Administrator** — all tabs, product pickers with search and drag-and-drop order inside repeatable rows, saving through the form, index tools, test console and statistics.
7. **Package** — fresh install (tables and full-text index created, plugin enabled), update over 1.0.0 keeping settings and index, uninstall without leftovers, reinstall.
8. **Code health** — no PHP warnings, notices or deprecated Joomla API calls from the extension with full error reporting.
9. **1.5.0** — update 1.4.3 → 1.5.0 through the Joomla installer (column and table added, index rebuilt in the new format); technical values in 17 queries (`1000 V` = `1 kV`, `cat iv` = `kat. IV`, `IP67`, `-20…50°C`, `200 GΩ`, `5 kV` no longer finding `2,5 kV`); the ranking of the other 38 regression queries identical to 1.4.3; pages and a single-page app found as “Pages”, the pages filter, an excluded page; a featured rule (order, badge, frame) in the live results and on the results page; availability with low stock, quantity, a delivery field and texts; “Add to cart” in a real browser (product in the Gridbox cart, button confirmed), “Ask for a quote” as an e-mail with the product; recent searches on desktop and phone (list, remove one, clear, pick); the e-mail report previewed, sent through SMTP and scheduled for each frequency (sent once per period); the Search Console table sorted by every column, filtered and limited; no JavaScript errors, no PHP warnings; uncached queries 7–35 ms.
10. **1.4.0** — on 636 products: brand filter on the *Producent* list field (21 brands with counts, 1 result for a single-product brand), price range in złoty, in stock only, a forged brand value (escaped, no results); redirects of two phrases written differently (302 to the page), an address with `javascript:` rejected; popular-search suggestions and a suggestion click in a real browser; “did you mean” in the live results and on the results page; a click counted through the page script and a cart addition counted through the cookie, an unknown product refused; a Search Console CSV (Polish headings, comma decimals) imported and checked, a service account request signed and sent to Google (refused for a test account, with a clear message); a renamed product searchable right after a Gridbox request. Ranking identical to 1.3.1 in all 41 test queries; no PHP warnings.
11. **1.3.1** — overlapping store sales (a store-wide sale and a later category sale): the first applicable sale wins, as in Gridbox; ranking identical to 1.3.0 in all 41 test queries.
12. **1.3.0** — sale prices in the live results and on the results page (regular price crossed out, both named for screen readers); title, description, robots, canonical (sorted page 2 with tracking parameters → the query alone), JSON-LD positions on page 2, nofollow on all filter and page links, OpenSearch document (content type, short name, template), SearchAction only on the home page; XSS payloads and `{query}`/`$1` tokens in the query through title, description, canonical and JSON-LD; every translation checked for the same keys, placeholders and HTML as English and parsed by PHP; the administrator in other languages.
13. **1.2.0** — penetration tests on the live results, the results page, the module and the administrator tools: XSS payloads (also through POST), SQL and full-text operator injection, LIKE wildcards, CSRF without a token, administrator tasks as a guest, path traversal in image paths, CSS injection through colour settings, long and many-word queries; store sales (global, category, parent category, order of sales); an unpublished product disappearing from cached results within a minute; chips against their result pages; load more; the Gridbox items filter on a Gridbox page; parallel requests running one index check; expired cache files removed; update 1.1.0 → 1.2.0 with settings and index kept.
14. **1.1.0** — on an emulated phone (touch, iPhone User-Agent) a tap on the search field focuses the full-screen field within the tap itself and typing shows results; every appearing effect in the browser; the live preview for the live results (desktop, tablet, phone full screen, grid) and the results page, following unsaved form changes; statistics tabs with long queries. Ranking identical to 1.0.0 for all 41 regression queries; updating from 1.0.0 keeps all settings and the index.

Quick check on your site: open the search results page and look for `<div class="bettersearch-results"` in the page source.

---

## 🩺 Diagnostics

Every results page carries one HTML comment, e.g.
`<!-- Better Search 1.0.0 | desktop | 29.1 ms -->` —
plugin version, the detected device and the time spent on the results. A search error is reported in a comment in place of the results, never as a broken page.
The plugin always uses its settings as saved in the database, even when the site hands it a different copy (some device-specific extensions or caches pass phones old plugin parameters).

---

## 🔒 Security & Performance

* **Own data only:** the plugin reads Gridbox tables and writes only its own tables and the thumbnails inside its own media folder, from images inside the site (paths are resolved and checked to stay in the site root).
* **Access-aware:** results respect Joomla view levels, publishing state, publish-up / publish-down dates and language, like Gridbox's own listings; the test console shows what a guest sees.
* **Administrator actions protected:** index tools, the test console, product search and statistics need an administrator session with the right to manage plugins and a security token.
* **Escaped output:** queries, titles, URLs and image paths are HTML-escaped; database values are quoted; colours and sizes are validated before they reach the CSS.
* **Voice search (1.7.0):** the speech is recognised by the browser, not by the site: the site receives only the recognised words, as a typed search. The microphone is used only after a tap on its button and the browser's permission; in Chrome the speech is sent to Google for recognition.
* **Privacy:** statistics store only the query text, counts and the time of the last search (and, from 1.5.0, counts per day for the e-mail report) — no IP addresses, no user data; bots are not counted. Recent searches (1.5.0) stay in the visitor's browser (`localStorage`) and are never sent to the site.
* **Cart and quote buttons (1.5.0):** “Add to cart” sends the same request as the Gridbox button of a product page (one piece, no variant) and only for products without variants or extra options, in stock and with a price; “Ask for a quote” addresses are limited to paths of the site, http(s), `mailto:` and `tel:`, and the product values are URL-encoded.
* **Fast:** cached results per query; index updates run after the response has been sent; one small script without dependencies, loaded only on pages with a search field; lazy-loaded WebP thumbnails.
* **Robust on phones:** device-specific values are set from the User-Agent as well as with `@media` rules, because some sites strip `@media` rules from the HTML served to phones.
* **Conversions without personal data (1.4.0):** a click is counted per day, query and product; the cookie `bs_src` (first-party, 30 days, `SameSite=Lax`) holds only product numbers and queries, so that a product put into the cart can be linked to its query. Bots are not counted; unknown products are refused. Switch it off with *Conversion statistics*.
* **Search Console key (1.4.0):** the service account key is stored in the plugin settings (database), read-only access to Search Console is enough; the request to Google is signed on the server (OpenSSL), nothing is sent from the visitor's browser. Redirect addresses are limited to paths of the site and http(s) addresses.
---

## 📋 Requirements

| Component | Version |
|---|---|
| Joomla | 6.x (tested on 6.1.3) |
| PHP | 8.2 – 8.5 |
| Balbooa Gridbox | Store (*Products*) app; Gridbox 2 or Gridbox 3 (tested with 2.20.3.1, 2.20.5 and 3.0.0) |
| Database | MySQL / MariaDB (full-text index used when available) |
| PHP intl | optional: names sort in the order of the site language |

With a page cache (Gridbox performance cache, *System - Page Cache* or a proxy) results pages are cached like other pages: clear the cache after larger catalogue changes.

---

## 📝 Changelog

The full history of every version is in **[CHANGELOG.md](CHANGELOG.md)**. In short:

* **2.0.0** — Works with Gridbox 3 as well as Gridbox 2: currencies, sales and badges as each version applies them, the magnifier of Gridbox 3 fields, Gridbox 3's cart refreshed after *Add to cart*; *Add to cart* in the results works again with Gridbox 2.20.5 and 3 (Joomla's form token).
* **1.11.0** — Filters of technical data on the results page (maximum voltage, IP, measurement category, working temperature, temperature range) read from the tables of the descriptions; technical values read by the reader shared with Better Categories; other extensions add sections to the e-mail report (Better Categories: its filters); a cart addition counts only once the product is in the cart.
* **1.10.1** — Short words found in another form (“pętla” finds “pętli”, “torby” the bags), technical values written “do + 50 °C”, “od - 40 do 125 °C” or “0° ... 40°C” read as ranges.
* **1.10.0** — Product descriptions searched (*Description fields*) with the weight of descriptions, their technical values too; every candidate scored, so counts, filters and sortings see all the results; sorting by the price the cards show; the brand filter with several brands per product; words only in descriptions no longer push back better matches.
* **1.9.0** — Relevance tests (saved searches with the products they must find, run before saving and compared with the saved settings); Statistics → To improve: phrases with results but no clicks and synonym suggestions from reworded searches; a Changelog button with the short list of changes in Joomla's updates.
* **1.8.2** — Saving the search rules page counts only its own settings, not the fields inside its lists of rows.
* **1.8.1** — The administrator in Czech, German, French and Dutch; the message after installing or updating no longer shows a raw key; the click count accepts only requests from the site itself.
* **1.8.0** — An administrator of its own, like Admin Tools: a control panel with the tools as tiles in sections, a sidebar menu with a page for each tool (overview first, settings next), a Configuration page for what is set once, a quick setup of 15 switches, a reminder to check the site after every change, and the fixes of a full code review by Codex (security, bugs, speed).
* **1.7.1** — Live results: “Products shown” goes to the store also when the pages or a blog come before it in the order of the sections.
* **1.7.0** — Voice search: a microphone in the search fields, on all devices or on mobile devices only (own tab *Voice search*). The index no longer marks the whole shop after a new tag or category, only the pages that have it; new prices and stocks go into the index at once; the top bar button shows the number of pages waiting, the Tools tab why they wait.
* **1.6.11** — Orders placed on the site in the e-mail report: number, cart value, average cart and the orders that came from the search, against the period before; the list of the orders and the phrases that led to orders.
* **1.6.7** — Word endings and ignored words for English, German, French, Czech and Dutch added to the Polish ones, by the site language.
* **1.6.6** — Languages: English, German, Polish, French, Czech and Dutch (Ukrainian removed); German and Polish texts reviewed; the report's recipients and its “To” date have their own labels.
* **1.6.5** — The product and page pickers of the settings list only published items.
* **1.6.4** — The query in the results bold, highlighted, underlined, together or not at all (one option in Appearance); the appearing effect of the live panel plays when the results come (also after the list of last searches) and is more visible.
* **1.6.3** — Products found by the old name of a product redirected to them (Joomla Redirects), with the badge “Replaced”; bold type and highlight of the query switched separately; the theme editor shows and removes values of the own CSS that overrode its settings (shadow, font…).
* **1.6.2** — Statistics of customers only: IP addresses / networks (also behind Cloudflare) and user groups left out of search statistics, conversions and the e-mail report; “Add my address”; the e-mail report for any period (calendar from – to, quick ranges).
* **1.6.1** — Order of the result sections (categories, apps, pages) for the live results and the results page; “Accent as in Gridbox” for every theme, 14 system font stacks and Google Fonts, background opacity; theme editor on wide screens (two roomy columns, real colour swatches).
* **1.6.0** — Themes: Minimal, Soft, Glass, Dark and Bold beside the unchanged Basic look, a visual theme editor and a CSS editor with the live preview. A Basic / Advanced switch for the settings.
* **1.5.3** — Gridbox product badges (“New!”, “Bestseller”, sale “- X%”) in the results.
* **1.5.0** — Technical values compared as numbers (`1 kV` = `1000 V`, ranges, CAT, IP), featured products for chosen phrases, pages in the results, recent searches, availability and delivery time, “Add to cart” and “Ask for a quote” buttons, e-mail report, sortable Search Console table.
* **1.4.3** — Help tooltips rebuilt: shown by CSS next to the “?” on hover, keyboard focus and click, on every administrator template.
* **1.4.2** — Help tooltips shown next to the “?” (also on a scrolled page). Search Console queries that differ only in accents (“pętli” / “petli”) are added up instead of stopping the import. Languages reduced to English, Polish, Ukrainian and German.
* **1.4.1** — Google Search Console tab fixed (tables ensured, list after import, causes of errors shown to administrators); updates safe when Joomla's schema record is missing; “?” help tooltips; instant product finder; settings export / import / reset.
* **1.4.0** — Synonym and redirect editors, actions on queries without results, popular-search suggestions and “did you mean”, filters beside the results (brand, price, sale, stock), conversion statistics, Google Search Console queries (service account or CSV), instant reindex after Gridbox changes.
* **1.3.1** — Store sales: the first applicable sale wins (as in Gridbox). Currency choice as in Gridbox (language currency with Associations, automatic rates). Publishing dates in the site time zone.
* **1.3.0** — The regular price is crossed out in the live results. SEO tab: robots, canonical address, title and description with the query, SearchResultsPage structured data, nofollow on sorting/filters/pages, OpenSearch, optional SearchAction. Translations into 11 languages, right-to-left layouts.
* **1.2.0** — Security, correctness and performance release after a code review with penetration tests: current visibility of cached results, bounded resource use, Gridbox items filter no longer broken, searches with `<`, ordered candidates before the limit, store sales priced as Gridbox does, far fewer database queries, cheaper thumbnails and index upkeep, cache clean-up.
* **1.1.0** — Live preview in the settings. Appearing effects of the live results panel and of the results inside it. Phones: the keyboard opens with the first tap on the search field. Search statistics as tabs.
* **1.0.0** — First release.

---

## 📄 License & Maintainer

* **License:** [GNU General Public License version 3](https://www.gnu.org/licenses/gpl-3.0.html) (GPL-3.0).
* **Maintainer:** [Merserwis](https://github.com/merserwis/)
* *Balbooa* and *Gridbox* are trademarks of their respective owners. This project is not affiliated with Balbooa.
