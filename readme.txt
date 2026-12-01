=== Shopproof: EU Withdrawal Button and GPSR for WooCommerce ===
Contributors: shopproofapp
Tags: withdrawal button, widerrufsbutton, omnibus, gpsr, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.37.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free EU withdrawal button (Widerrufsbutton), GPSR product safety, guarantee notice and proof log for WooCommerce. Set up with your AI assistant.

== Description ==

Shopproof helps WooCommerce shops that sell across EU borders keep track of consumer rules for Austria, Germany, France, Italy and the Netherlands, plus the rules that apply EU-wide.

Watch Shopproof in a demo shop in 72 seconds:

https://www.youtube.com/watch?v=qKpRtoiJ7M8

Shops outside the EU, for example in the US, the UK or Switzerland, that sell to EU consumers get the same features. Shopproof also shows them a checklist of the extra EU duties for sellers from abroad: the EU responsible person, import VAT and IOSS, the customs duty on small parcels, import charges before the order and the GDPR representative.

Shops that sell online to consumers in the EU need a withdrawal button (from 19 June 2026 in most countries, from 1 October 2026 in Austria): an easy way for customers to withdraw from a contract online (EU Directive 2023/2673). Shopproof adds it to WooCommerce for free, with the wording for each country: Widerrufsbutton ("Vertrag widerrufen") in Germany and Austria, bouton de rétractation in France, pulsante di recesso in Italy and herroepingsknop in the Netherlands. It also adds the product safety details the General Product Safety Regulation (GPSR) asks for, and the EU legal guarantee notice.

Coming from Germanized, German Market or another withdrawal button plugin? The switch assistant moves you over in a safe order, with an undo for every step.

New in 0.35.0:

* Fewer things to think about. The Overview offers ready-made answers to the questions the law asks of your shop, such as whether you take part in consumer dispute resolution, and suggests products to leave out of withdrawal. Nothing is ticked or saved until you press it.
* One quiet email when something needs you, never the same list twice in a week. Setup steps stay on the Overview and are never mailed.
* A weekly check that the withdrawal link is still on your shop's pages. It only opens your own shop.
* One button keeps the rules up to date: a daily check for new rules and automatic updates for Shopproof. The Overview says when the last check worked, and says so when it did not.
* Since 0.34.0: set Shopproof up by talking to your AI assistant, and place every Shopproof piece as a block, an Elementor widget or a WPBakery element.

In your language:

* Deutsch: kostenloser Widerrufsbutton für WooCommerce („Vertrag widerrufen“) mit Eingangsbestätigung, Muster-Widerrufsformular, Fristen zum Widerrufsrecht und Widerrufsliste, Kündigungsbutton (§ 312k BGB), Herstellerangaben und Produktsicherheit nach GPSR, Garantiehinweis und Haltbarkeitslabel, Grundpreis, Pfand und der niedrigste Preis der letzten 30 Tage (Omnibus). Für Shops in Deutschland und Österreich. Technische Hilfe, keine Rechtsberatung.
* Français : bouton de rétractation gratuit pour WooCommerce, formulaire type de rétractation, bouton de résiliation en ligne, sécurité des produits (GPSR) et avis sur la garantie légale de conformité.
* Italiano: pulsante di recesso gratuito per WooCommerce, modulo tipo di recesso, sicurezza dei prodotti (GPSR) e avviso sulla garanzia legale.
* Nederlands: gratis herroepingsknop voor WooCommerce, modelformulier voor herroeping, productveiligheid (GPSR) en melding over de wettelijke garantie.

A withdrawal button alone is not enough. This is what the EU rules ask around it, and what the free plugin does for each:

* Withdrawal button with a two-step confirmation ("Withdraw from contract here", then "Confirm withdrawal"), in the legal wording for each country.
* Acknowledgement on a durable medium: an email to the customer with the content, date and time of the withdrawal, plus a status page.
* EU model withdrawal form (Directive 2011/83/EU, Annex I(B)), in every official EU language, filled in with your shop's name, address and email.
* 14 day deadline check from the delivery date, with the refund due date and a reminder.
* Exclusions (Article 16) by product type and category, including sub-categories, with your own explanation.
* Two separate consent boxes at checkout for downloads (Article 16(m)), saved on the order and repeated in the order email.
* Tamper-evident proof: every withdrawal goes into a hash-chained proof log (SHA-256).
* Partial withdrawals: customers tick the items they send back.
* All 24 official EU languages for the withdrawal form and button.
* CSV export of all withdrawals, and HPOS support.

Shopproof gives you the technical function. It does not make the legal call for your catalogue, and national rules can add to the EU baseline.

What this version does:

= Setup and rules =

* A WooCommerce > Shopproof page in tabs. The Overview tab has a short setup checklist and one status card per feature that links to where you fix it. A small "Set up Shopproof" notice reminds you until setup is done, and you can hide it.
* "Why is this needed?" fold-outs name the law, the date it applies from and link to the official text.
* The Rules tab lists the rules Shopproof tracks for each region. The rules list ships with the plugin, so it works without contacting any server. You can download newer lists by hand or once a day; if a download fails, your current copy stays. Only rules that passed our review are shown.
* An accessibility statement draft on the Accessibility tab, from your shop details, in English, German, French, Italian or Dutch.

= Withdrawal button =

* A withdrawal page with an accessible form (one click creates it), and a "withdraw from contract" link in the site footer, the customer account, order details and order emails.
* One-tap withdrawal: the link in order emails and on the order page is signed for that order, so name, email, order number and date are already filled in. The order number is optional; without one, the withdrawal is matched to the customer's latest order.
* Placement check: shows your own pages (home, product, shop, cart, account, withdrawal page) at desktop and phone width with the link outlined, and checks that it is visible, not covered, meets WCAG 2.2 AA contrast and appears only once. It runs in your browser; nothing leaves your site.
* Each withdrawal is saved with date and time. The customer gets an acknowledgement email, you get a copy, and the order gets a note. If the email cannot be sent, the withdrawal says so with a button to send it again.
* The withdrawal emails are WooCommerce emails you can edit under WooCommerce > Settings > Emails. Two optional emails tell the customer when the return arrived and when the refund was sent.
* Options: a longer withdrawal period, a contact email, where the links show, required order number or date, an extra information field, and product types or categories you exclude (for example made-to-order goods) with your own explanation.
* Link and button wording: the country's legal wording by default, another reviewed wording, or your own text after a warning.
* Partial withdrawals: customers tick the items they send back, with photos, once they enter their order number and email.
* A status page for each customer shows when the withdrawal was received, the return arrived and the refund was sent. A WooCommerce refund of the whole order sets "Refund sent" by itself.
* WooCommerce > Withdrawals lists every withdrawal, with CSV export and the WordPress personal data export and erase tools.
* EU model withdrawal form with the [shopproof_model_form] shortcode, in all 23 official EU language versions, filled in with your shop's name, address and email.
* Deadline clock on every withdrawal: whether it arrived in time, the date the refund is due, and a reminder when a refund is due within three days or overdue. Part refunds show as "Partly refunded, check".
* Returns tools: add your Sendcloud, Returnless, 8returns, AfterShip or ReturnGO portal link to the acknowledgement email, and send each withdrawal to a signed webhook for your returns tool, Zapier, Make or n8n.
* The button, form and consent boxes speak all 24 official EU languages (the newer languages were written with AI help and are not yet checked by native speakers).
* Works alongside WooCommerce's own withdrawal form (WooCommerce 11.1 and later) without adding a second form; its requests get Shopproof's clocks, status page, emails and proof log.
* Withdrawal policy check: reads your withdrawal policy page and compares the period and email address with your settings. When it cannot compare, it says "Not checked" with the reason.

= Product pages =

