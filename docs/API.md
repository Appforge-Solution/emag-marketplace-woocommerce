# Marketplace API coverage

Reviewed against eMAG and Fashion Days Marketplace API v4.5.1, dated 2 March 2026. Section numbers refer to that document. The plugin does not redistribute the seller documentation.

| Reference | Implementation |
| --- | --- |
| 1.1–1.4 | Five platform-specific HTTPS hosts, Basic authorization, one api-3 prefix, form POST with a JSON data field except where a specific method is documented. Only boolean false in isError indicates success. A failed product documentation check may still create an offer. Check the seller portal before resubmitting. |
| 1.5 | Shared per-account budgets of 12/s and 720/min for orders, 3/s and 180/min for other routes. EAN lookup uses 5/s, 200/min and 5,000/day. Limits use WordPress transients and fixed windows. Concurrent workers may still receive HTTP 429. The client exposes Retry-After to jobs. Writes are never automatically replayed on an ambiguous transport failure. |
| 1.6, 5.2 | Polling works without callbacks. Optional order callbacks accept GET or POST at /wp-json/emag/v1/callback/order.new, order.updated or order.canceled. Provide account_id and order_id. Authenticate with X-Emag-Secret or a token parameter. Prefer a header where possible and exclude callback query strings from access logs. The shared secret is stored locally in the `emag_wc_callback_secret` option (retrieve via `wp option get emag_wc_callback_secret` after first callback registration or set it explicitly with `wp option update`). Only numeric identifiers and the event enter the queue. |
| 2.1–2.4 | Category read/count, language and characteristic value pagination, mandatory EAN and warranty flags, family characteristics and category access. VAT and handling time use the seller account's reference data. Characteristic mapping rules can supply an explicit id and tag for repeated characteristics. |
| 2.5–2.11 | Product offer read/count/save, lightweight offer save, measurements in mm and g, and GET documentation/find_by_eans in batches of 100. Product validation is independent of price validation. Translated statuses extend through 17. First publication requires price bounds and a mapped, authorized category. Foreign offer currency is limited to EUR or PLN. Bulgarian platforms default to EUR. |
| 2.12 | The text refers to separate Swagger documentation for commission. No guessed commission request is sent. |
| 3–4 | JSON PATCH offer_stock/{sellerId}, campaign proposals with seller id, price and allocated stock, GET smart-deals-price-check with productId. The admin form covers basic proposals. Campaign-specific intervals and voucher terms require the seller portal or a custom payload. |
| 5 | Order read/count/save, acknowledgement by ID, order/{id}/unlock-courier and order/attachments read/save. Only new complete seller orders are acknowledged. The follow-up read refreshes the local order. Edit and reversal windows depend on remote state. The plugin does not offer a local cancellation or storno workflow. |
| 6 | AWB read/save, seller pickup address and receiver locality, courier restrictions, COD and currency, parcel and envelope counts, kg/cm dimensions, package presets and order volumetry. Labels use GET with emag_id at the unversioned paths in the examples. PDF bytes are checked and streamed. ZPL is base64-decoded. Localities use name and country filters, with postcode matching locally. |
| 7 | RMA read/count/save, request_status 1–7 and the documented transition matrix. Only final monetary returns are eligible for recording a refund. No gateway payment is initiated. Refund values are treated as line totals. |
| 8 | Invoice categories, invoice/read and customer-invoice/read. Both feeds accept up to 1,000 records per page. Nested invoices are indexed by their alphanumeric number, date and account. The API text specifies no invoice count or PDF route. |

## Validation boundaries

The supplied text does not include all embedded example bodies. In particular it describes the stock PATCH headers without a complete JSON example and gives conflicting ZPL method labels. The implementation uses the stock warehouse array and the explicit GET label examples. Verify these calls, response formats, seller permissions, VAT, voucher splits and return amounts with an authorized test account before live use.

Scheduled imports are bounded recent-page scans. They are not a full historical backfill. Product ownership, campaign eligibility, final shipping dimensions and legal invoicing remain seller responsibilities. Test accounts should use representative products and a separate store.
