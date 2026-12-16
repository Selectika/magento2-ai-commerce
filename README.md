# Selectika AI Commerce for Magento

Composer module `selectika/module-ai-commerce`, Magento module `Selectika_AiCommerce`, version 0.2.0.
The module supplies a protected catalog snapshot and the existing Selectika storefront loader,
with an optional native commerce event bridge and optional server-rendered agent discovery links.
All features are disabled on installation.
Account linking is manual in this version. This source package is not a Marketplace listing.

This public repository is generated from Selectika's authoritative monorepo. Maintain changes in
the monorepo's `plugins/magento` directory; do not edit or release directly from this generated
repository. The distribution pipeline publishes the reviewed module snapshot here.

Description-only customers do **not** need this module. Both `direct` and `extension` modes use
the same Selectika AI review and native Magento REST OAuth writeback. Generated drafts stay in
Selectika until approved under the retailer's publication policy. Publishing writes only the
chosen description attribute and checks it with a fresh native API read. The module neither
computes descriptions nor provides another write endpoint. Selecting extension mode in Selectika
does not install it.

## Installation

Target: Magento Open Source / Adobe Commerce 2.4, with the PHP version supported by that
merchant's Magento release. The Composer range is not a tested Magento/PHP compatibility matrix.
Test installation, DI compilation and theme behavior in the merchant's staging environment first.
This repository does not contain a Magento runtime. Source-only tests cannot establish merchant
compatibility; a separate Magento build check is recorded below.

Install a tagged release indexed on Packagist. The command below requires a registered package
and an indexed release in the `0.1` series. Run from the Magento project:

```sh
composer require selectika/module-ai-commerce:^0.1
bin/magento module:enable Selectika_AiCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f en_US he_IL
bin/magento cache:clean
```