* Product safety details (GPSR): enter the manufacturer and EU responsible person once for the shop, per brand (WooCommerce Brands, Perfect Brands, YITH Brands) or per product, also in bulk and by CSV import. They show as one line near Add to cart that opens to the full details, or in a "Product safety" tab. No "Powered by" credit.
* Hazard labelling for chemicals sold online (CLP Article 48a): pictograms, signal word and the official hazard and precautionary statements in the shopper's language.
* The official EU legal guarantee notice (Regulation (EU) 2025/1960), unedited, with a text version for screen readers. Shortcode: [shopproof_guarantee_notice].
* The EU durability label "GARAN" for products with a free producer durability guarantee of more than two years, set per product or once per brand, with a source link and a yearly check reminder. Shortcode: [shopproof_durability_label].
* Registration numbers (WEEE, batteries, packaging, the French IDU, textiles) and how customers return old batteries and devices, on product pages, in the footer or with [shopproof_registrations]. Shopproof checks no registers.
* Food information (EU Regulation 1169/2011) in a "Food information" tab: ingredients with allergens in bold, the 14 allergens, net quantity, storage, origin, Nutri-Score and the nutrition table rounded the EU way. Shortcode: [shopproof_food_information].
* Unit prices (Grundpreis, Germany PAngV, Directive 98/6/EC): price per kg, l, m, m² or m³ below the price, also in lists and for variations. Off while Germanized or German Market show their own.
* Bottle deposit (Pfand): set deposit types once, pick them per product or variation, and shoppers in that country see the deposit below the price and as its own cart line.
* Price and delivery notes: "Incl. VAT, plus shipping", small business or free shipping notices, delivery times, and margin scheme or known defects for used goods. Shortcode: [shopproof_price_notes].
* Lowest price before a sale (EU Omnibus rules): Shopproof records your price changes and shows the lowest price of the 30 days before each sale. Off until you turn it on.
* Energy labels and the French repairability or durability index, per product or variation, with the EPREL number and product information sheet. Shortcode: [shopproof_energy_label].
* Review check notice (Unfair Commercial Practices Directive, Art. 7(6)): one line below the Reviews heading on how you check reviews. Shortcode: [shopproof_review_notice].
* Green claims check (Directive (EU) 2024/825): lists products whose text uses generic environmental words such as "eco-friendly" or "klimaneutral", in all 24 EU languages. Worth checking, never a verdict.

= Cart, checkout and emails =

* Cart notes: a short description under each item and checkboxes shoppers tick before they order (withdrawal policy, privacy notice, up to three of your own). Which boxes were ticked, and when, is saved on the order.
* Order button wording (Art. 8(2)), off by default: "Zahlungspflichtig bestellen" or "Order with obligation to pay" on the classic checkout and the Checkout block.
* Delivery and payment line (Art. 8(3)), off by default: where you deliver and your payment methods, at the top of the cart and the checkout.
* Digital content consent (Article 16(m)): two separate ticks for downloads, saved on the order and repeated in the order emails (Article 8(7)). Classic checkout, and block checkout from WooCommerce 9.9.
* Services, subscriptions and bookings: a "Right of withdrawal" type per product, service start boxes (Article 8(8)), and a suggested amount for a service already provided (Article 14(3) and (4)). Works with WooCommerce Subscriptions and WooCommerce Bookings, and without them.
* Cancel button for subscriptions and memberships (Kündigungsbutton, Germany § 312k BGB, France online cancellation): footer and account links, a cancel page with the final "Cancel now" button, a confirmation email and WooCommerce > Cancellations. Off until you turn it on. Shortcode: [shopproof_cancel_form].
* Legal pages in order emails: the order confirmation or completed order email can end with links to your terms, withdrawal policy and privacy notice.
* Dispute resolution statement (Germany § 36 VSBG, France consumer mediator) with the [shopproof_dispute_statement] shortcode.

= Records and switching =

* Proof log under WooCommerce > Proof log: a daily, dated record of what your withdrawal button, guarantee notice, product safety details and registration numbers showed, plus every withdrawal. Entries are hash-chained, so a later change shows up. Check the chain and download it as CSV. It stays in your own database.
* Switch assistant under WooCommerce > Shopproof switch: moves you from Germanized, German Market or the EU Order Withdrawal Button in a safe order, with an undo for every step. Copies product safety details from Germanized without changing Germanized's data, and maps common product safety columns in WooCommerce's product importer.
* Works with WooCommerce order storage (HPOS) and the block cart and checkout.
* Deleting the plugin removes its settings. Withdrawal records, the proof log and product details are kept; add define( 'SHOPPROOF_REMOVE_ALL_DATA', true ); to wp-config.php before deleting to remove them too.

Shopproof gives technical help. It is not legal advice.

Everything in this plugin is free and stays free: no locked features, no trial periods and no limits on products. An optional paid add-on, Shopproof Pro, is sold separately at https://shopproof.app/pro/. It adds researched country rules, emails when a rule changes and outside proof of your log. This plugin works fully without it.

== External services ==

Shopproof works without contacting any server. It contacts one only when you ask for it, in the two cases below. It ships with a copy of the Shopproof rules list, a JSON data file listing the EU and national consumer rules it shows (no code is downloaded or run). Because these rules change, you can choose to download newer copies of the list from the Shopproof rules service, run by Apex Point Consulting GmbH, the makers of this plugin. No account is needed.

* When: only after you ask for it under WooCommerce > Shopproof > Rule updates, either by pressing "Check for rule updates now" or by turning on "Check for rule updates automatically once a day". Nothing is downloaded when you install or activate the plugin, and automatic updates are off until you turn them on.
* What is sent: a plain HTTPS request for the file. No shop data, customer data or personal data is sent. Like any web request, your server's IP address is visible to the host.
* Where: https://d3jn3nfc6dj1sm.cloudfront.net/rules/v1/rules.json, the Shopproof rules service, served through Amazon CloudFront.
* Privacy policy: https://shopproof.app/privacy
* Terms: https://shopproof.app/terms

If you send us a message with the form under "Help and contact" on the Overview tab, your shop sends what you typed to the Shopproof contact service, run by Apex Point Consulting GmbH.

* When: only when you press "Send message". Nothing is sent when the page opens.
* What is sent: your name (optional), your email address and your message, your shop address if you leave that tick on, and the version numbers of Shopproof, Shopproof Pro, WordPress, WooCommerce, PHP and your theme. Please leave out customer details.
* Where: https://shopproof.app/api/contact, which emails it to support@shopproof.app with your address as the reply address and keeps no copy.
* Privacy policy: https://shopproof.app/privacy/#contact
* Terms: https://shopproof.app/terms

If you enter a webhook address under WooCommerce > Shopproof > Returns, your shop sends each withdrawal (customer name and email, order number, order date, items, country, language, date and time, and the withdrawal reference) to that address when it arrives. You choose the address, for example your returns tool or an automation service such as Zapier, Make or n8n; that service's own terms and privacy policy apply, so name it in your privacy policy. Nothing is sent to Shopproof, and nothing is sent while the field is empty.

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate Shopproof.
3. Open WooCommerce > Shopproof.

== Frequently Asked Questions ==

= How do I add the withdrawal button? =

Open WooCommerce > Shopproof and press "Create the withdrawal page". You can also place the form on any page with the Withdrawal form block or the [shopproof_withdrawal_form] shortcode, and a link with [shopproof_withdraw_link].

= Where do I enter product safety details? =

Shop-wide defaults are under WooCommerce > Shopproof > Product safety. Per product, open the product editor and use the "Product safety" panel. Per brand, open Products > Brands, edit the brand and fill in its Product safety fields: products of that brand without their own details use them before the shop-wide ones. A brand with a manufacturer but no responsible person means the maker is in the EU, so the shop-wide responsible person is not shown for it. The Product safety tab lists your brands and which have details. Under WooCommerce > Shopproof > Product safety you also choose where the block goes: one line near the Add to cart button (default) or a "Product safety" tab. You can also place the details anywhere with the [shopproof_product_safety] shortcode; add layout="compact" for the one-line version.

