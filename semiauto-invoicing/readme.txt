=== SemiAuto Invoicing ===
Contributors: ouraglobal, salmansh169
Tags: woocommerce, thermal receipt, packaging, pdf invoice, e-invoicing
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 8.6.0
Requires PHP: 8.0
WC requires at least: 10.0.0
WC tested up to: 11.2.1
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0-standalone.html

Local PDFs & Global E-Invoicing compliance assistant. Thermal receipts (44–80mm), PDF invoices, and packaging slips for WooCommerce.

== Description ==

"semiauto-invoicing" operates as a Tax standards-aligned document generation suite and compliance assistant for WooCommerce stores. Designed for flexibility, speed, and reliability, it assists merchants with formatting continuous thermal receipts (44mm - 80mm), professional A4 PDF invoices, and logistics packing slips directly from WooCommerce orders.


### Compliance Disclaimer

No plugin can provide complete legal, tax, or regulatory compliance. SemiAuto Invoicing operates as a software compliance assistant to help merchants format and generate store documents aligned with technical specifications. Store owners remain responsible for ensuring their accounting records satisfy applicable local, national, and international laws. This software does not provide legal or tax advice.

This plugin uses the [Freemius SDK](https://freemius.com) for license management and optional account services subject to the [Freemius Terms](https://freemius.com/terms/) and [Privacy Policy](https://freemius.com/privacy/). Data sharing occurs strictly upon administrative opt-in.

**Key Features (Free Core):**

*   **Continuous Thermal Receipts**: Optimized for 44mm, 57mm, 58mm, 76mm, and 80mm POS printers with automated "cut-line" formatting.
*   **Professional A4 PDF Invoices**: Clean 2-column header layouts with localized "Bill To", store branding, BACS direct bank transfer details, and order breakdown.
*   **Packaging Slips**: High-density logistics slips for picking and packing operations.
*   **Centralized Security Barrier**: Strict authorization checks for document downloads and defense against directory traversal.
*   **Local Rendering Engine**: High-speed, offline-first PDF generation without external API dependencies or remote tracking.
*   **Live Preview Studio**: Real-time canvas rendering with responsive device viewport switcher.
*   **Seamless Email Delivery**: Attach PDF invoices, packaging slips, or receipts directly to WooCommerce transactional customer emails.

== Source Code & Build Process ==

* Public Source Repository: [SemiAuto Invoicing - GitHub](https://github.com/ouraglobal/semiauto-invoicing/)
* Build Process: All JavaScript and CSS source files in the `assets/` directory are unminified, human-readable Vanilla JavaScript and CSS written directly for native browser execution. No compilation or transpilation build step is required.


**Premium Billing Ledger & Global E-Invoicing (Paid):**

*   **Complete Billing Document Suite**: Generates Credit Notes (`381` per refund, cancellation, or post-issue price reduction), Corrected Invoices (`384`), Replacement Invoices (`380` credit-and-rebill on linked orders), Debit Notes (`383` / `380`), Advance / Deposit Invoices (`386` / `380`) with automatic final-invoice deduction, consolidated B2B Periodic Summary Invoices, separate Services Documents, POS Kitchen Copies, and Alternate Profile companion PDFs/XMLs.
*   **Order Metabox Document Control & Immutable Ledger**: Replaces the static invoice row with an interactive Document Tree tracking `Draft`, `Issued`, `Superseded`, and `Cancelled` states. Issued documents lock their financial snapshot against silent edits or order deletion, with a store-wide Billing Documents ledger and CSV export.
*   **Guided Post-Issue Actions, Partial Payments & Delivery Holds**: Trigger corrections, line-level price reductions, debit notes, advance invoices, or refund restorations (and debit-note reversals) directly from the order screen. Record partial payments (amount, date, reference) without mutating WooCommerce order status, and enter inline delivery dates or invoicing periods when an e-invoice waits on mandatory supply data.
*   **International E-Invoicing Standard Engine**: UBL 2.1 and UN/CEFACT CII XML generation for 13 profiles aligned with their official rules (Peppol BIS Billing 3.0 with the 3.0.21 code lists and Norwegian EHF rules, PINT EU, Singapore PINT SG, Malaysia PINT MY, UAE PINT AE, Australia / New Zealand PINT A-NZ, Japan PINT JP, Oman PINT OM 1.0.1, German XRechnung 3.0.2, Factur-X / ZUGFeRD 2.5 with Chorus Pro, Italian FatturaPA 1.2.3, Spanish Facturae 3.2.2 with VERI*FACTU, and Polish KSeF FA(3)).
*   **PDF/A-3 Hybrid Invoicing**: Embeds validated Factur-X XML and sRGB ICC color profiles directly into PDF/A-3 archives passing veraPDF conformance checks.
*   **Cross-Border Dynamic Routing & Diagnostics**: Automated 81-transition cross-border routing matrix, pre-flight compliance checks, and an Engine Issues log that halts invalid XML output with actionable fix prompts.
*   **Peppol Access Point Gateways**: Automated outbound transmission, SMP participant lookup, and signed webhook status sync via StoreCove API and A-Cube Peppol API (UBL XML or JSON), one gateway per document with an optional fallback.
*   **StoreCove Delivery Networks**: Optional national networks next to Peppol, switched on per network: Italy SDI, Spain FACe and FACeB2B, Poland KSeF, India IRP (GST e-invoice), and e-mail delivery for business buyers without a Peppol ID.
*   **Adaptive B2B/B2G Checkout & Product Tax Meta**: Country-specific buyer fields (Classic and Block checkout) shown only for the countries and networks that use them (VAT/TRN, Peppol ID, SDI, DIR3, Leitweg-ID, Chorus Pro, GSTIN, TIN/BRN, Norwegian Brønnøysund lookup) with check-digit validation, plus product-level UNCL5305 tax categories and commodity codes.
*   **High-Precision Math & Official Central Bank FX**: 6-decimal EN 16931 / PINT tax reconciliation and dual-currency tax conversion using official rates from the ECB, Norges Bank, Bank Negara Malaysia, and the Central Bank of the UAE.
*   **Sequential Numbering, POS & Operations**: Mutex-locked sequential numbering per document series, POS cashier roster, taxable fixed/percentage checkout fees, Code-128 barcodes, payment QR codes, bulk ZIP downloads, and statutory retention protection.

Upgrade to SemiAuto Invoicing Premium: [Website](https://ouraglobal.ae/semiauto-invoicing/) | [Pricing](https://ouraglobal.ae/semiauto-invoicing/#pricing) | [Terms of Purchase](https://ouraglobal.ae/semiauto-invoicing/terms-of-purchase/) | [Privacy Policy](https://ouraglobal.ae/privacy-policy/)

== Step by Step Guides ==

For complete step by step guides visit: [Guides Hub](https://ouraglobal.ae/semiauto-invoicing/guides-hub)

== External services ==

This plugin connects to the [Freemius API](https://api.freemius.com), provided by Freemius, Inc., for license management and optional account services. Data is only sent after an administrator opts in on the Freemius opt-in screen or account page; skipping the opt-in sends no data. When opted in, the administrator's name and email, site URL and language, WordPress and PHP versions, and plugin version are shared (plus the list of active plugins and themes only if separately permitted). Customer and order data is never sent. [Terms](https://freemius.com/terms/) | [Privacy Policy](https://freemius.com/privacy/)


== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/semiauto-invoicing` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to **WooCommerce -> Settings -> SemiAuto Invoicing** to configure store branding, template designs, and document options.

== Frequently Asked Questions ==

= How do I customize my store logo on invoices and receipts? =
Navigate to **WooCommerce -> Settings -> SemiAuto Invoicing -> General** (Business Identity section), click **Select / Upload Image**, and select your store logo from the WordPress Media Library. The logo is resolved locally and embedded securely.

= Where are generated PDF documents stored? =
Documents are generated locally and stored inside your WordPress uploads directory (`wp-content/uploads/semiauto-invoicing/`). The plugin automatically generates defensive `.htaccess` (for Apache / LiteSpeed), `web.config` (for Microsoft IIS), and `index.php` silence files to block direct HTTP directory browsing and serves downloads through authenticated endpoints.

= How do I secure stored documents on Nginx servers? =
Because Nginx does not read runtime `.htaccess` files, add the following location block to your site's Nginx server configuration:

`location ^~ /wp-content/uploads/semiauto-invoicing/ { deny all; return 403; }`

This blocks direct web access to the physical storage folder while authenticated customer and admin downloads continue to function seamlessly through the plugin's secure PHP endpoints.

= Can developers filter the document storage root path? =
Yes, developers can customize the storage directory using the `ogpsr_document_storage_root` filter. The filter includes fail-safe sanitization and validation to ensure compatibility with your host environment.

= Can customers download their invoices from My Account? =
Yes, authenticated customers can download their PDF invoices directly from the WooCommerce My Account orders screen.

= What global e-invoicing formats and gateways are supported in Pro? =
Our premium engine supports server-side PEPPOL BIS Billing 3.0, PINT EU (V1.1.1), Singapore PINT (SG V1.4.1), Malaysia PINT (MY V1.3.1), UAE PINT (PINT-AE), Australia/New Zealand PINT (AUNZ-PINT V1.1.3), Japan PINT (PINT-JP), Oman PINT (PINT OM V1.0.1), Factur-X 1.09.2 / ZUGFeRD 2.5.2 (PDF/A-3), German XRechnung (3.0.2), Italian FatturaPA (1.2.3, SdI), Spanish Facturae (3.2.2, VERI*FACTU) and Polish KSeF FA(3) XML generation.

Additionally, Pro features native Peppol Access Point transmission via StoreCove API v2 and A-Cube Peppol API across international jurisdictions. It operates on a transparent Bring Your Own Key (BYOK) model—merchants connect directly using their own gateway credentials without recurring gateway markups or middleware lock-in.


= Is this plugin compatible with High-Performance Order Storage (HPOS)? =
Yes, SemiAuto Invoicing is declared and tested for WooCommerce High-Performance Order Storage (HPOS / Custom Order Tables).

= How does the plugin handle GDPR, Erasure, and Document Retention? =
SemiAuto integrates natively with the WordPress Personal Data Exporter and Eraser. Non-statutory caches and tokens are purged upon request. Invoices and receipts may be retained locally for statutory accounting requirements (customizable via the `ogpsr_privacy_retain_financial_records` filter).

Data Inventory:
* Customer details: Formatted inside generated documents from order data.
* Order identifiers: Stored in standard order metadata.
* Generated documents: Saved locally in protected upload directories.
* Diagnostic logs: Stored locally; sensitive credentials are never logged.
* Licensing metadata (Opt-in only): Handled by Freemius; never tracks customer transactional data.

= Which image formats are supported for store logos? =
SemiAuto Invoicing supports PNG, WebP, and JPEG images. For optimal print clarity on continuous thermal rolls and high-resolution A4 prints, we recommend a PNG with a transparent background (at least 600px wide). Vector SVGs are excluded by design to prevent document rendering distortion and safeguard server security against XML and SSRF vulnerabilities.

== Upgrade Notice ==

= 8.6.0 =
Settings sections are shown as clean white cards, also on phones, and the Premium feature overview on each tab is easier to read.

== Screenshots ==

1. Admin Settings Page
2. Order Meta Box Example
3. A4 Invoice Example
4. Order list page 

== Changelog ==

= 8.6.0 =
* Admin: every settings section is one white card, also on phones (no sideways scrolling).
* Admin: the Premium feature overview on each settings tab is rewritten in plain language and lists the 8.6.0 features (new countries and tax-office connections, conditional fees, multi-currency totals).

[See changelog.txt for full release history prior to v8.6.0]

== Third-Party Libraries & Copyright ==

This plugin bundles the following third-party software and open-source libraries:

* Dompdf (HTML to PDF rendering engine)
  License: LGPL-2.1-or-later
  Source: https://github.com/dompdf/dompdf

* php-font-lib (TrueType font parsing and subsetting)
  License: LGPL-2.1-or-later
  Source: https://github.com/dompdf/php-font-lib

* php-svg-lib (SVG image parser for PDF generation)
  License: LGPL-3.0-or-later
  Source: https://github.com/dompdf/php-svg-lib

* Masterminds HTML5-PHP (Standards-compliant HTML5 parser)
  License: MIT
  Source: https://github.com/Masterminds/html5-php

* Sabberworm PHP CSS Parser (CSS stylesheet parser)
  License: MIT
  Source: https://github.com/MyIntervals/PHP-CSS-Parser

* Freemius WordPress SDK (Freemius integration and software licensing)
  License: GPL-3.0-or-later
  Source: https://github.com/Freemius/wordpress-sdk