Use the merchant's deployment process and installed locales. Check published versions at
[Packagist](https://packagist.org/packages/selectika/module-ai-commerce) and the
[public release repository](https://github.com/Selectika/magento2-ai-commerce).

For local development, copy this module inside the Magento project at
`packages/selectika/module-ai-commerce` and use a path repository:

```sh
composer config repositories.selectika-ai-commerce '{"type":"path","url":"packages/selectika/module-ai-commerce","options":{"versions":{"selectika/module-ai-commerce":"0.2.0"},"symlink":false}}'
composer require selectika/module-ai-commerce:0.2.0
```

Then run the same module-enable, setup, compilation and cache commands above. This version
override identifies a local development copy; it does not publish a package.

Open **Stores → Configuration → Selectika → AI Commerce**, choose the intended **store view**,
and configure the existing Selectika retailer name and public analytics publisher ID. Enable only
the required capabilities. These public fields never receive consumer secrets or access tokens.
Use separate store-view settings where publishers/catalog language differ.

## Native description integration, with or without the module

Use **Descriptions only — Magento REST API** (`direct`) when the merchant wants AI description
updates without waiting for a Magento code release. This path needs no module, Composer command,
PHP change or webhook receiver. It does not add a catalog feed or storefront tracking. Use
**Full Selectika Magento extension** (`extension`) when the separately installed module's catalog
and storefront features are also required. Both modes use the same native description writer;
selecting extension mode does not install the module.

This guide covers Magento 2 Open Source and Adobe Commerce on-premises/PaaS native REST, not
Magento 1 or Adobe Commerce as a Cloud Service (SaaS). See Adobe's
[authentication overview](https://developer.adobe.com/commerce/webapi/get-started/authentication/).
Validate the merchant's actual version and customizations; this is not an all-version compatibility
claim. Selectika staff must first confirm deployment of the connection editor, API and publishing
worker, and access to private credential storage. This guide and the module's package release
alone do not establish that backend readiness or activate any merchant.

### 1. Prepare the target

Agree on the canonical public HTTPS Magento installation URL, an explicit store-view **Code**
(**Stores → All Stores → the intended Store View**), one product's exact SKU, and either
`description` or `short_description`. The URL must exclude `/rest`, product paths, credentials,
query parameters and fragments; retain an installation subdirectory if applicable. Use the final
host without redirects. Private/localhost destinations are rejected.

Do not assume the code is `default`; `all` and `admin` are rejected. Confirm attribute scope and
store-view inheritance with the merchant, especially for customized global attributes. A numeric
product entity ID is not automatically a SKU. Deliberately choose the parent or variant product
whose description should change, and keep its original text for the pilot.

### 2. Create and authorize the Magento integration

The merchant's Magento administrator performs these steps:

1. Open **System → Extensions → Integrations → Add New Integration**, name it
   `Selectika descriptions`, and provide a real contact email if required.
2. Leave **Callback URL** and **Identity Link URL** empty for this manually activated integration.
   If asked for **Your Password**, enter it only in Magento. Adobe documents this manual flow in
   its [integration setup instructions](https://developer.adobe.com/commerce/extensibility/starter-kit/integration/create-integration);
   installing that starter kit is not required here.
3. Under **API → Resource Access → Custom**, select **Catalog → Inventory → Products**,
   resource `Magento_Catalog::products`. Do not grant `All`.
4. Save, select **Activate**, review the permissions and select **Allow**. Securely retain the
   **Consumer Key**, **Consumer Secret**, **Access Token** and **Access Token Secret** from
   **Integration Tokens for Extensions**, then select **Done**. See Adobe's
   [activation instructions](https://experienceleague.adobe.com/en/docs/commerce-admin/systems/integrations).

The native product resource also authorizes other product operations; Magento has no
description-only field ACL for this endpoint. Selectika restricts its own update payload to the
selected description attribute. A hard field-level authorization boundary would require a
separate Magento customization. See the native
[ACL](https://github.com/magento/magento2/blob/2.4-develop/app/code/Magento/Catalog/etc/acl.xml) and
[product API resources](https://github.com/magento/magento2/blob/2.4-develop/app/code/Magento/Catalog/etc/webapi.xml).
The merchant owns the integration and can revoke it. Do not share the administrator password,
paste OAuth values into tickets, or reuse the separate module feed token.

### 3. Save the connection in Selectika

Selectika staff with Admin access opens the retailer's **Settings → Server → Platform connections
→ Magento**. These controls are currently staff-only. In **Magento connection**:

| Control                                                             | Value                                                                |
| ------------------------------------------------------------------- | -------------------------------------------------------------------- |
| Enable Magento connection                                           | Enable the connection; publishing is configured separately           |
| Integration                                                         | Descriptions only — Magento REST API                                 |
| Store URL                                                           | The canonical public HTTPS installation URL                          |
| Store view code                                                     | The explicit storefront code agreed above                            |
| Product SKU source                                                  | Selectika item ID (mapped product SKU), Feed parent_sku, or Feed sku |
| Description field                                                   | Description or Short description                                     |
| Consumer key / Consumer secret / Access token / Access token secret | All four values from the same active integration                     |

The SKU choices read `mId`, `sourceObj.parent_sku`, or `sourceObj.sku`, respectively. Compare the
actual feed value with Magento before selecting one. The module feed example below uses
`sourceObj.parent_sku` for parent descriptions; other feeds may differ.

Select **Save connection**, then **Test saved connection**. The test uses persisted settings and
performs an authenticated catalog read. It does not write a product or verify write access. A
configuration marked ready means settings and credentials exist, not that a live publish passed.
If saving reports a failed runtime refresh, staff must reload the retailer before publishing.

OAuth values are write-only in the UI and stored in Google Secret Manager. Retailer configuration
holds a backend-managed version reference; settings responses expose neither that reference nor
the secrets. Leave **all four fields empty** to retain saved credentials. To replace them, submit
all four values together. Empty fields do not delete credentials.

### 4. Use the existing approval and publication flow

Connection setup does not enable AI generation or publishing. Staff configures the existing
description settings at `server.productsApiControl.createDescription.writeback`: `enabled: true`,
`platform: "magento"` (lowercase) and, for the pilot, `publishMode: "pending_approval"`. Preserve
the retailer's other settings. `immediate` remains available when the merchant explicitly chooses
the existing automatic publication policy.

In the existing AI Description workflow (`/actions/ai-description`), review one approved test
product in the agreed store view. With pending approval, the draft stays in Selectika until
publication is approved. Approval while writeback is disabled can mark content reviewed locally;
it is not proof that Magento changed.

On publication, Selectika reads the exact SKU, writes only the selected custom attribute if the
content differs, and reads the same product again to compare the saved text. All three requests
use `/rest/{storeViewCode}/V1/products/{URL-encoded-SKU}`. A successful PUT alone is not acceptance;
a readback mismatch is a failure. Verify delivery status, the Magento value and the storefront in
the intended language. Check other attributes/store views against the agreed scope. Product-save
extensions and storefront caches remain part of merchant-specific validation. Expand beyond the
pilot only after acceptance; retain the old text for a deliberate restore if required.

Selectika signs each request using OAuth 1.0a **HMAC-SHA256**, a fresh nonce and UTC timestamp,
with all four credentials. It sends `Authorization: OAuth …`, not a static Bearer token. See
[Adobe OAuth authentication](https://developer.adobe.com/commerce/webapi/get-started/authentication/gs-authentication-oauth).
Do not enable **Allow OAuth Access Tokens to be used as standalone Bearer tokens** as a workaround;
Adobe describes that legacy option as disabled by default in its
[token authentication documentation](https://developer.adobe.com/commerce/webapi/get-started/authentication/gs-authentication-token).

### Rotation and troubleshooting

Coordinate Magento **Reauthorize** with Selectika, then replace all four current values in the
editor, save and retest. Reauthorization issues a new access token and token secret. Credential
replacement creates a new private secret version; older versions are not automatically disabled
by this implementation and require the infrastructure team's retention process. Disabling the
Selectika connection or publishing does not revoke the Magento integration or delete secrets.

| Symptom                            | Check                                                                                                             |
| ---------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Selectika 403 / missing editor     | Staff Admin role and deployed Dashboard/API version                                                               |
| Save fails                         | Complete four-field replacement, valid settings and Secret Manager permissions                                    |
| Save conflict (409)                | Select Reload, review the latest connection, then reapply the intended change                                     |
| Magento 401                        | Active integration, matching credentials, reauthorization, synchronized clocks and preserved Authorization header |
| Magento 403                        | Products resource, authorization after permission changes, and WAF rules for PUT as well as GET                   |
| Magento 404 / missing product      | Installation URL, REST route, store code, exact parent/variant SKU and product assignment                         |
| Redirect, login page or HTML       | Final canonical URL, staging access gate, CDN challenge or WAF; redirects are not followed                        |
| TLS / DNS / timeout                | Valid certificate chain, public DNS and server-to-server connectivity                                             |
| Magento 400                        | Attribute availability, content constraints and custom product-save validation                                    |
| Read succeeds but no publish       | Existing writeback policy, lowercase platform value and pending approval                                          |
| PUT succeeds but readback differs  | HTML transformations, concurrent edits, scope/inheritance or API caching                                          |
| API changed but storefront did not | Store view, rendered attribute and storefront/CDN caches                                                          |

Allow the required signed GET/PUT REST traffic with narrowly scoped security rules; do not disable
site-wide WAF protection. Share timestamps, SKU, store code and sanitized errors for diagnosis,
never credentials or Authorization headers. Adobe's
[OAuth error reference](https://developer.adobe.com/commerce/webapi/get-started/authentication/oauth-errors)
can help identify signature failures. No merchant is considered connected until deployment,
credential storage, authenticated read, approved write/readback and storefront checks are verified.

## Admin overview

**Selectika → Overview** in the Magento admin menu shows, for every active store view, a checklist of what the
integration needs and what to do next. **Selectika → Settings** opens the existing configuration section.

| Check | Fails or warns when |
| --- | --- |
| Selectika account | the connection is off or the retailer name is empty (fail) |
| Analytics publisher ID | empty (warning; the feed does not need it) |
| Catalog feed and token | catalog export is off, or the stored token is shorter than 32 characters (fail; the feed answers 401) |
| HTTPS store URL | the store view base URL is not `https://` (fail) |
| Hourly export job | no successful `selectika_catalog_export` cron run in the last 3 hours (warning) |
| Catalog snapshot | none, or older than 24 hours (fail; the feed answers 503) |
| Live feed test | always offered once the feed and HTTPS checks pass |

Actions, both `POST` with Magento's form key and the **Selectika Overview** ACL resource
(`Selectika_AiCommerce::overview`):

- **Build snapshot now** / **Rebuild snapshot** runs the same export as the cron job and the CLI command. It runs inside the
  admin request, so large catalogs should use the hourly job or `bin/magento selectika:catalog:export --store=<code>`.
  A failure keeps the previous snapshot and shows a fixed message; details go to the Magento log without the exception text.
- **Run feed test** requests the store's own public feed URL with its stored token in the `Authorization` header and explains the
  answer (token rejected, no snapshot, proxy failure, firewall, redirect). It exercises the CDN, proxy and firewall path, not just
  Magento. The token is only ever sent to that store view's own `https://` base URL and is never rendered in the page.

Each store view has a **Support report**: module and Magento versions, check results and the snapshot id. It contains no token,
credentials or product data. The page's styles are in `view/adminhtml/web/css/overview.css`, scoped to `.slk-overview`.

## Agent discovery links

Crawlers and AI agents that do not run JavaScript only read the server-rendered HTML. The Selectika loader adds its
widgets in the browser, so on its own the raw page of a Magento store points nowhere. This optional feature renders the
pointers on the server. It is **off on installation**.

On the **home page only** (layout handle `cms_index_index`) it prints four `<link>` tags in `<head>`:

| rel | href | type |
| --- | --- | --- |
| `service-desc` | `<origin>/retailers/<retailer>/openapi.json` | `application/json` |
| `service-doc` | `<origin>/retailers/<retailer>/agents.md` | `text/markdown` |
| `describedby` | `<origin>/retailers/<retailer>/llms.txt` | `text/plain` |
| `api-catalog` | `<origin>/retailers/<retailer>/api-catalog` (RFC 9727 linkset) | `application/linkset+json` |

`<origin>` is the commerce service origin (default `https://mcp.selectika.com`) and `<retailer>` the Selectika retailer
name, URL-encoded. These are the Selectika-hosted copies: the module does not answer `/agents.md`, and a link to the
store's own `/llms.txt` is only printed once you list it (see **Store `/llms.txt`** below), so no tag points at a page the
store cannot serve. The table is shared with the WordPress, Shopify and custom-host integrations
(`agentDiscoveryLinks` in `@slk/lib_gam/agent-commerce` and `plugins/custom/agent-commerce/php/DiscoveryLinks.php`); inside the
monorepo `tests/agent-discovery.php` compares this module's `Model/DiscoveryLinks.php` with that PHP helper.

Check that Selectika has published the four hosted documents for your store before enabling discovery.

### Product Markdown alternate

When the connection, agent discovery and catalog export are active, eligible product pages include one alternate
in the original HTML head by default. A reader can follow it without the loader, JavaScript or an MCP client.
The module uses the standard feed mapping from `examples/feed.json`, where `parent_sku` is the Selectika item ID.
For example, for retailer `my-shop` and SKU `ABC-123`, a product page includes

```html
<link rel="alternate" type="text/markdown" title="Product information and recommendations" href="https://mcp.selectika.com/retailers/my-shop/products/ABC-123.md">
```

The product handle `catalog_product_view` uses the current store view's enabled, visible simple, configurable, virtual
or downloadable product. It reads the persisted parent SKU regardless of shopper options. No visitor data, network
requests or recommendation calculations enter rendering. The link points directly to the hosted document. It leaves
the store's URLs, response format, canonical tag and language alternates unchanged.

Before upgrading, check the public product document and its canonical URL for a configurable product in each
connected store view. Select **No** for **Link to Markdown on product pages** if documents are private or unavailable,
if Selectika uses a different item ID mapping, if you restrict product pages by customer group or if the theme
already supplies a Markdown alternate. This switch controls the module's output in the original HTML. The browser
loader has separate discovery controls and preserves any Markdown alternate already in the head.

### Configuration

**Stores → Configuration → Selectika → AI Commerce → Agent discovery links**, per store view. All values are public;
nothing here is a secret and no token is stored.

| Field | Default | Meaning |
| --- | --- | --- |
| Enable agent discovery links | No | Needs **Enable connection** = Yes and the **Selectika retailer name** (Selectika account group) |
| Commerce service HTTPS origin | `https://mcp.selectika.com` | Plain `https://` origin; anything else is rejected on save. Separate from the cart transfer origin, which has no default |
| Documents this store serves itself | empty | Comma-separated `agents.md`, `llms.txt`. List one only if your web server really answers it at the store's own domain root; its link then points at `https://<store host>/agents.md` instead of the hosted copy. `openapi.json` and `api-catalog` always stay hosted |
| Answer /llms.txt from this store | Yes | Only acts while agent discovery links are enabled. The store answers `https://<store host>/llms.txt` itself (below). Switch to No on a store that already has its own llms.txt route or extension |
| Link to Markdown on product pages | Yes | Requires agent discovery, catalog export and a published product document mapped by parent SKU. Can be disabled independently per store view. |

Both the store view's secure base URL and the commerce origin must be `https://` URLs without credentials, query or
fragment. The module escapes attributes and URL-encodes the retailer name and exact product ID. A blank origin uses
the default.

### Store `/llms.txt`

Some agent audits (Lighthouse Agentic Browsing's `llms-txt`) and crawlers look for `/llms.txt` on the store's own domain,
not on the commerce host. With discovery enabled and **Answer /llms.txt from this store** = Yes (the default), the module
answers that URL with a short Markdown index: the store name, then links to the hosted capabilities document, MCP endpoint,
OpenAPI description, API catalog, agent instructions and full instructions, and the storefront. It lists **no tool or
capability**: which tools exist for a store follows its current setup, and the hosted capabilities document is the
authority. It is built from the store view and these public settings only (`Model/LlmsText.php`, dependency-free), as
`text/plain; charset=UTF-8` with `Cache-Control: public, max-age=300`.

- **Route:** `Controller/Router.php` matches the exact path `llms.txt` (registered in `etc/frontend/di.xml`, sort order 70, after
  Magento's URL rewrite, standard and CMS routers, so a merchant's rewrite or CMS page for `llms.txt` wins) and forwards it to
  `selectika/llms/index`; the standard router dispatches the forwarded request. It matches nothing else and only while the
  store view has a document to show; otherwise Magento's normal 404 applies. Placed before the standard router it would
  re-match on every pass and end in "Front controller reached 100 router match iterations". A real `llms.txt` file at the web root is served by
  the web server before Magento runs and always wins.
- **Name:** the store name customers see (**Stores → Configuration → General → Store Information → Store Name**, else the
  store group name, often "Main Website Store": set the Store Name), reduced to one safe line: control characters, brackets and angle brackets removed, 100 characters at most.
- **The head tag does not change by itself.** `describedby` keeps pointing at the hosted copy until you list `llms.txt` under
  **Documents this store serves itself**; do that only after `curl` below returns the document, so no tag ever points at a
  page the store does not serve.
- **Cache:** the response carries `public, max-age=300` and the discovery cache tags, which a tag-aware cache such as Varnish
  honours. Magento's built-in full page cache only stores responses that carry `s-maxage`, so it probably does not store this
  one (untested); the five-minute browser/CDN lifetime then bounds how stale a changed setting can look.

### Link response header

The home page response also carries the same links as an HTTP `Link` header (RFC 8288), as **one header field** with the
four values separated by commas. Magento's response object sends a single line for a header name that is not
multi-valued, so four separate `Link` headers would put only the last one on the wire. If other code has already set a
`Link` header its values are kept and relations already named there are not repeated. Nothing is sent once headers have been
sent, and a failure is logged by exception type and never thrown.

**Caching caveat.** Magento's built-in full page cache and Varnish may not replay custom response headers: a cache hit
never reaches a controller, so the module cannot add the header then, and the built-in cache replays only the headers
it stored when the page was built. On a reference site outside Magento the HTML links survived page caching and the `Link`
headers did not. **The `<link>` tags are the authoritative channel; the header is a bonus on freshly built pages.**

### Cache safety

The block (`Block/AgentDiscovery.php`) uses the current store view, public settings and, for product pages,
the public catalog item. The home page uses a separate block cache. Product links use the full page cache only
and include Magento's product identity tag. Both pages carry the discovery tags `selectika_agent_discovery`
and `selectika_agent_discovery_<store id>`. Changes to discovery settings, the connection, retailer name
or catalog export switch use `Model/Config/DiscoveryCache` or its validating subclass `DiscoveryOrigin`.
Saving through the admin triggers tag invalidation. If a concurrent request still shows the old tags,
or after an upgrade or settings change outside the admin, run `bin/magento cache:clean full_page block_html`
and purge affected HTML from any external caches.

### Verify on the store

```sh
curl -si https://shop.example/llms.txt | head -12   # 200, text/plain, starts with the store name
curl -s https://shop.example/ | grep -i 'rel="api-catalog"'
curl -s https://shop.example/ | grep -Eio '<link rel="(service-desc|service-doc|describedby|api-catalog)"[^>]*>'
curl -sI https://shop.example/ | grep -i '^link:'
curl -s https://shop.example/product.html | grep -i 'rel="alternate" type="text/markdown"'
curl -sI https://mcp.selectika.com/retailers/my-shop/products/ABC-123.md
```

Replace the sample URLs with your store and product. Test with cold and warm page caches. The home page should
contain all four tags. Its header may be absent on a cache hit. Verify that each of two different product pages
contains one Markdown alternate for its own SKU, that the document returns 200 with the expected canonical URL
and that category pages have no product alternate.

### Limits

- `/llms.txt` needs the web server to hand the path to Magento (the default Magento nginx and Apache rules do: no file, so
  `index.php`). A rule that denies or rewrites `.txt` paths, a CDN or WAF block, or a store whose root already serves its own
  file changes the result; check with `curl -i https://shop.example/llms.txt`. Not yet run in a real Magento build: the
  router forward, the full page cache behaviour of the raw response and the store-name lookup are covered by stubs only.

- Only the `cms_index_index` handle prints the four home page links. Other home page handles need theme integration.
- The tags need the core `head.additional` block (present in Luma, Blank and their child themes). A custom theme that
  removes it prints nothing.
- Tags printed by a theme or another extension are not detected. If one of these relations is already hand-placed in the
  theme, remove it there; the module de-duplicates only inside its own table and against `Link` headers already on the response.
- A merchant nginx rule that denies dot paths (for example `location ~ /\.`) blocks `/.well-known/` on the storefront but
  affects neither these tags nor the hosted URLs they point at, which are served by the Selectika commerce host, not the store.
  That is why `api-catalog` always links the hosted copy.

## Catalog export and Selectika feed configuration

Enable catalog export for one store view and set a unique random read-only feed token. Generate
64 hexadecimal characters using `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` in a private
terminal. Set the resulting token through Magento's configuration UI; it is encrypted using the
Magento encryption key and marked sensitive for configuration export. Rotate by replacing the
Magento value and the matching Selectika feed header together. Never place the token in a URL.

Magento cron publishes a snapshot hourly at minute 17. Build the first snapshot explicitly:

```sh
bin/magento selectika:catalog:export --store=default
```

Optional EAV attributes such as `size` and `material` may be absent in a clean
Magento installation. Their labels remain empty (size uses the existing `One size`
fallback); text attributes keep their raw values and select/multiselect attributes
use their store-scoped option labels. Other export failures still abort publication
and retain the previous snapshot. The CLI and Magento log report the exception type
and source filename/line without exception messages, traces, or merchant payloads.

The cron job and the CLI start in Magento's `crontab` area. The exporter switches to the
`frontend` area before it emulates the store view, because under `crontab` Magento keys the
storefront theme as `crontab/<theme>`, which is not a registered component, and the emulated
translation lookup fails with `Required parameter 'theme_dir' was not passed`. The area of the
caller is restored afterwards, so no setting is required. After upgrading from an earlier version,
run `setup:upgrade` and `setup:di:compile` as for any module change: the exporter has a new
constructor dependency (`Magento\Framework\App\State`).

The protected GET endpoint is:

```text
https://shop.example.com/selectika/feed/catalog/store/default/
Authorization: Bearer <read-only-feed-token>
```

Clients that cannot set headers may instead send the same token as `?token=<read-only-feed-token>`.
The query token is used only when the request has no `Authorization: Bearer` header (a wrong Bearer header
is never retried from the query), is validated and compared exactly like the header token, and is repeated
in the returned `next` URLs so such a client can page. Prefer the header: query strings are written to
web-server, CDN and proxy access logs and to browser history, so treat any URL that carried the token as
secret and rotate the token if one leaks. Responses send `Referrer-Policy: no-referrer`.

HTTPS is mandatory, including correct trusted-proxy HTTPS configuration in Magento. A missing,
wrong or insecure credential returns 401; missing, stale or corrupt snapshots return 503, never a
successful empty feed. Successful responses contain `results`, `next`, `snapshot_id`,
`generated_at`, `total_rows`, `total_pages`, `page`, `store_code` and `module_version`. These
authenticated fields also provide a bounded health check. Responses are private/no-store.

Start with the mapping below, then adapt language and the retailer's existing category/gender
mapping. The current generic reader requires `format: "eJsonEndpoint"`,
`factoryConvertor: "other"` and `sources[0].authentication[0]` equal to the **whole** `Bearer ...`
header value. It follows the returned `next` URLs with that same header. The initial URL must use
the queryless `/store/default/` path: the current reader appends its own `?start=...&end=...`.
These date parameters are ignored because each export is a complete snapshot.

```json
{
  "name": "REPLACE_WITH_RETAILER_NAME",
  "lang": "he",
  "factoryConvertor": "other",
  "minNumImages": 1,
  "sources": [{
    "fullUrl": "https://shop.example.com/selectika/feed/catalog/store/default/",
    "localName": "magento-default.json",
    "useLocal": false,
    "saveFeed": true,
    "format": "eJsonEndpoint",
    "additionalName": "magento-default",
    "mergeType": "eIdMerge",
    "authentication": ["Bearer REPLACE_WITH_READ_ONLY_FEED_TOKEN"]
  }],
  "fields": {
    "id": "parent_sku",
    "model": "parent_identifier",
    "title": "title",
    "description": "description",
    "pageLink": "link",
    "images": ["image_urls"],
    "price": "price",
    "salePrice": "sale_price",
    "category": ["category_path"],
    "brand": "brand",
    "fabric": "material",
    "color": "color",
    "sizes": "size",
    "simpleProductId": "id",
    "variantSku": "sku",
    "variantEntityId": "id",
    "stock": "availability",
    "inStock": {"field": "availability", "map": {"in": "in", "out": "out"}, "byQuantity": false}
  }
}
```

The feed token follows the existing authenticated-feed-source configuration visibility in
Selectika; it is not automatically moved to the private OAuth credential store. Restrict who can
read/edit retailer feed settings. Do not paste either credential type into support tickets.

Identity contract:

| Export field | Meaning | Example feed mapping |
| --- | --- | --- |
| `parent_sku` | Exact native parent SKU, standalone SKU for simple products | `fields.id` → catalog `mId`; description writeback source |
| `parent_identifier` | Parent entity ID, independent of SKU | `fields.model` |
| `sku` | Exact child/standalone SKU | `fields.variantSku` |
| `id` | Child/standalone entity ID | `fields.simpleProductId`, `fields.variantEntityId` |
| `size` | Store-view size label, `One size` when absent | `fields.sizes` |
| `color` | Parent color label, constant across that parent's rows | `fields.color` |
| `variant_color`, `color_id`, `size_id` | Exact child attribute labels/option IDs | Retained source data, no automatic parent-ID rewrite |
| `image_urls` | JSON-encoded array of product image URLs | `fields.images: ["image_urls"]` |
| `price`, `sale_price` | Decimal strings required by the generic converter | `fields.price`, `fields.salePrice` |

Use `eIdMerge` with the example's simple entity-ID variant mapping. Do not add `itemGroupId` to
that mapping: it selects a different synthetic variant format in the existing converter.
A configurable parent spanning several colors remains **one catalog entity**. Parent color must
stay constant because the existing merger groups by color before deduplicating parent IDs.
Every child size/entity/SKU is retained, but the catalog's merged images/price/color are a parent
representation, not per-color cards. Different variant prices and a color-specific widget identity
need an explicit retailer-specific mapping and matching storefront context before activation.

Exports include enabled, storefront-visible simple/configurable/virtual/downloadable products in
the store's website. Configurable children use native salability and store-view attributes.
An unsupported visible type (including bundle/grouped), a configurable without exportable
children, an empty catalog or a row over 512 KiB fails the generation and retains the prior one.
This is deliberate protection against silently replacing a catalog with an incomplete export.
Prices are native base-currency/default-customer-group catalog prices; customer-group pricing,
tax-display conversion, currency switching, staged-content preview and custom inventory plugins
require merchant validation. Category paths require the existing Selectika taxonomy mapping.

Snapshots live outside `pub/`, under `var/selectika/catalog/<storeId>`. An exclusive export lock,
temporary generation directory and atomic pointer rename prevent partial reads. Pages contain at
most 250 rows/about 2 MiB, with SHA-256 and sequential row-count validation. `next` pins the same
immutable generation even if cron publishes a replacement. Current data expires after 24 hours;
pinned generations remain usable for 48 hours and are pruned after successful exports. The reader
still accumulates the full catalog in memory, so validate its memory budget for large catalogs.
No export is computed during an HTTP feed request or checkout. Multi-node Magento deployments
must share this `var/selectika` directory between cron and web nodes with working filesystem locks
and atomic rename; local ephemeral storage on different nodes is insufficient. Cron and PHP-FPM
must share Magento's filesystem group; owned snapshot directories use setgid/group access (2770)
and files use 0660. Preserve inherited group ownership on the parent `var/selectika` path.

Do not replace Crazyline's existing feed automatically. Compare product/variant identities,
categories, images, price and stock counts in a separate pilot before changing a live source.

## Storefront, consent and native events

The Luma/Blank RequireJS adapter reuses `https://scripts.selectika.com/selectika-wc.js` and the
existing pixel. Version 0.1.2 identifies the configured retailer to the loader using the versioned
`window.__SelectikaCommerceHost` contract before loading either script, after consent. The updated
loader uses this identity even when the storefront has a different domain or an external referrer;
an explicit `?retailer=` preview override still takes precedence. Deploy the matching Selectika
loader before enabling this release. Language, widgets and placements remain configured in
Selectika's current script settings. The host contract keeps automatic placement and configured
analytics fallback enabled, including when native tracking is disabled. Set the retailer selector
`script.selectors.productIdInput` to `#selectika-product-sku` for this parent-SKU catalog.
`#selectika-selected-variant-id` and `#selectika-selected-variant-sku` expose the selected child;
`selectika:product-context` carries `{parentSku, variant}`. Unknown selections clear the child.
Hyvä, headless/PWA, custom option components and nonstandard checkout flows need a theme adapter.

The default consent gate waits before loading both the loader and pixel. Wire the merchant CMP to:

```js
window.dispatchEvent(new CustomEvent('selectika:consent', {detail: {analytics: true}}));
// Or, once the Magento adapter exists:
window.selectikaMagento.setConsent(true);
// Revocation:
window.selectikaMagento.setConsent(false);
```

Call after adapter initialization (or set the documented `selectika_analytics_consent=1` consent
cookie from the CMP before initialization). The adapter writes that session cookie with Secure,
SameSite=Lax and Path=/; Magento checks it before buffering private events. Never replay actions
that happened before consent. Revocation blocks further commands and clears queued commands; it
does not erase already sent events or another independently installed analytics runtime. Remove
legacy manual/GTM Selectika embeds during migration so they cannot initialize before this gate.

Native tracking is separately opt-in. Disabling that toggle disables this module's native event
bridge; the common loader can still initialize its configured pixel for widget analytics after
consent. It emits the existing `selectikaTrack('event', name, data)`
contract for `page_view`, `view_item`, `view_cart`, `add_to_cart`, `begin_checkout`, `purchase` with
schema version 1, `source: "storefront"`, `selectika_feature: "commerce"`, stable event IDs and
parent SKU `item_id`. Variant SKUs remain separate. Add-to-cart comes from successful Magento cart
controller completion and option-aware quote matching; private cart/order data is delivered by a
store-scoped Magento customer-data section. No email, address or payment details enter events or
full-page cached HTML. Pixel delivery is asynchronous; Magento performs no remote analytics HTTP.

The purchase event represents successful browser order placement, not confirmed payment or a
refund lifecycle. There is no server-side guaranteed-delivery backstop. Section drain is once-only;
network loss/ad blocking can lose events. Deterministic order IDs and a bounded sessionStorage
cache reduce browser replay duplicates; they do not guarantee cross-device exactly-once delivery.
Disable existing **native** commerce tags before opting in. Widget-attributed events remain
separate source/feature records: reporting must distinguish native funnel facts from widget
attribution instead of adding both `add_to_cart` or `purchase` event counts together.

The package supplies CSP host allowances for Selectika scripts/connections/images. Check the
merchant's CSP report and enforcement mode, including checkout; no blanket unsafe-inline rule is
added. Retailer-specific assets may need their own narrow policy entries.

## Packaging and release versions

The canonical package name is `selectika/module-ai-commerce`; its source repository is
[Selectika/magento2-ai-commerce](https://github.com/Selectika/magento2-ai-commerce). Release
versions come from immutable semantic Git tags such as `v0.1.0` or `v0.2.0`. Source
`composer.json` intentionally omits `version` so Packagist uses the tag rather than a second
manually maintained value. Update the runtime `Model/Config.php::VERSION` with each release.
Never move a published tag to different content. The local path-repository override above is
only for testing copied source; it does not create or publish a release.

Composer archives and GitHub/VCS archives use separate filters: `archive.exclude` and
`.gitattributes` both retain runtime PHP/XML/JS/templates, Composer registration/metadata, this
README and an approved license file if one is present. Tests, example fixtures, Git metadata,
credentials, dependency directories and build artifacts are excluded. Production autoload
classmaps also exclude tests/examples. New runtime directories require an explicit packaging
allowlist update and a package-check run.

For Packagist/GitHub, use the tagged source repository with `composer.json` at its root. A ZIP
intended for an independent Composer `artifact` repository has
different requirements: its build copy needs an explicit version derived from the validated
release tag. Do not add that generated version back to VCS metadata. Package checks establish
archive contents and autoload/registration, not publishing or Magento runtime
compatibility. See [Composer versions](https://getcomposer.org/doc/04-schema.md#version) and
[Adobe package guidance](https://developer.adobe.com/commerce/php/development/package/component).

## Validation and rollout checklist

Verified build: Magento Open Source **2.4.9** (official source commit
`755e34dd689021c5165db9d35ecff74f7dc51527`), **PHP 8.5.8** and **Composer 2.10.2**. A fresh Magento
Composer dependency installation, installation of this module's 33-file package, module enablement
and all nine `setup:di:compile` stages passed. This checks one specific build, not a compatibility
matrix. No database was installed: database setup/schema upgrades, storefront behavior, live feed
requests, tracking delivery and authenticated description writes still need merchant staging tests.

That verified build predates the agent discovery files (`Model/DiscoveryLinks.php`, `Model/StoreDiscovery.php`,
`Block/AgentDiscovery.php`, `Observer/SendDiscoveryLinkHeader.php`, the two `Model/Config/Discovery*` backend models, the
`cms_index_index` layout and template). They have not been through `setup:di:compile`, a layout merge or a storefront
render. Their XML was validated against Magento 2.4.9's XSDs, their classes loaded against its real parent classes and the
Link header was sent through its real response class outside a Magento installation; that is not a compatibility claim.
Re-run the compile and the staging checks below before enabling discovery.

The following development checks run from the Selectika monorepo checkout. Test helpers are
excluded from the installable package; merchants should use their staging checks below.

```sh
bash plugins/magento/tests/check.sh
bash plugins/magento/tests/check-package.sh
```

The real generic-converter contract test also runs from this monorepo using its installed Yarn
dependencies and pinned Node version:

```sh
NODE_OPTIONS=--max-old-space-size=8192 yarn jest --config libs/updater/jest.config.ts \
  --roots "$PWD/plugins/magento/tests" --runInBand \
  --runTestsByPath "$PWD/plugins/magento/tests/feed-consumption.test.ts"
```

That test loads the example mapping into the real `C_FormatConvertor` (`other`), `C_DbItem` and
`C_ModelCollector`; it preserves all three children across two colors plus a standalone product.

Tests cover feed authentication, failed/empty export retention, pagination and manifest
completeness, snapshot integrity/expiry/locking, same-parent cart variant matching, store-isolated
event buffering, consent, runtime replay dedupe and payload allowlisting. The agent discovery tests
(`tests/agent-discovery.php`, `tests/agent-discovery-source.php`) execute the link class (table, https gate, escaping,
relation de-duplication), the store-view service, the head block with its template, the Link header observer and the
backend models' cache tags, and check defaults, admin group, layout, event and cache safety in the module files. PHP stubs test contracts;
they do not replace Magento integration tests. XML checks verify well-formedness, not Magento XSDs.
The offline package check bounds ZIP size and entry count, checks every runtime file's hash and
path, then verifies generated Composer autoloading and module registration with a stub registrar.

Before enabling on a merchant: install and compile against its exact Magento/PHP release; build
two store-view snapshots; follow every authenticated page while publishing another snapshot;
verify bad token/HTTP/stale generation failures; compare complete feed identities and totals.
Test full-page cache across two shoppers without private HTML, consent grant/revoke, two variants
of the same parent, cart reload, checkout/order success reload, store switch and native-vs-widget
analytics. With discovery enabled, check the home links and product alternates with cold and warm caches as described
above. Then validate one explicitly approved description through Selectika's existing review
flow and the target store-view REST readback. Source checks alone do not establish runtime readiness.

Official references: [Magento module registration](https://developer.adobe.com/commerce/php/development/build/component-registration/),
[integration authorization](https://developer.adobe.com/commerce/webapi/get-started/authentication/gs-authentication-oauth/),
[private content](https://developer.adobe.com/commerce/php/development/cache/page/private-content/),
[JavaScript initialization](https://developer.adobe.com/commerce/frontend-core/javascript/init/),
[CSP](https://developer.adobe.com/commerce/php/development/security/content-security-policies/).

### Retailer AI cart transfer (staging opt-in)

The AI shopping transfer configuration group enables `/selectika/commerce/review` for the current store view.
Set the HTTPS commerce service origin and a dedicated encrypted retailer credential with `cart:handoff`.
GET renders confirmation only. POST validates Magento's form key, locks the shopper session, consumes one
short-lived ticket, validates exact simple/configurable variants and current prices and adds to the existing browser quote. It never
clears that quote or completes payment. Partial/uncertain transfers cannot replay the redeemed ticket.

The bridge requires base and current currency to match. Configurable variants use the existing `product#attribute#option` identifiers (all native configurable attributes must be present).
Configurable/bundle option mappings and other currencies need a verified store adapter. Native quote reads
alone do not prove salability, so MCP checkout remains disabled unless its authoritative preflight and this
bridge both pass staging. Existing feed credentials do not gain these permissions.

The dedicated guest-cart endpoints are POST `/selectika/cart/create`, `/selectika/cart/read`, and
`/selectika/cart/replace`. Provision the MCP custom adapter with `prefix: "/selectika/cart"` and
its own encrypted `cart_api_token`; never reuse the handoff credential. Both secrets are excluded
from configuration exports. Guest quotes are store-scoped, masked and locked during replacement.
For Nautica, install and compile this module before enabling carts; current integration has no module.
The fixture `tests/agent-variant.php` covers its composite IDs, but is not a live checkout test.