For many products at once, select them in Products, choose Edit under Bulk actions and fill in the Product safety fields; empty fields change nothing. You can also use WooCommerce's product CSV export and import: the file has a column for each product safety field.

= Where do I enter my registration numbers? =

Under WooCommerce > Shopproof > Registration numbers. Choose the kind of registration and its country, enter the number, and tick whether you sell batteries or electrical equipment to show the take-back information. Mark products on the General tab of the product editor with "Electrical equipment" or "Contains batteries". The crossed-out wheeled bin symbol ships with the plugin.

= Where does the legal guarantee notice come from? =

The images in assets/guarantee are the official notices published in the Official Journal of the European Union (Implementing Regulation (EU) 2025/1960, Annex I), unchanged. Reuse of EU documents is allowed under Commission Decision 2011/833/EU.

= Where does the durability label come from? =

The images in assets/durability are the official label and nested display from the Official Journal (Implementing Regulation (EU) 2025/1960, Annex II), unchanged. Only the placeholder words are covered and replaced with your guarantee years, brand and model identifier, as the regulation allows. The text is set in Inter, the font the regulation asks for, Copyright 2016 The Inter Project Authors, licensed under the SIL Open Font License 1.1 (assets/durability/OFL.txt).

= Where is the storefront script's source? =

The file assets/js/shopproof-widgets.js is shipped unminified. It is built from the Shopproof storefront widgets source and needs no build step to read or change.

= Does it work with Germanized or German Market? =

Yes. When Germanized, German Market or the EU Order Withdrawal Button adds its own withdrawal button, Shopproof adds no withdrawal links of its own, so customers never see two. Its product safety block stays hidden in the same way. You can choose to use Shopproof's instead: the withdrawal button under WooCommerce > Shopproof > Withdrawal button, the product safety block under WooCommerce > Shopproof > Product safety. WooCommerce > Shopproof switch takes you through the move step by step and copies your product safety details from Germanized. Shopproof never changes those plugins' settings or data, or your WooCommerce settings.

= How do I connect my returns tool? =

Open WooCommerce > Shopproof > Returns. Paste the link to your returns portal, and customers get it in their withdrawal acknowledgement. To create returns automatically, paste the address your returns tool gives you (or one from Zapier, Make or n8n) under "Send withdrawals automatically", save, and press "Send a test withdrawal". Each request is a JSON POST with the event name in the X-Shopproof-Event header and an X-Shopproof-Signature header (t= the Unix time, v1= the HMAC-SHA256 of the time, a dot and the request body, with your security key). If the address does not answer with a 2xx status, Shopproof tries again after 5 minutes, 1 hour and 6 hours, then emails you. Each withdrawal shows whether it was sent.

= My shop is outside the EU. Does Shopproof help? =

Yes. EU consumer rules apply when you sell to consumers in the EU, wherever your shop is. Shopproof works the same way for you. When your WooCommerce store address is outside the EU, the Overview tab also lists the extra duties for sellers from abroad, with the official sources. Shopproof cannot act as your EU responsible person, IOSS intermediary or GDPR representative; you appoint them yourself. Technical help, not legal or tax advice.

= Can my AI assistant set up Shopproof for me? =

Yes, if your assistant can use MCP servers from a config file (for example Claude Desktop or Cursor). Turn it on under WooCommerce > Shopproof > AI assistant and create a connection key. The assistant can then check your setup, switch on what your shop needs and answer questions such as "which refunds are overdue?". It talks to your shop directly; this plugin sends nothing to us. It reads only until you turn on "Allow changes", shows you every change before it is saved, and every change is recorded in the proof log and can be undone. Customer names and emails stay hidden unless you turn on "Include customer details". What the assistant reads goes to the AI service you use, under that service's terms. A connection key works only for this connection, not for the rest of your site, and stops working after 90 days, when a daily cleanup deletes it. Switching the connection off or deactivating the plugin deletes every key. Your site needs HTTPS for keys. On a multisite network, keys can be made only when Shopproof is network active.

= What does Shopproof Pro add? =

