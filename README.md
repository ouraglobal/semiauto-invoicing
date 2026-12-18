=== SemiAuto Invoicing – PDF Invoices, Receipts & E-Invoicing for WooCommerce ===
Contributors: ouraglobal, salmansh169
Tags: pdf invoice, packing slip, e-invoicing, peppol, thermal receipt
Requires at least: 6.0
Tested up to: 7.2.0
Stable tag: 8.6.7
Requires PHP: 8.0
WC requires at least: 10.0.0
WC tested up to: 11.4.1
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0-standalone.html

WooCommerce PDF invoices, packing slips, credit notes & thermal POS receipts, plus Peppol, XRechnung, ZUGFeRD & Factur-X e-invoicing.

== Description ==

**Set your rules once. Every order follows them.** SemiAuto Invoicing creates a professional PDF invoice, a packing slip for your warehouse and a thermal POS receipt for your receipt printer when an order reaches the status you choose, and attaches them to the WooCommerce emails you pick. That part is free, with no limits on orders or documents. When a business buyer or a tax authority asks for an e-invoice, Premium creates it from the same order (Peppol BIS Billing 3, PINT EU, PINT AE, PINT SG, PINT MY, PINT JP, PINT A-NZ, PINT OM, XRechnung, ZUGFeRD / Factur-X, FatturaPA, Facturae or KSeF), checks it before it is issued and can send it through your connected provider.

Your documents are created on your own WordPress site. There is no PDF service to subscribe to, we charge no fee per document, and the free plugin sends no customer or order data away. Install it, add your logo and business details, choose Automatic, and the invoice goes out with the completed-order email. If a document cannot be created, the plugin emails you, so you only step in when something needs you.