Shopproof Pro is a separate, paid add-on (https://shopproof.app/pro/). It emails you when a rule that affects your shop is added or changed, covers researched rules such as packaging and electrical goods registrations and the countries Spain, Poland and Belgium, keeps a calendar of the dates that matter, makes a proof pack PDF and stamps your proof log once a day outside your shop. Agencies get one dashboard for all their client shops. You do not need Pro: nothing in this plugin is locked, limited or time-limited. This plugin mentions Pro only on its own pages and its row on the Plugins screen, and the mentions go away when Pro is installed and active.

= How do I get help or contact you? =

On the Overview tab, under "Help and contact", there are our step-by-step guides, the support forum here on WordPress.org and a short form that sends your message to support@shopproof.app. You can also write to support@shopproof.app from your own email.

= Is this legal advice? =

No. Shopproof gives technical help to show the information EU rules ask for. For legal questions, please ask a lawyer in your country.

== Screenshots ==

1. The Overview tab: whether setup is complete, and one status card per feature, each linking to where you fix it.
2. The withdrawal form on your shop, with the items of the order to tick.
3. Received withdrawals under WooCommerce > Withdrawals, with the deadline clock for each.
4. The product page: the one-line product safety block opened, with the manufacturer, product identification and warnings.
5. The link check shows your own shop pages as customers see them, with the withdrawal link outlined.
6. The proof log: a daily, hash-linked record of what your shop showed, with a CSV download.

== Changelog ==

= 0.37.0 =
* New: Data Act notice for smart devices. Products that collect data and can send or share it (smart home devices, wearables, connected appliances, e-bikes with an app) get two fields in the Product safety group: "Data this product collects" and a link to the manufacturer's data information. The product safety block then shows a "Data this product collects" line, in the shopper's language, so buyers learn before the sale what data the product collects and how to get it (EU Data Act, Regulation (EU) 2023/2854 Art. 3(2), rule EU-DA-01). Empty on all other products. Bulk edit and the CSV import and export include both fields. Technical help, not legal advice.
* Fix: weekly link check. A link to the withdrawal path on another website no longer counts as your shop's page, and a redirect that only adds or drops "www." stays on your shop, so the page is checked instead of skipped.
* Fix: the accessibility statement helper no longer says WCAG 2.2 level AA covers the European standard EN 301 549. That standard builds on WCAG 2.1 level AA for websites and asks for more, so the sentence now names only WCAG 2.2 level AA. Statements you saved before keep their text; check yours if you copied the old sentence.
* Changed: the rules list that comes with the plugin is version 0.22.0: it adds the Data Act notice rule (EU-DA-01). The new EU product liability rule (EU-LI-02) is in Shopproof Pro. Technical help, not legal advice.

= 0.36.1 =
* Fix: right after activating Shopproof on a new site with debug display on, WordPress showed a "translation loading triggered too early" notice and "headers already sent" warnings on the first page. The proof log now sets itself up a moment later, on init.
* Fix: after deactivating and activating Shopproof again, the proof log stopped adding its daily entry, and the Overview then blamed WP-Cron. It starts again by itself now.
* Fix: the Overview no longer says the proof log is "Not recording" in the first minutes after setup, when a withdrawal or a setting change was logged before the first daily entry was due. It warns once the daily entry is more than an hour late.
* Changed: a shop that ships to every country now says "We deliver worldwide." in the delivery and payment line, instead of "We deliver to 250 countries.", which left shoppers guessing about their own country. The line no longer shows on the order received page, where the order is already placed. On the Cart and Checkout blocks it now shows above the block instead of below it, so shoppers see it before they order.
* Changed: Withdrawals list: when two withdrawals name the same order (a customer who sent the form twice), each says "Same order as W-..." next to its title, and the shop's email about the second one says so, so the order is refunded only once. The list no longer shows "Private" after every record, and the Quick Edit and Bulk edit links are gone, since a withdrawal is a record of what the customer sent.
* New: optional floating withdrawal button. A copy of Shopproof's withdrawal link in a bottom corner of every page, in addition to the footer link. Off until you choose a corner under Floating button in the withdrawal options. It takes your theme's button look with readable text, steps aside while another withdrawal link is on screen, never shows on the checkout or the withdrawal page, and leaves room at the bottom of the page so it never hides your content for good.
* New: import charges line for shops that ship from outside the EU, for example dropshippers. Under Price and delivery notes on the Product pages tab, choose whether import VAT and customs are paid at checkout or may be due on delivery. Shoppers then see one short line in their language below the price, in the cart and at the top of the checkout; shoppers known to be outside the EU and EEA do not. Off until you choose. The checklist for sellers from abroad now checks this line and a default delivery time. Technical help, not legal advice.
* New: Sales apps check on the Product pages tab. It names active countdown, stock, recent sales pop up and review import plugins (for example HurryTimer, Finale, NotificationX, TrustPulse, AliNext) as worth checking, each with the question to ask: does the timer really end, do the pop ups show real orders, do imported reviews look like your own buyers' reviews? Using these plugins is fine; EU law bans false claims, and a shop that shows reviews must say whether and how it checks that they come from real buyers. The check reads only the list of active plugins. Technical help, not legal advice.

= 0.36.0 =
* New: returns and refunds in the proof log. Each time a withdrawal moves to Return arrived or Refund sent, the proof log records when, and whether you set it in Shopproof, a refund on the WooCommerce order did, or the order's "Order actions" shortcut. A refund day you enter for a refund outside WooCommerce is recorded too. For refunds the entry also holds the day the refund was due, whether it was paid by then, and the amount refunded against what the withdrawn items cost. No names, email addresses or order numbers, as for the withdrawals already in the log. Technical help, not legal advice.
* New: delivery cost check. When the customer withdraws from every item and the refunds on the order give back every item but not the delivery cost, Shopproof no longer marks the withdrawal as Refund sent by itself. The withdrawal box says how much delivery cost is still open: the standard delivery cost is refunded too when every item comes back (Directive 2011/83/EU, Article 13(1)); only the extra cost of a dearer delivery the customer chose may be kept. Refund the rest on the order, or set Refund sent yourself when the refund is complete.
* New: amount check. When refunds by item close a withdrawal but give back less than the withdrawn items cost, the withdrawal box names both amounts. A deduction for a loss in value can be right, so this is a note to check, never a block. The box also says that the customer pays the cost of sending goods back only if you told them so before the order.
* Changed: the unit price check on the Product pages tab now looks at every published product, not only the first 100, and at each variation's own size or weight (such as "5 l"). It reads the names straight from the database and only opens products whose names give a weight or volume, so the page stays quick; on a very large shop it pauses after 10 seconds, says how many of how many products it has checked so far and goes on from there the next time you open the page. If the products cannot be read from the database, it says Not checked with the reason, never that all is fine.
* Fix: the check missed variations whose size is part of the variation's own name in WooCommerce (such as "Olive oil - 5 l").
* New: add-ons can offer their own settings to the AI assistant, with the same preview, change list, proof log and undo. Shopproof Pro 0.18.0 uses this for the three product duty questions.
* Technical help, not legal advice.

= 0.35.1 =
* Fix: on PHP 8.6 with debug logging on, Shopproof no longer writes a "deprecated" notice to the log on every page. Nothing changes for your shop or your customers.
* Tested with WordPress 7.2.

= 0.35.0 =
* New: ready-made answers on the Overview tab. The dispute statement ("we do not take part", as most small shops answer) and the review check notice (the answer that matches your WooCommerce review settings) are written out with the words your customers will see. Tick each one that is true for your shop and save; nothing is ticked or saved for you. Shops in France are not offered "we do not take part", and the review answer only shows while product reviews are on.
* New: suggested withdrawal exclusions on the Overview tab. Shopproof looks for goods the law lets you exclude from withdrawal: downloadable products while your download consent boxes are on, and product categories whose names suggest made to order or personalised goods, or sealed hygiene goods (in the seven admin languages). Each suggestion has its reason and an unticked box; only what you tick is excluded, and you can hide the suggestions for good. Whether an exception applies is your call. Technical help, not legal advice.
* New: one quiet email when something needs you. Once a day Shopproof looks at the Overview, and only when a card says "Needs action" (a refund due today or late, a customer confirmation that could not be sent, no working withdrawal page, a link check that found a problem) or a refund is due in the next 3 days, it sends one email with a link to each fix to the address that gets the withdrawal copies. It goes through your shop's own mailer, at most once a day, and the same list is not sent again within 7 days. Setup steps (such as a withdrawal page not chosen yet on a fresh install), "Needs a look" cards and anything Shopproof could not check never send an email. On by default, with an off switch under the answer on the Overview; nothing is scheduled until you open the WordPress admin.
* New: weekly link check. Once a week your own site opens your home page and newest product page as a visitor would and looks for the withdrawal link (Shopproof's link, or any link to your withdrawal page, also behind a language part such as /de). A page that only has a link with withdrawal words, such as a footer link to your withdrawal policy, counts as not checked. Redirects are followed only on your own site, including the step from http to https. If a theme or menu change removed it, the withdrawal card on the Overview says "Needs action" and the quiet email tells you. Only your own pages are opened, from your own server; nothing goes to another server. A page that does not open, or a shop in "Coming soon" mode, counts as not checked, never as missing. It starts once your withdrawal page works. The full check on the Withdrawal button tab is unchanged.
* New: rules that arrive by themselves. While new rules reach your shop only with plugin updates, the Rules card on the Overview asks for one press of "Keep rules up to date". That turns on the daily rule check (it sends no shop, customer or order data) and WordPress's own automatic updates for Shopproof. Afterwards the card says "New rules arrive by themselves. Nothing for you to do." with the date of the last check. If a check did not work, or none worked in the last 2 days, the card says so instead of showing the rules as fine. Nothing is switched on without that press; each part can be turned off on the Rules tab or the Plugins screen.
* New: brands from your catalogue. Brands kept as a product attribute (such as Brand, Marke or Hersteller) now get product safety details once per brand, like WooCommerce Brands. The Product safety card on the Overview names the brands that still have no details, so you fill in each brand once instead of each product.
* Technical help, not legal advice.

= 0.34.1 =
* Fixed: the AI assistant could not save or undo a change on sites whose database is SQLite (such as WordPress Playground and the WordPress.org Live Preview). Every change answered "Another change is being saved". It now works there too, still one change at a time. Shops on MySQL or MariaDB were not affected.
* Fixed: the "Changes made by assistants" list on the AI assistant tab now shows each change in your admin language, with the names you see on the settings screens (for example "Legal guarantee notice") instead of internal names such as "guarantee".

= 0.34.0 =
* New: blocks for the block editor and the site editor. Every Shopproof piece that had a shortcode is now also a block with a live preview, in its own Shopproof group: withdrawal form and link, model withdrawal form, cancel form, dispute statement, legal guarantee notice, registration numbers, review check notice, and for product templates product safety, durability label, energy label, food information and price notes. Search for them in your own words, also in German, French, Italian or Dutch ("Widerruf", "Impressum", "GPSR"). When you place a product block in your product template, Shopproof stops adding that piece by itself, so it shows once, where you put it. New withdrawal and cancel pages use the block. Your shortcodes keep working.
* New: Elementor widgets. The same 13 pieces are in a Shopproof group of Elementor's widget panel, found by the same search words. On product pages built with Elementor Pro's product templates, the durability label, the product safety line and the price notes now follow Elementor's own Add to cart and Price widgets, unless you place the Shopproof widget yourself.
* New: Norwegian hazard labels. On pages in Norwegian (bokmål, nynorsk), the hazard label shows Norway's official Norwegian texts for the statements, signal word and pictogram names, from the EEA texts of the CLP Regulation. Twelve combined statements, such as H302+H312+H332, have no official Norwegian text yet; a label that needs one shows in English as a whole, never in two languages. Rules data 0.19.0. Technical help, not legal advice.
* New: WPBakery elements. The same 13 pieces are in a Shopproof tab of WPBakery's Add element window, with the same options as the blocks.
* Improved: product pages drawn by a page builder's own product template, such as those of Divi, Bricks and Beaver Themer. These templates skip the WooCommerce spot where Shopproof placed the price notes, the durability label and the product safety line, so these could be missing. When the builder's price and Add to cart parts use WooCommerce's own price and Add to cart (as those builders' WooCommerce parts do), the pieces now follow them, in the same order as on a WooCommerce product page, once each, and not where you placed them yourself (as a shortcode, block or widget). Tested on a WooCommerce shop with a template drawn that way and with the free Beaver Builder; Divi and Bricks themselves are paid and were not tested. The legal guarantee notice and registration numbers are not added to such templates, and the durability label and safety line need an Add to cart part: otherwise place the Shopproof shortcodes yourself.
* New: works alongside legal text plugins from Händlerbund, IT-Recht Kanzlei, janolaw, avalex and getLaw. When one of them fills or prints your withdrawal policy page, the withdrawal options form says so, keeps comparing the published text, and tells you to fix a difference in Shopproof or with the provider, not on the page (Händlerbund's update replaces page edits). With no policy page chosen yet, it lists the pages the plugin fills. Nothing is sent anywhere. Technical help, not legal advice.
* New: set up Shopproof with your AI assistant. Under WooCommerce > Shopproof > AI assistant you can let an assistant that supports MCP (Claude Desktop, Cursor and others) check your setup, switch on what your shop needs, create the withdrawal page and answer questions about withdrawals and the proof log. Off until you turn it on, read only until you allow changes, a preview before every change, every change in the proof log with an undo, and customer names and emails only when you allow them. The assistant connects to your shop directly; nothing is sent to us.
* New: moving from Omnibus by iWorks? The switch assistant (WooCommerce > Shopproof switch) copies its price history into Shopproof's, so the lowest price of the 30 days before a sale is known from the first day. Only changes from before Shopproof's own history are added, and they get their own seal in the proof log that names Omnibus. Then one button shows the Shopproof lowest price line instead, with an undo.
* New: moving from GPSR for WooCommerce by WP Desk? The switch assistant copies each product's manufacturer (or trade mark) and text instructions into Shopproof's fields, and the importer as EU responsible person if you tick it. Products with their own Shopproof details keep them. While GPSR for WooCommerce is active, Shopproof leaves product safety details to it until you choose Shopproof's.
* The other plugins' data is only read, never changed.
* Swiss German: the admin screens now quote with « », as Swiss German writes it. German: "…" replaces three dots in loading texts, numbers and units keep together, and Pro is called an "Add-on", as the German WordPress style guide and glossary ask.
* Technical help, not legal advice.

= 0.33.0 =
* New: the Overview tab opens with one answer: "Nothing for you to do right now", or how many things need you, each by name with a link to where you fix it, most urgent first. A refund that is due today, late or due in the next 3 days comes first, and withdrawals that still wait for a refund are counted. Anything Shopproof could not check is listed as "Not checked", never as fine, and the answer never reads "nothing to do" while setup is open. Refunds have a card of their own, so a withdrawal receipt that could not be sent no longer hides a refund deadline.
* New: "Switch on what your shop needs" on the Overview tab. Shopproof reads your shop's facts (shop country, goods and downloads, tax settings, shipping and payment methods, other plugins that already do the job) and lists only the features they call for that are still off: the legal guarantee notice, the VAT and shipping notes for shops in Germany and Austria, the lowest price before a sale, the delivery and payment line, the order button wording and the two download consent boxes. Each line says where it shows. One press switches them on; one Undo puts your settings back for 14 days. Nothing changes until you press the button. Choices only you can make, such as a longer withdrawal period, exclusions or your dispute statement, are never switched on for you.
* New: Sell on eBay or Amazon, on the Product safety tab. Shopproof puts your product safety details (manufacturer and EU responsible person, GPSR) into the marketplaces' own upload files, so you do not type them in again. For eBay, download the "Edit price and quantity" file in Seller Hub Reports, choose it here and upload the file you get back: Shopproof adds eBay's manufacturer and responsible person columns, matched by SKU (eBay: Custom label). For Amazon, Shopproof makes a contacts file to enter once in Seller Central and a listings file with the contact email columns for the inventory file. Listings Shopproof cannot fill completely are left out and listed with the reason, because eBay removes details that are sent blank. Nothing is sent to eBay, Amazon or us.
* New: Spanish and Polish for the texts your customers see: the hazard label (official texts of the CLP Regulation, Annex III to V), the EU legal guarantee notice (the official image and text version from Regulation (EU) 2025/1960), the durability label, the take-back information and the shop notes show in Spanish or Polish on sites in these languages. Before, they showed English.
* Changed: the withdrawal line in Spanish and Polish order emails now ends with the short reminder, as in the other five languages.
* New: the same customer texts in Swedish, Danish, Finnish, Portuguese, Hungarian and Greek on sites in these languages, and the withdrawal reminder in order emails in these languages too. Where the official EU texts had clear typing errors, the plugin shows the corrected words; the rules data lists each correction. The admin screens stay in seven languages.
* New: an optional "Withdrawal form by Shopproof" line in small print at the very bottom of the customer's withdrawal confirmation email and status page, in the customer's language (all 24 official EU languages). Off unless you tick it under Withdrawal options. The word Shopproof links to shopproof.app with no tracking, and nothing is sent to Shopproof.
* Rules data 0.18.0. The new texts were written with AI help and are not yet checked by native speakers.
* Technical help, not legal advice.

= 0.32.0 =
* New: the Shopproof admin screens in German, French, Italian, Dutch, Spanish and Polish. They follow the language you chose in your WordPress profile (Users > Profile > Language), or the site language. Formal address throughout (Sie, vous, Lei, u, usted). German has its own build for Switzerland (with "ss") and for formal German WordPress. The translations ship inside the plugin, so they work without a WordPress.org language pack; if one appears later, it comes first and the plugin's own texts fill the gaps.
* Changed: on shops whose site language is one of the six, the few shop and email texts that were still English now use these translations. Texts in the customer's own language stay as before.
* New: once setup has been complete for 7 days, the Overview tab asks once for a review on WordPress.org. "Not now" hides it for 90 days and "Do not ask again" hides it for good. Every feature stays free either way.
* Changed: after you send a message with Help and contact, the confirmation says we answer within 2 working days.
* Technical help, not legal advice.

= 0.31.0 =
* New: withdrawal emails and the customer status page in the language the customer used on the withdrawal form, in all 24 official EU languages. Before, customers on shops in other languages got English. Your shop's own copy stays in the site language.
* New: lowest price before a sale (EU Omnibus rules). Shopproof records every price change of your products and variations in its own table and seals the new changes into the proof log once a day. Turn on the line on the Product pages tab, and every reduced price shows the lowest price of the 30 days before the sale, or the lowest since a newer product was added. Nothing shows while Shopproof has less than 30 days of a product's prices; for sales that began earlier you can type the lowest price on the product. The history starts with this update.
* New: order button wording (Directive 2011/83/EU, Art. 8(2)), off by default. Under Cart and checkout, Shopproof can put the words the law names, such as "Zahlungspflichtig bestellen" or "Order with obligation to pay", on the classic checkout button (every payment method) and the Checkout block. When Germanized or German Market is active, they keep the button. The Overview says what your button says now.
* New: delivery and payment line (Art. 8(3)), off by default. One line in the shopper's language with where you deliver (or how many countries, over 12), your own words on restrictions and your active payment methods, above Proceed to checkout, at the top of the classic checkout and after the Cart and Checkout blocks.
* New: energy labels and the French repairability or durability index. An Energy label tab on the product and fields on each variation: energy class, class range, EPREL number, label file, product information sheet link and the French index. The coloured class arrow, the sheet link and the French pictogram show with the price on product pages and in product blocks, and below the product name and price on shop and category pages. Products without values show nothing. Shortcode [shopproof_energy_label].
* New: review check notice (EU Unfair Commercial Practices Directive, Art. 7(6)), off until you choose an answer on the Product pages tab. One short line below the Reviews heading says whether and how you check that reviews come from buyers. Shortcode [shopproof_review_notice] for review plugins.
* New: green claims check (Directive (EU) 2024/825) on the Product pages tab. It lists the 250 most recently changed products whose text uses one of the Directive's example words for generic environmental claims, such as "eco-friendly" or "klimaneutral", in all 24 EU languages, with the sentence around it. Worth checking, never a verdict. Nothing is stored.
* New: accessibility statement draft on the Accessibility tab, from your shop details in English, German, French, Italian or Dutch, with the authority for Austria, Germany, France, Italy and the Netherlands. Copy it, or save it as a draft page. The placement check notes on each page whether it links to accessibility information.
* New: shops outside the EU and EEA (store address outside) get an Overview section with the extra EU duties for sellers from abroad and their official sources: EU responsible person (checked against the Product safety tab), import VAT and IOSS, the EUR 3 customs duty per item, the EUR 2 Union handling fee per item, import charges before the order and the GDPR representative.
* New: the withdrawal policy check also says whether your withdrawal policy page tells customers they can withdraw online, and shows the official sentence in your language to copy when it is missing.
* New: refunds and returns. A "Refund on the order" button opens the order while a refund is owed; a refund in WooCommerce is matched to the withdrawn items by name and quantity. In the order's Order actions list, "Shopproof: the returned goods arrived" sets Return arrived.
* New: the deadline clock reads the carrier's delivery day from Germanized or Shiptastic shipments and TrackShip with Advanced Shipment Tracking. A day you enter yourself still wins.
* Changed: a refund no longer shows as overdue while the goods are not back (Art. 13(3)). After the 14 days it says "Refund waits for the goods" until you set Return arrived or the customer shows proof of sending. Orders of only services keep the 14 days.
* Changed: withdrawals from an order with a company name or VAT number show a "Business order?" note. Shopproof never refuses a withdrawal for this.
* Changed: the daily proof log record now holds every shop and shopper facing setting and the result of your last placement check. Free text you typed is not repeated, only whether it is set.
* Rules list 0.16.0: green claims (0.13.0), duties for sellers outside the EU (0.14.0 and 0.16.0) and the official online withdrawal sentence in all 24 EU languages (0.15.0).
* Technical help, not legal advice.

= 0.30.0 =
* New: "Help and contact" at the end of the Overview tab, with our guides, the support forum and a short form to send us a message. Your name and email address are filled in from your profile and you can change them. Nothing is sent until you press "Send message". With Shopproof Pro you get an answer within 1 working day. The Help panel at the top right and the Plugins screen link to it.
* Fixed: the email to your shop after the last failed try to reach your returns tool now says the customer has their acknowledgement only when it was sent, asks you to send one when it failed, and claims nothing when Shopproof does not know.

= 0.29.0 =
* New: services, subscriptions and bookings. Each product has a "Right of withdrawal" type in the product editor. The deadline clock counts services from the day of the order and subscriptions to goods from the first delivery, and never restarts on a renewal. Optional service boxes at checkout ask whether the service should start within the 14 days, and each withdrawal suggests what the customer pays for the part already provided. Works with WooCommerce Subscriptions and WooCommerce Bookings, and without them.
* New: cancel button for subscriptions and memberships (Germany Section 312k BGB, France online cancellation), off until you turn it on under Shopproof, Withdrawal button. It adds a "Cancel contracts here" link in the footer and on the account page, a cancel page with a summary and the final button, a confirmation email with the date and time of receipt, and WooCommerce > Cancellations.
* New: works alongside WooCommerce's own withdrawal form (WooCommerce 11.1 and later). When it is on, Shopproof adds no second form and records every request WooCommerce accepts as a Shopproof withdrawal.
* New: withdrawal policy check. The Withdrawal button tab compares the period and the email address in your withdrawal policy page with Shopproof's settings, and says "Not checked" when it cannot.
* Changed: the durability label now shows only when "Free of charge" and "Covers the whole product" are both ticked. After updating, tick both on products that should keep their label. A producer's guarantee can be set once on its brand, with a source link and the date you last checked it.
* Rules list 0.12.0: new rules on withdrawals from services, subscriptions and dated bookings (EU), and on cancelling subscriptions online in Germany and France.

= 0.28.0 =
* New: product safety details per brand. Fill in the manufacturer, the EU responsible person and warnings once on a brand (WooCommerce Brands, Perfect Brands or YITH Brands), and its products without their own details show them. The Product safety tab lists your brands and which have details.
* New: Quick start on the Product safety tab. "Use my shop's details" fills in your store name, address, email and web address as the manufacturer, for shops that make their own goods. Nothing is saved until you press Save.
* New: a line with links to your terms, withdrawal policy and privacy notice in customer order emails, just before the withdrawal link. Off until you tick the emails under Shopproof, Cart and checkout.
* Fix: a product with its own manufacturer keeps the shop's EU responsible person, and the Overview and the proof log count products covered by a brand the same way the product page shows them.

= 0.27.0 =
* New: EU model withdrawal form (Directive 2011/83/EU, Annex I(B)) with the [shopproof_model_form] shortcode, in all 23 official EU language versions from EUR-Lex, filled in with your shop's name, address and email.
* New: digital content consent at checkout for carts with a downloadable product: two separate required boxes (Article 16(m)), saved on the order and confirmed in the customer's order emails. Classic checkout, and the block checkout from WooCommerce 9.9.
* New: "Export all as CSV" above WooCommerce > Withdrawals. Cells that start like a spreadsheet formula are turned into text.
* New: the withdrawal form, its messages and the digital content consent boxes in all 24 official EU languages. Pages in a language without a reviewed national button wording use the wording of Directive (EU) 2023/2673 in that language.

= 0.26.0 =
* New: switch assistant (WooCommerce > Shopproof switch, linked from the Overview tab) for shops moving from Germanized, German Market or the EU Order Withdrawal Button: a short switch list in a safe order, one-click copy of product safety details from Germanized, an option to hide Germanized's Product safety tab while Shopproof's details show, and an undo for every switch.
* New: WooCommerce's product importer recognises common product safety column names from other plugins and spreadsheets (for example Hersteller, Responsible person, Sicherheitshinweise). An empty cell in such a column leaves the product's details as they are.

= 0.25.1 =
* Rules list 0.11.0: new rules on the 14 day withdrawal right and its 12 month extension for the EU, Austria, Germany, France, Italy and the Netherlands. Every rule now links the law itself, or the body the law entrusts, as its official source.
* The withdrawal button intro on the Shopproof page says that Austria requires the button for contracts from 1 October 2026.

= 0.25.0 =
* New: food information for food and drinks in a "Food information" tab next to the description, with allergens in bold, the 14 allergens, the nutrition table rounded the EU way and Nutri-Score. Fill the new "Food" panel in the product editor; the food business can be set once for the shop under Shopproof, Product pages.
* New: bottle deposit. Set deposit types once, pick them in the product editor's General panel, and shoppers in the type's country see the deposit below the price and as its own line in the cart.
* New: price and delivery notes below the price ("Incl. VAT, plus shipping", small business notice, delivery time, margin scheme and known defects). Off until you turn it on under Shopproof, Product pages.
* New: unit prices. Fill in "Contents (unit price)" below the product price (or on each variation), for example 500 g, and shoppers see the price per kg, l, m, m² or m³ right below the price, also in shop and category lists. Variable products show it for the chosen variation on the product page. Shopproof, Product pages lists products whose name has a weight or volume but no contents yet. Germanized and German Market keep showing their own unit prices.
* New: cart notes and checkout checkboxes (withdrawal policy, privacy notice and up to three of your own), in the classic and the block checkout. Ticks are saved on the order.
* New: the dispute resolution statement, with the [shopproof_dispute_statement] shortcode for your terms and legal notice.
* New: two tabs, Product pages and Cart and checkout, and two Overview cards (price notes and dispute statement).
* These come over from the Shopify app with the same shopper texts, so both versions match.
* Fixed: on the withdrawal form, when the order link from an email is no longer accepted, the item picker looks the order up by its number and email instead of showing no items.
* Fixed: the proof log check now also warns when the newest entries, the oldest entries or the whole log were deleted. Before, it only found changed entries. Logs from earlier versions are checked from the state they are in when you update.

= 0.24.0 =
* Changed: the footer withdrawal link now sits inside your theme's footer on block themes (such as Twenty Twenty-Five) and on Storefront, in the footer's small text. On other themes it is a centred line right after the footer instead of a stray link at the window edge.
* Changed: in customer order emails the withdrawal link is now the last line of the message, after your closing words and contact address, as one line: "Withdraw from contract here. Changed your mind? You can withdraw within 14 days." (your withdrawal period, in the link's language), both linking to the form. The sentence shows in the processing, on hold, completed and invoice emails, and is left out when every item in the order is excluded from withdrawal. Plain text emails keep the link after the customer details and add the sentence. Email layouts that skip WooCommerce's footer still get the link at the end.
* Changed: the durability label shows as the small strip that opens the full label by default, so Add to cart stays in view. This also applies to products that showed the full label before. Choose "Full label" on a product to show it in full.
* Changed: on the withdrawal page the form no longer repeats the page title as its own heading (screen readers still hear it, and it shows again for the "received" message, or when your theme hides the page title).
* Changed: on shops without a menu, the withdrawal page no longer shows up in the header next to Shop and Cart (themes list every page there until you make a menu). Menus you make yourself are never changed. While the footer link is on, a Page List block also leaves the page out.
* Fixed: on block themes the product safety line now sits under the Add to cart button and the durability label directly before it, as on classic themes. Before, both landed above the short description. Templates that use the Classic Template block keep the classic order, and Add to cart buttons of other products on the page get nothing.
* Fixed: the withdrawal form now keeps to your theme's content width, in line with the page title.

= 0.23.0 =
* New: a Settings link on the Plugins screen.
* New: short mentions of the separate Shopproof Pro add-on, only on Shopproof's own pages (end of the Rules tab, one line on the Overview tab that you can hide, one line on the proof log page) and as a link on its row on the Plugins screen. They are plain links to shopproof.app, send nothing, and go away when Pro is active. Nothing in this plugin is locked.

= 0.22.0 =
* First release on WordPress.org.
* New: if the withdrawal acknowledgement email cannot be sent, the confirmation on the page says so and lists the details the customer sent, so they can save or print it.
* New: when the order number is optional, the withdrawal form says so under the field.
* Changed: rules 0.10.0 bundled (single-use drink deposit rules for Austria, Germany and the Netherlands).
* Changed: each withdrawal keeps the withdrawal period that applied when it arrived, so changing the period later does not move its deadlines.
* Changed: the "Return arrived" and "Refund sent" emails go out once per withdrawal, also when you move the status back and forward again.
* Fixed: the one-line product safety block shows an open and close arrow in every theme, and hazard pictograms keep their size in themes that stretch images.
* Fixed: a link check that could not open any page no longer counts as a done setup step.
* Fixed: the proof log card warns when the newest daily entry is more than two days old (for example when WP-Cron does not run) instead of saying "Recording every day".
* Fixed: with your own button wording already in use, changed texts are only used while "I understand" is ticked.
* Fixed: shops with more than 200 product categories no longer lose exclusions on save.
* Fixed: deleting the plugin also removes the settings of its four WooCommerce emails.

= 0.21.0 =
* New: "Why is this needed?" fold-outs on the Withdrawal button and Product safety tabs and at the guarantee notice. Each names the law, the date it applies from and links to the official text.
* Changed: the withdrawal page is shown by its name, with View and Edit links, instead of its web address.

= 0.20.0 =
* New: choose the words on the withdrawal link and the confirm button. Automatic stays the default. You can also pick another reviewed wording, for example the second Dutch wording "hier de overeenkomst herroepen" with "herroeping bevestigen".
* New: you can write your own button text. A warning explains the legal risk, and the text is only used after you tick "I understand".
* Changed: rules 0.9.1 bundled (the second Dutch wording).

= 0.19.0 =
* New: an Overview tab opens first. It shows a short setup checklist and one status card per feature (withdrawal button, withdrawals, product safety, guarantee notice, registration numbers, proof log, rules), each with a link to where you fix it.
* New: the link check saves how many pages passed, so the Overview tab can show it. Only the counts are kept, on your own site.
* New: a short "Set up Shopproof" notice on the Plugins screen and the dashboard until setup is done. You can hide it.
* New: short answers in the WordPress Help panel on the Shopproof page.
* Changed: plain English texts on the Product safety, Registration numbers, Returns, Rules and Proof log screens and in the product editor, written for shop owners whose first language is not English.
* Changed: the Registrations and take-back tab is now called Registration numbers.

= 0.18.0 =
* New: the withdrawal emails are now WooCommerce emails. Edit their subject, heading, intro and closing text in WooCommerce > Settings > Emails, and choose plain text or HTML. The withdrawal details, date, time and reference are always included.
* New: two optional emails tell customers when you set a withdrawal to "Return arrived" or "Refund sent". Both are on by default; turn them off in WooCommerce > Settings > Emails.
* New: Withdrawal options on the Shopproof page. Set a longer withdrawal period (at least 14 days), a contact email for withdrawals, footer link on every page or only shop pages, the My Account link on or off, a required order number or order date, and an optional or required "Additional information" field.
* New: exclude product types or categories from withdrawal, for example made-to-order goods. The item picker still lists these items, marked with your explanation, and your copy of the withdrawal names them.
* Changed: the shop copy of each withdrawal goes to the contact email when you set one, and customer emails use it as Reply-To.

= 0.17.0 =
* Changed: the WooCommerce > Shopproof page is split into tabs: Withdrawal button, Returns, Product safety, Registrations and take-back, and Rules. Each tab saves only its own settings, and after saving you come back to the same tab.
* Changed: the legal guarantee notice and the choice to show Shopproof's product safety block next to another plugin's moved to the Product safety tab.
* Changed: the link placement check now runs only when the Withdrawal button tab is open, so the other tabs load faster.

= 0.16.2 =
* Fixed: on sites that run WordPress on SQLite, such as WordPress Playground, the proof log showed "Chain broken at entry 1" after the first entry although nothing had changed. The database stores the entry time in another form; the check now reads it back in the form it was hashed in.

= 0.16.1 =
* Fixed: the deadline clock counted any refund on the order, even a small one made before the withdrawal, as the refund being paid. Only a refund of the whole order now counts as paid; a partial refund made after the withdrawal shows "Partly refunded, check" and the refund still counts as due or overdue.
* Fixed: the customer status page now moves to "Refund sent" by itself only when the whole order is refunded in WooCommerce.
* Fixed: the reminder above the Withdrawals list now counts every withdrawal whose refund is not yet sent, not only those from the last 30 days.
* Fixed: a withdrawal page without the withdrawal form was accepted silently. The Shopproof page now shows an error and offers to create the page, and the daily proof log records the page as not live.
* Fixed: when the acknowledgement email to the customer cannot be sent, the withdrawal now says so in the list and on its screen, with a button to send it again, and the shop copy says so instead of claiming it was sent.
* Fixed: the shop copy's Reply-To header now holds only the customer's email address, so names with commas or quotes no longer break it.
* Fixed: rules with status pending_check, low confidence or unverified are never shown, even when the rules file does not mark them for review.
* Fixed: the customer status page no longer shows "Order ." when no order number was given.

= 0.16.0 =
* New: item picker. After entering the order number and email address, customers tick the items they are returning, with product photos and quantities, instead of typing them.
* New: status page for customers, linked from the acknowledgement email: received, return arrived, refund sent. Set the status on the withdrawal's screen; WooCommerce refunds on the matched order set "Refund sent" automatically.

= 0.15.0 =
* New: one-tap withdrawal. The withdrawal link in order emails, on the My Account order page and on the order received page opens the form with the order already filled in. The link is signed for that order; the details are loaded by the form, so page caches never store them.
* New: the order number is optional. Without one, the withdrawal is matched to the latest paid or on-hold order for the email address, and the customer and shop emails say which order was used, or that none was found.

= 0.14.0 =
* New: placement check with live preview on the WooCommerce > Shopproof page. See where the withdrawal link appears on your pages at desktop and phone width, and whether anything covers it or floats over your theme.

= 0.13.0 =
* New: compact product safety block. By default the product page shows one line under the Add to cart button ("Product safety (manufacturer: ...)") that opens to the full details. Choose the "Product safety" tab instead under WooCommerce > Shopproof > Product safety.
* New: hazard labelling for hazardous chemicals (CLP Article 48a): hazard pictograms, signal word, hazard and precautionary statements per product, with the official texts in the shopper's language. Also in the product CSV export and import.
* New: shortcode option [shopproof_product_safety layout="compact"].

= 0.12.0 =
* Added: deadline clock on each withdrawal under WooCommerce > Withdrawals. It shows whether the withdrawal arrived inside the 14-day window and when the refund is due, and you can enter the delivery date and a refund paid outside WooCommerce.

= 0.11.0 =
* Changed: the plugin ships with the rules list and no longer downloads anything when it is activated. Rule updates are downloaded only when you press "Check for rule updates now" or turn on daily updates under WooCommerce > Shopproof. Daily updates are off until you turn them on.
* Changed: the durability label's styles are loaded with the WordPress style functions.

= 0.10.0 =
* New: registration numbers and take-back information for batteries and electrical equipment, on product pages, in the footer and with the [shopproof_registrations] shortcode. Included in the proof log's daily snapshot.

= 0.9.0 =
* New: returns tools. Add your returns portal link to the customer's acknowledgement email, and send each withdrawal to a signed webhook for your returns tool, Zapier, Make or n8n, with retries and a test button.

= 0.8.1 =
* New: the proof log can hold daily stamps from Shopproof Pro, which keeps a copy of your latest chain hash outside your shop.

= 0.8.0 =
* New: proof log. A daily snapshot of what your compliance features show and a record of each withdrawal, linked by hashes so later changes are visible. Chain check and CSV download under WooCommerce > Proof log.

= 0.7.0 =
* New: set product safety details for many products at once with bulk edit in the products list.
* New: product safety columns in WooCommerce's product CSV export and import.

= 0.6.0 =
* New: works alongside Germanized, German Market and the EU Order Withdrawal Button without showing a second withdrawal button or safety tab.
* New: the withdrawal form links your privacy policy next to the confirm button.
* New: the shop gets one email if the form receives an unusual number of withdrawals in an hour, and the form pauses above 100 an hour.
* Changed: the customer email confirms receipt and says the shop will check the withdrawal.

= 0.5.0 =
* New: EU durability label "GARAN" with per-product guarantee years, brand and model identifier, and the [shopproof_durability_label] shortcode.

= 0.4.0 =
* New: EU legal guarantee notice on product pages and with the [shopproof_guarantee_notice] shortcode.

= 0.3.0 =
* New: product safety details with shop defaults, per-product values and a "Product safety" tab.

= 0.2.0 =
* New: withdrawal button with withdrawal form, footer, account and email links, customer acknowledgement email, shop copy and order note.
* New: received withdrawals list, personal data export and erase.

= 0.1.0 =
* First release: rules overview page with daily rules download.

== Upgrade Notice ==

= 0.37.0 =
Data Act notice fields for smart devices, a weekly link check that ignores links to other websites and follows www redirects, and a fix in the accessibility statement helper.

= 0.36.1 =
Import charges line for shops that ship from outside the EU, a Sales apps check, an optional floating withdrawal button, and fixes for a new install.

= 0.36.0 =
Refunds now go into the proof log with a check that the full amount was paid back, and the unit price check looks at every product.

= 0.35.1 =
Ready for WordPress 7.2 and PHP 8.6: no more "deprecated" notice in the debug log on PHP 8.6.

= 0.35.0 =
Shopproof now does more for you: ready-made answers, suggested withdrawal exclusions, one quiet email when something needs you, a weekly link check and rules that arrive by themselves.

= 0.34.1 =
Fixes saving and undoing AI assistant changes on SQLite sites, such as the WordPress.org Live Preview, and shows the list of assistant changes in your admin language.

= 0.34.0 =
Set up Shopproof by talking to your own AI assistant, off until you turn it on. New: every Shopproof piece is now a block and an Elementor widget. Also: works alongside the Händlerbund plugin, and copies your data from Omnibus by iWorks and GPSR for WooCommerce.

= 0.33.0 =
The Overview now says in one line what needs you, refunds first, and offers one button to switch on what your shop needs, with Undo. Also: eBay and Amazon product safety files and customer texts in 8 more languages.

= 0.32.0 =
The Shopproof admin is now in German, French, Italian, Dutch, Spanish and Polish, following your WordPress profile language. A few shop texts that were still English on shops in these languages are translated too.

= 0.31.0 =
Adds the 30-day lowest price before a sale, order button wording, a delivery and payment line, energy labels, a review check notice, a green claims check and customer emails in 24 languages. New storefront lines are off until you turn them on.

= 0.30.0 =
Adds Help and contact on the Overview tab, with a form to send us a message. Nothing is sent until you press Send.

= 0.29.0 =
Adds withdrawals for services and subscriptions, an optional cancel button, a withdrawal policy check and support for WooCommerce's own withdrawal form. Durability labels now need both new ticks to show.

= 0.28.0 =
Adds product safety details per brand, a Quick start that fills in your own shop as the manufacturer, and an optional line with links to your legal pages in order emails.

= 0.27.0 =
Adds the EU model withdrawal form, the withdrawal form in all 24 EU languages, two consent boxes at checkout for downloads, and a CSV export of withdrawals.

= 0.26.0 =
Adds a switch assistant for shops moving from Germanized, German Market or the EU Order Withdrawal Button, and reads product safety columns from other plugins in WooCommerce's product importer.

= 0.25.1 =
Adds food information, bottle deposit, unit prices, price and delivery notes, cart notes, checkout checkboxes and the dispute statement, plus rules 0.11.0 on the 14 day withdrawal right.

= 0.24.0 =
The footer and order email withdrawal links now sit where shoppers expect them, and the product safety line and durability label sit next to Add to cart on block themes.

= 0.23.0 =
Adds a Settings link on the Plugins screen and short, hideable mentions of the separate Pro add-on on Shopproof's own pages. Nothing in the free plugin is locked.