**Learn More:** [Feature Comparison](https://ouraglobal.ae/semiauto-invoicing/#comparison) | [Documentation](https://ouraglobal.ae/semiauto-invoicing/documentation/) | [Guides Hub](https://ouraglobal.ae/semiauto-invoicing/guides-hub) | [Live Demo](https://playground.wordpress.net/?mode=seamless&blueprint-url=https://ouraglobal.ae/wp-content/uploads/playground-demo/demo-download.php?file=blueprint)

### Why store owners choose SemiAuto Invoicing

* **Set it once, then let it run** – choose Automatic and each invoice is created when the order is completed and attached to its email. PDF invoices, packing slips and thermal receipts share one setup, one design and one secure storage, so one plugin does the work of three.
* **Your data stays yours** – invoices are created and stored on your own server. The free plugin sends no customer or order data to an outside service.
* **Prints right the first time** – pick your paper roll (44, 57, 58, 76 or 80 mm) and the thermal receipt is laid out for that width, with a cut line for your POS printer.
* **Looks like your brand** – your logo, colours, fonts, footer, terms and conditions and bank details on every document. The live preview shows each change before a customer sees it.
* **Ready for the e-invoicing mandates** – Germany, France, Italy, Spain, Poland, Belgium, Norway, Singapore, Malaysia, the UAE and Oman are covered in Premium, each with its official formats. So are Japan, Australia and New Zealand, where e-invoicing is still mostly voluntary. Every e-invoice is checked first, and if something is missing you see what to fix and where.
* **Test before you commit** – connect your own StoreCove or A-Cube account (sandbox or production credentials) in the [Live Demo](https://playground.wordpress.net/?mode=seamless&blueprint-url=https://ouraglobal.ae/wp-content/uploads/playground-demo/demo-download.php?file=blueprint) and send test or real e-invoices over Peppol or other supported networks before you change anything in your own store.
* **Built for today's WooCommerce** – High-Performance Order Storage (HPOS), the classic order storage, the block checkout and the classic checkout.


### Compliance Disclaimer

No plugin can guarantee complete legal, tax or regulatory compliance. SemiAuto Invoicing is a software assistant: it builds invoices, receipts and e-invoices from your WooCommerce data following the published technical specifications of each format. Store owners remain responsible for their accounting records and for meeting the local, national and international rules that apply to them. This software does not provide legal or tax advice.

This plugin uses the [Freemius SDK](https://freemius.com) for license management and optional account services subject to the [Freemius Terms](https://freemius.com/terms/) and [Privacy Policy](https://freemius.com/privacy/). Data sharing occurs strictly upon administrative opt-in.

**Key Features (Free Core):**

* **WooCommerce PDF Invoices**: Answer the questions customers ask about an invoice before they ask them: what they bought, how much tax they paid and when payment is due. Each A4 PDF invoice carries a clear two-column header, "Bill To" and shipping details, your logo, the order lines with SKU and EAN, coupons, taxes per rate, payment terms, a due date, your terms and conditions and your bank details for direct bank transfer (BACS).
* **Packing Slips**: Give your team a clear list to pick and pack from. Compact packing slips (delivery notes) show the products, quantities and shipping address, and no prices, so they can travel in the parcel.
* **Thermal POS Receipts**: Hand your customer a clean till-style receipt. Prints on 44 mm, 57 mm, 58 mm, 76 mm and 80 mm thermal receipt printers, with an automatic cut line, header and footer text, tax lines and coupon codes.
* **Automatic Generation**: Stop creating invoices by hand. Choose Automatic, or decide for yourself when each document is created (for example when an order is processing or completed) and which WooCommerce emails carry it as a PDF attachment. After that, the plugin does it for every order. If a document cannot be created, you get an email with the reason, so you hear it from the plugin and not from a customer.
* **Customer Downloads**: Fewer "can you resend my invoice?" emails: logged-in customers download their invoices and receipts from WooCommerce My Account > Orders through a secure link.
* **Live Preview Studio**: See the result before your customers do. Change fonts, colours, line height and layout and the invoice or receipt updates at once, on desktop, tablet and phone sizes.
* **Local Rendering Engine**: No outside PDF service to pay for or depend on. PDFs are rendered on your own server with the bundled Dompdf engine: no external API, no remote tracking, no per-document fees.
* **Protected Storage**: Invoices contain names, addresses and prices, so access to them is controlled. Documents live in their own uploads folder protected by automatic `.htaccess`, `web.config` and `index.php` files, and are served only through authorised download links with a guard against directory traversal.
* **HPOS and Privacy Ready**: Works with WooCommerce High-Performance Order Storage and the classic order storage, and with the WordPress personal data exporter and eraser.
* **Activity Log**: Check instead of guessing: an optional local log shows which documents were created and when.

**Premium Billing Ledger & Global E-Invoicing (Paid):**

Everything above stays free, with no limits on orders or documents. SemiAuto Invoicing Premium automates the rest for stores that invoice businesses or public bodies. An order is completed: the invoice is issued and locked, the e-invoice is created in your buyer's format, checked and, if you switch it on, sent through your connected provider. A customer returns an item: the credit note can follow the same way. If something is missing, it stops and tells you what to fix. You choose what runs by itself and what waits for you. If you only sell to consumers, the free plugin is usually enough. Plans start at $131.88 a year for one store; e-invoice delivery providers charge their own fees. Premium includes:

* **Complete Billing Document Suite**: Handle a refund or a wrong invoice with the right document, created from the order. Credit notes (`381`) for every refund, cancellation or price reduction after issue, corrected invoices (`384`), replacement invoices (credit and rebill), debit notes (`383` / `380`), advance and deposit invoices (`386` / `380`) deducted automatically on the final invoice, periodic B2B summary invoices, separate services documents, POS kitchen copies and alternate-profile companion PDFs and XMLs.
* **Document Control and Immutable Ledger**: Always know which invoice is the valid one. An order box shows every document as Draft, Issued, Superseded or Cancelled. Issued documents lock their amounts against silent edits or order deletion, with a store-wide billing documents ledger and CSV export for your accountant.
* **Guided Post-Issue Actions**: Fix a billing problem without undoing the order. Corrections, line-level price reductions, debit notes, advance invoices, partial payments (amount, date, reference) and delivery holds, all from the order screen and without changing the WooCommerce order status.
* **E-Invoicing Engine for 13 Profiles**: Sell to business buyers in more countries without a separate plugin for each format. UBL and UN/CEFACT CII e-invoice XML built to the official rules of each profile and checked before it is issued: Peppol BIS Billing 3 (with the Norwegian EHF rules), Peppol PINT EU, PINT SG, PINT MY, PINT AE, PINT A-NZ, PINT JP and PINT OM, German XRechnung, Factur-X / ZUGFeRD with Chorus Pro, Italian FatturaPA, Spanish Facturae with VeriFactu, and Polish KSeF FA(3).
* **ZUGFeRD and Factur-X Hybrid PDF/A-3 Invoices**: One file for your buyer and for their accounting software: people read the PDF, the software reads the data. The validated XML and an sRGB colour profile are embedded in a PDF/A-3 invoice that passes veraPDF checks.
* **Cross-Border Routing and Diagnostics**: Find the mistake before your buyer does. Each buyer automatically gets the e-invoice format of its country, with pre-flight checks and an Engine Issues log that stops an invalid e-invoice and says exactly what to fix and where. If an e-invoice is refused, fails to send or is rejected later, an email tells you.
* **Peppol Delivery through StoreCove and A-Cube**: Let each e-invoice go out by itself, or send it with one click, and see its delivery status on the order. It goes over the Peppol network through your own StoreCove or A-Cube account (bring your own key, no markup), with SMP receiver lookup, status updates by signed webhook, one send at a time per document and no duplicate sending after a lost connection.
* **More Delivery Networks**: Reach buyers who are not on Peppol. Through StoreCove: Italy SdI, Spain FACe and FACeB2B, Poland KSeF, India IRP (GST e-invoice) and e-mail delivery for buyers without a Peppol ID. Through A-Cube: Peppol, Belgium, Norway, Slovakia, the UAE, Italy SdI, Spain VeriFactu and Poland KSeF.
* **Received E-Invoices Inbox**: Keep the e-invoices you receive next to the ones you send. Purchase invoices and credit notes your business receives over Peppol are kept in WordPress with no limit, in a paged inbox with download and a "not downloaded" filter.
* **Adaptive B2B / B2G Checkout**: Collect the right tax details at checkout instead of chasing them by email later. VAT / TRN number, Peppol ID, SIREN, Leitweg-ID, SDI code, DIR3 codes, GSTIN, TIN / BRN and other buyer fields appear on the block and classic checkout only for buyers who need them, with check-digit validation.
* **Accurate Tax Maths and Official Exchange Rates**: Invoice totals that match the WooCommerce order. 6-decimal EN 16931 and PINT tax reconciliation, and tax currency conversion with official rates from the ECB, Norges Bank, Bank Negara Malaysia and the Central Bank of the UAE.
* **Numbering and POS Operations**: Give your accountant a number series without gaps. Gap-free sequential numbering per document series, POS cashier roster, taxable checkout fees, Code-128 barcodes, payment QR codes, bulk ZIP downloads and statutory retention protection.

### E-invoicing by country (Premium)

**Germany – XRechnung and ZUGFeRD (E-Rechnung).** Germany's e-invoicing rules (E-Rechnung) expect structured invoices between businesses and for public buyers. SemiAuto Invoicing creates XRechnung for public buyers with their Leitweg-ID, and ZUGFeRD hybrid PDF/A-3 invoices that open as a normal PDF and import straight into accounting software. Every XRechnung and ZUGFeRD invoice is checked against the official KoSIT rules first, and can be delivered through StoreCove or A-Cube.

**France – Factur-X and Chorus Pro (facture électronique).** For public buyers, SemiAuto Invoicing creates Chorus Pro ready Factur-X invoices with the buyer's SIRET, service code and engagement number. For the French e-invoicing reform it adds SIREN identifiers, the goods / services statement and the reform checks of the DGFiP, and a "French e-Invoicing Start" setting for the September 2026 or September 2027 start date. Factur-X invoices are hybrid PDF/A-3 files that any buyer can open.

**Italy – FatturaPA and the SdI (fattura elettronica).** Create FatturaPA invoices with the codice destinatario, PEC and codice fiscale your Italian buyers give at checkout, and deliver them to the SdI through StoreCove or A-Cube.

**Spain – Facturae, FACe and VeriFactu (factura electrónica).** Create Facturae for public buyers with their DIR3 codes and FACe delivery, report sales to VeriFactu through A-Cube, and reach Spanish businesses over FACeB2B through StoreCove.

**Poland – KSeF FA(3) (e-faktura).** Create KSeF FA(3) invoices for the Krajowy System e-Faktur, with NIP validation and local-government (JST) buyers, and send them through StoreCove or A-Cube.

**Peppol across Europe – Peppol BIS Billing 3 and PINT EU.** Reach businesses and public bodies in Belgium, the Netherlands, Norway (EHF), Denmark, Sweden, Switzerland, the United Kingdom and every other Peppol country with Peppol BIS Billing 3, or with the newer PINT EU. Peppol BIS 3 and PINT EU invoices go out through your StoreCove or A-Cube account.

**Singapore – PINT SG for InvoiceNow.** PINT SG invoices with your UEN and GST registration, ready for InvoiceNow.

**Malaysia – PINT MY for MyInvois.** PINT MY invoices with the buyer's TIN, BRN and SST numbers, tax in MYR at the official Bank Negara Malaysia rate, for the MyInvois programme.

**United Arab Emirates – PINT AE.** PINT AE invoices with TRN numbers, the buyer's emirate and trade licence, and VAT in AED at the Central Bank of the UAE rate. PINT AE invoices can also go through A-Cube's UAE service.

**Japan – PINT JP.** PINT JP invoices for Japan's qualified invoice system, with the registration number (T-number) and consumption tax in JPY.

**Australia and New Zealand – PINT A-NZ.** PINT A-NZ invoices with ABN, NZBN and GST numbers for Australian and New Zealand buyers.

**Oman – PINT OM.** PINT OM invoices for Oman, including third-party, deemed supply, profit margin, special zone and prepayment invoices.

**Upgrade to SemiAuto Invoicing Premium:** [Website](https://ouraglobal.ae/semiauto-invoicing/) | [Pricing](https://ouraglobal.ae/semiauto-invoicing/#pricing) | [Terms of Purchase](https://ouraglobal.ae/semiauto-invoicing/terms-of-purchase/) | [Privacy Policy](https://ouraglobal.ae/privacy-policy/)

== Source Code & Build Process ==

* **Public Source Repository:** [SemiAuto Invoicing - GitHub](https://github.com/ouraglobal/semiauto-invoicing/)
* **Build Process:** All JavaScript and CSS source files in the `assets/` directory are unminified, human-readable Vanilla JavaScript and CSS written directly for native browser execution. No compilation or transpilation build step is required.

== Step by Step Guides ==

Not sure where to start? Clear, screen-by-screen guides for PDF invoices, packing slips, thermal receipts and every electronic invoicing format (Peppol BIS Billing 3, PINT, XRechnung, ZUGFeRD, Factur-X, FatturaPA, Facturae, KSeF) are waiting in the [Guides Hub](https://ouraglobal.ae/semiauto-invoicing/guides-hub).

== External services ==

This plugin connects to the [Freemius API](https://api.freemius.com), provided by Freemius, Inc., for license management and optional account services. Data is only sent after an administrator opts in on the Freemius opt-in screen or account page; skipping the opt-in sends no data. When opted in, the administrator's name and email, site URL and language, WordPress and PHP versions, and plugin version are shared (plus the list of active plugins and themes only if separately permitted). Customer and order data is never sent. [Terms](https://freemius.com/terms/) | [Privacy Policy](https://freemius.com/privacy/)

The Premium edition connects to further services only when the store owner enables them:

* **StoreCove (api.storecove.com)**, a Peppol access point: when the StoreCove gateway is active, the e-invoice of an order or refund (seller and buyer details, order lines, amounts and taxes) is sent for delivery over Peppol or the delivery networks the store owner switched on, and delivery statuses are read back.
* **A-Cube (acubeapi.com)**, a Peppol access point: when the A-Cube gateway is active, the e-invoice of an order or refund is sent for delivery over Peppol and its status is read back.
* **Norges Bank (data.norges-bank.no):** when NOK exchange rates are set to Norges Bank, the currency code and date are sent to read the official exchange rate; no customer data is sent.
* **European Central Bank (data-api.ecb.europa.eu):** when an order needs an exchange rate the tax rules accept from the ECB (EU VAT currencies, Malaysia, Australia, New Zealand, Japan) or a converted information column, the currency codes and the supply date are sent to read the euro reference rates; no customer data is sent. [Terms](https://www.ecb.europa.eu/home/disclaimer/html/index.en.html)
* **Bank Negara Malaysia (api.bnm.gov.my):** for orders whose tax is stated in MYR, the currency code and month are sent to read the selling rate; no customer data is sent. [Terms](https://www.bnm.gov.my/disclaimer)
* **Central Bank of the UAE (centralbank.ae):** for orders whose tax is stated in AED, the supply date is sent to read the published rate for VAT; no customer data is sent. [Terms](https://centralbank.ae/en/footer/terms-and-conditions/)
* **ExchangeRate-API open-source access (open.er-api.com):** for information columns, and for tax currencies whose rules accept any public rate when the official source has none, the currency code is sent to read the latest rate; no customer data is sent. [Terms](https://www.exchangerate-api.com/terms)
* **Brønnøysund Register Centre (data.brreg.no):** when the Norwegian company lookup is used in the settings, the organisation number entered by the store owner is sent to read the registered company details; no customer data is sent.

Each service is governed by the terms and privacy policy of its provider.

== Installation ==

1. In your WordPress dashboard go to **Plugins > Add New**, search for **SemiAuto Invoicing** (or "WooCommerce PDF invoice") and click **Install Now**. You can also upload the plugin files to the `/wp-content/plugins/semiauto-invoicing` directory.
2. Activate the plugin on the **Plugins** screen. WooCommerce must be active.
3. Go to **WooCommerce > Settings > SemiAuto Invoicing** and enter your business name, address and logo (General tab).
4. Choose your invoice design, fonts and colours and check them in the live preview.
5. Under **Automatic Invoices** on the General tab choose **Automatic** (in Premium the setup guide asks the same question). To set it yourself, go to the A4 invoice, packing slip and thermal receipt tabs and choose when each document is created and which WooCommerce emails carry it as a PDF attachment.
6. Place a test order and complete it: the PDF invoice arrives with the email and can be downloaded from the order screen and from My Account. That's it, your store is invoicing.

== Frequently Asked Questions ==

= How do I create PDF invoices for WooCommerce orders automatically? =
Install and activate SemiAuto Invoicing, then choose Automatic under Automatic Invoices on the General tab: each invoice is created when the order is completed and attached to the completed-order email. To use another order status (for example processing) or other WooCommerce emails, set them on the A4 invoice tab. From then on every new order gets its PDF invoice with no manual step, and the plugin emails you if one cannot be created. You can always open the invoice from the order screen too.

= Can I print packing slips and delivery notes for my warehouse? =
Yes. The packing slip lists the products, quantities, variations and the shipping address without prices, so it can go in the parcel. It has its own creation trigger and email choice, and you can print it from the order screen.

= Which thermal receipt printers and paper widths are supported? =
Thermal receipts are laid out for 44 mm, 57 mm, 58 mm, 76 mm and 80 mm paper rolls, the usual widths of POS and ESC/POS receipt printers. The receipt is a continuous PDF with a cut line, so you print it from the browser or your print app at 100 % scale. Premium adds kitchen copies for restaurants and a cashier roster.

= Can invoices be attached to WooCommerce order emails? =
Yes. For each document (A4 invoice, packing slip, thermal receipt) you pick the WooCommerce emails that carry it, for example "Processing order" or "Completed order". The PDF is attached whenever WooCommerce sends that email.

= How do I customize my store logo on invoices and receipts? =
Navigate to **WooCommerce > Settings > SemiAuto Invoicing > General** (Business Identity section), click **Select / Upload Image**, and select your store logo from the WordPress Media Library. The logo is resolved locally and embedded securely.

= Where are generated PDF documents stored? =
Documents are generated locally and stored inside your WordPress uploads directory (`wp-content/uploads/semiauto-invoicing/`). The plugin automatically generates defensive `.htaccess` (for Apache / LiteSpeed), `web.config` (for Microsoft IIS), and `index.php` silence files to block direct HTTP directory browsing and serves downloads through authenticated endpoints.

= How do I secure stored documents on Nginx servers? =
Because Nginx does not read runtime `.htaccess` files, add the following location block to your site's Nginx server configuration:

`location ^~ /wp-content/uploads/semiauto-invoicing/ { deny all; return 403; }`

This blocks direct web access to the physical storage folder while authenticated customer and admin downloads continue to function seamlessly through the plugin's secure PHP endpoints.

= Can developers filter the document storage root path? =
Yes, developers can customize the storage directory using the `ogpsr_document_storage_root` filter. The filter includes fail-safe sanitization and validation to ensure compatibility with your host environment.

= Can customers download their invoices from My Account? =
Yes, authenticated customers can download their PDF invoices directly from the WooCommerce My Account orders screen, as soon as the invoice has been created.

= How are invoice numbers created? =
In the free plugin the invoice carries the WooCommerce order number. Premium adds sequential, gap-free numbering per document series (invoices, credit notes) with your own prefix and suffix, and can take the number only when the invoice is issued, as many tax rules require.

= Does the plugin create credit notes for refunds? =
In Premium, yes. You refund the order in WooCommerce as usual, and every full or partial refund gets its own credit note (type 381) that refers to the original invoice, as a PDF and, when e-invoicing is on, as an e-invoice. Premium also creates corrected invoices, debit notes and advance (deposit) invoices.

= What is e-invoicing and does my store need it? =
An e-invoice is a structured XML file (UBL or CII, following the European standard EN 16931) that your buyer's accounting software reads without retyping. More and more countries require e-invoices for sales to public bodies (B2G) and between businesses (B2B), for example Germany, France, Italy, Poland and Belgium in Europe, and Singapore, Malaysia and the UAE elsewhere. If you only sell to consumers, the free PDF invoices are usually enough. If you sell to businesses or public bodies in these countries, ask your accountant from which date the rules apply to you. E-invoicing is part of SemiAuto Invoicing Premium.

= What is Peppol and how are invoices sent over it? =
Peppol is an international network for exchanging electronic invoices between businesses and public bodies, used across Europe, Singapore, Australia, New Zealand, Japan, Malaysia and the UAE. SemiAuto Invoicing Premium builds the invoice in the format the receiver expects, looks up the receiver in the SMP, sends it through a Peppol access point you connect with your own account (StoreCove or A-Cube) and shows the delivery status on the order.

= Do I need a StoreCove or A-Cube account? =
Only to send e-invoices over Peppol or a national network. You connect your own StoreCove or A-Cube account (bring your own key), so you pay the provider's own fees directly, with no markup from us. Both offer sandbox environments, so you can test real deliveries before going live. Without a gateway, Premium still creates the e-invoice files for you to download or email.

= Can I create XRechnung or ZUGFeRD invoices for Germany? =
Yes, with Premium. It creates XRechnung (UBL) for public buyers with their Leitweg-ID and ZUGFeRD hybrid PDF/A-3 invoices (also at the XRECHNUNG level), checked against the official KoSIT and ZUGFeRD rules before they are issued.

= Does it support Factur-X and Chorus Pro for France? =
Yes, with Premium. It creates Factur-X hybrid PDF/A-3 invoices and Chorus Pro invoices for public buyers (SIRET, service code, engagement number). For the French e-invoicing reform it adds SIREN identifiers, the goods / services statement and the reform checks, with a setting for your start date (September 2026 or September 2027).

= Does it support FatturaPA, Facturae, VeriFactu and KSeF? =
Yes, with Premium: Italian FatturaPA for the SdI (codice destinatario, PEC, codice fiscale), Spanish Facturae for FACe and VeriFactu reporting, and Polish KSeF FA(3). The buyer fields each format needs appear at checkout only for buyers of that country.

= Do you support PINT AE for the UAE and PINT OM for Oman? =
Yes, with Premium. PINT AE invoices carry the TRN numbers, the buyer's emirate and trade licence, with VAT in AED. PINT OM covers Oman, including third-party, deemed supply, profit margin, special zone and prepayment invoices.

= Do you support PINT SG, PINT MY and PINT JP? =
Yes, with Premium: PINT SG for Singapore's InvoiceNow, PINT MY for Malaysia's MyInvois (TIN, BRN, SST, tax in MYR) and PINT JP for Japan's qualified invoice system (T-number, consumption tax in JPY).

= Can I send PINT A-NZ invoices to Australia and New Zealand? =
Yes, with Premium. PINT A-NZ invoices carry the ABN, NZBN and GST numbers and go out through StoreCove or A-Cube.

= What is the difference between Peppol BIS 3 and PINT EU? =
Both are Peppol formats for Europe built on EN 16931. Peppol BIS Billing 3 is the long-established format most European receivers expect; Peppol PINT EU is the newer Peppol International model for the EU. Premium creates both, and dynamic routing allows the buyer to choose what they want to receive.

= Does the plugin work with the block checkout and the classic checkout? =
Yes. The PDF documents work with orders from any checkout. The Premium buyer fields for e-invoicing (VAT number, Peppol ID, SIREN, Leitweg-ID and other country fields) are added to both the block checkout and the classic checkout, and are shown only to buyers of the countries that need them.

= Does it send my customer data to an external service? =
The free plugin does not: documents are created and stored on your site, and the optional Freemius opt-in never includes customer or order data. In Premium, only e-invoices are sent to StoreCove or A-Cube and exchange rates are read from central banks only when you switch those features on (see External services).

= What global e-invoicing formats and gateways are supported in Pro? =
Premium creates 13 formats on your own server: Peppol BIS Billing 3 (Europe, including Norwegian EHF), PINT EU (European Union), PINT AE (United Arab Emirates), PINT SG (Singapore), PINT MY (Malaysia), PINT JP (Japan), PINT A-NZ (Australia and New Zealand), PINT OM (Oman), XRechnung (Germany), Factur-X / ZUGFeRD as hybrid PDF/A-3 (France and Germany, with Chorus Pro), FatturaPA (Italy, SdI), Facturae (Spain, with VeriFactu) and KSeF FA(3) (Poland).

Additionally, Pro features native Peppol Access Point transmission via StoreCove API v2 and A-Cube Peppol API across international jurisdictions. It operates on a transparent Bring Your Own Key (BYOK) model—merchants connect directly using their own gateway credentials without recurring gateway markups or middleware lock-in.

= Is this plugin compatible with High-Performance Order Storage (HPOS)? =
Yes, SemiAuto Invoicing is declared and tested for WooCommerce High-Performance Order Storage (HPOS / Custom Order Tables).

= How does the plugin handle GDPR, Erasure, and Document Retention? =
SemiAuto integrates natively with the WordPress Personal Data Exporter and Eraser. Non-statutory caches and tokens are purged upon request. Invoices and receipts may be retained locally for statutory accounting requirements (customizable via the `ogpsr_privacy_retain_financial_records` filter).

**Data Inventory:**

* **Customer details:** Formatted inside generated documents from order data.
* **Order identifiers:** Stored in standard order metadata.
* **Generated documents:** Saved locally in protected upload directories.
* **Diagnostic logs:** Stored locally; sensitive credentials are never logged.
* **Licensing metadata (Opt-in only):** Handled by Freemius; never tracks customer transactional data.
* **Premium – Electronic Invoices (XML):** Stored locally in protected directories for statutory Peppol / hybrid profiles.
* **Premium – External Gateways (BYOK):** Transmitted directly to the merchant's configured gateway (e.g., StoreCove or A-Cube API).

= Which image formats are supported for store logos? =
SemiAuto Invoicing supports PNG, WebP, and JPEG images. For optimal print clarity on continuous thermal rolls and high-resolution A4 prints, we recommend a PNG with a transparent background (at least 600px wide). Vector SVGs are excluded by design to prevent document rendering distortion and safeguard server security against XML and SSRF vulnerabilities.

= Is SemiAuto Invoicing translation-ready? =
Yes. All texts use the WordPress translation functions, so the plugin screens and the document labels can be translated with the usual WordPress translation tools.

== Upgrade Notice ==

= 8.6.7 =
Customers only download documents the shop created, documents follow order changes, the shop is e-mailed when a PDF fails, and there is a new tax number field. Also fixes a case where, after a database restore, an order could show an earlier order's document.

== Screenshots ==

1. PDF invoice, packing slip and thermal receipt settings with the live preview in WooCommerce > Settings > SemiAuto Invoicing.
2. Order screen box with the invoice, packing slip, receipt and e-invoice documents of a WooCommerce order.
3. A4 PDF invoice with logo, order lines, taxes per rate, payment terms and bank details.
4. WooCommerce orders list with quick access to each order's PDF invoice and documents.

== Changelog ==

= 8.6.7 =
* Premium: One choice for automation in the setup guide: "Automatic" creates, issues and e-mails invoices and credit notes and creates the e-invoice; "I decide each time" leaves every step to you. Settings you saved before stay as they are, and the last page shows what happens by itself.
* Premium: The "Invoicing problem" e-mail also reports e-invoices that were refused, could not be sent or were rejected later, with the reason and where to fix it.
* Premium: Automatic sending is a setting of its own for StoreCove, and issued credit notes are sent automatically through the gateway that accepted the invoice. Shops that already sent automatically keep doing so; in the setup guide it can be switched on once the connection test has passed.
* Premium: The setup guide warns when settings do not fit together, for example an e-invoice created at payment while the invoice gets its number at completion.
* Premium: Customers download the e-invoice exactly as the shop created it, hand edits included; a click never creates, rebuilds or changes it. The same holds for credit notes, delivery notes and corrected invoices.
* Premium: Factur-X 1.10.0 / ZUGFeRD 2.6.0: e-invoices follow the new release (UN/CEFACT CII D25A-1); an empty delivery block is no longer written at the Factur-X levels (XRECHNUNG keeps it, as its schema requires), and labels name the new release.
* Premium: ZUGFeRD XRECHNUNG hybrid PDFs state the embedded XRechnung version 3.0 in their metadata, as the specification and its official examples do.
* Premium: Factur-X MINIMUM and BASIC WL between French businesses are refused with the right reason: they carry no invoice lines, which French e-invoices must contain.
* Premium: Taiwan Unified Business Numbers (Peppol scheme 9960) are accepted for Factur-X and PINT AE, with the check digit the Ministry of Finance uses since 2023.
* Premium: Spanish VAT exemption codes (VATEX-ES) from the Tax Mapping settings are used on domestic Spanish Factur-X / ZUGFeRD invoices, including for "not subject to VAT" tax classes; other invoices use the exemption reason text, as the official code list requires.
* Premium: a second e-invoice format with no tax treatment chosen now follows the tax WooCommerce recorded on each line and your Tax Mapping, so exempt, not-subject and 0 % lines are no longer refused or stated as standard-rated.
* Premium: postcodes follow the Universal Postal Union list: buyers and sellers in countries without a postcode system are no longer refused, a typed placeholder such as 00000 is left out of the e-invoice, and the checkout no longer asks those buyers for one. A postcode that fails WooCommerce's format check is left out where it is optional and refused where an official rule requires it.
* Premium: fixed XRechnung (ZUGFeRD XRECHNUNG level) invoices without delivery data, which lost the required empty delivery block, and exemption reason codes from Tax Mapping that never reached the e-invoice's VAT breakdown; Factur-X EXTENDED exempt lines now repeat the breakdown's exemption reason and code.
* Premium: Fix: with Hybrid PDF on, the separate XML is attached when the PDF could not carry one, and the shop's own XML and JSON downloads keep hand edits.
* Premium: Fix: the StoreCove and A-Cube document logs missed older orders on shops with the classic order storage and listed orders that were never sent.
* Free: Customers only view and download documents the shop created. A click in My Account no longer creates an invoice, receipt or packing slip, whatever the order status; existing documents stay available after a cancellation.
* Free: "Invoicing problem" e-mail: the shop is told when a PDF could not be created. It is on by default; recipient and text are under WooCommerce > Settings > Emails.
* Free: A card on the General tab sets the A4 invoice and its e-mail to "Automatic" or "I decide each time", and every document can be set to "Manually only".
* Free: Documents follow the order: after a change to the order or the design, existing documents are renewed. An invoice the customer already received is kept, and the order box says that the order was changed after it.
* Free: Customers who ask for their personal data to be erased are told which documents are kept and why: on the confirmation page, in My Account and in the closing e-mail. Documents of an erased order are never created again from the erased data.
* Free: New "Tax / VAT Number" field on the General tab, printed on invoices and receipts.
* Free: Documents show the shop's own order number and decimal quantities, and receipts show prices with tax when the shop does.
* Free: Fix: product options were printed twice, "All prices include Tax" was printed on receipts with net prices, and the "Thermal Font Override" setting had no effect.
* Free: Fix: the "Pending payment" trigger now works for new orders from the classic checkout and for orders added in the admin; documents are found again after a site move; the same file is never attached to an e-mail twice.
* Free: Fix: after a database restore or a move, a new order that gets the number of an earlier order no longer shows the document of that earlier order.
* Free: Fix: only document types that are switched on are created, and an unsaved trigger no longer shows a status it did not use.

[See changelog.txt for full release history prior to v8.6.7]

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

