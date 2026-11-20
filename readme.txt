=== Shopproof: EU Withdrawal Button and GPSR for WooCommerce ===
Contributors: shopproofapp
Tags: withdrawal button, widerrufsbutton, right of withdrawal, gpsr, woocommerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.30.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free EU withdrawal button (Widerrufsbutton), GPSR product safety details, legal guarantee notice and a proof log for WooCommerce. Free, no limits.

== Description ==

Shopproof helps WooCommerce shops that sell across EU borders keep track of consumer rules for Austria, Germany, France, Italy and the Netherlands, plus the rules that apply EU-wide.

Shops that sell online to consumers in the EU need a withdrawal button (from 19 June 2026 in most countries, from 1 October 2026 in Austria): an easy way for customers to withdraw from a contract online (EU Directive 2023/2673). Shopproof adds it to WooCommerce for free, with the wording for each country: Widerrufsbutton ("Vertrag widerrufen") in Germany and Austria, bouton de rétractation in France, pulsante di recesso in Italy and herroepingsknop in the Netherlands. It also adds the product safety details the General Product Safety Regulation (GPSR) asks for, and the EU legal guarantee notice.

Coming from Germanized, German Market or another withdrawal button plugin? The switch assistant moves you over in a safe order, with an undo for every step.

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

* Adds a WooCommerce > Shopproof page in tabs (Overview, Withdrawal button, Returns, Product safety, Product pages, Cart and checkout, Registration numbers, Rules). The Overview tab opens first, with a short setup checklist and one status card per feature that links to where you fix it. A small "Set up Shopproof" notice on the Plugins screen and the dashboard reminds you until setup is done, and you can hide it.
* "Why is this needed?" fold-outs on the Withdrawal button and Product safety tabs and at the guarantee notice name the law, the date it applies from and link to the official text.
* Lists the rules Shopproof tracks for each region on the Rules tab, with the version of the rules list in use.
* Ships with the rules list, so it works without contacting any server. You can download newer lists when you choose, by hand or once a day.
* Keeps the copy you have if a download fails, so the page never goes blank.
* Shows only rules that have passed our review. Rules still being checked are left out.
* Adds a withdrawal button: a page with an accessible withdrawal form (one click creates it), and a "withdraw from contract" link in the site footer, the customer account, order details and order emails.
* One-tap withdrawal: the link in order emails and on the customer's order page is signed for that order, so the form opens with name, email, order number and date already filled in. The customer checks them and confirms.
* The order number is optional: without one, the withdrawal is matched to the customer's latest order for that email address, and both emails say so.
* Checks where the withdrawal link appears: the Shopproof page shows your own shop pages (home, a product, shop, cart, account, withdrawal page) as shoppers see them, at desktop and phone width, with the link outlined. It checks that the link is there and visible, that nothing covers it, that its text contrast meets WCAG 2.2 AA, that nothing floats over your theme's content, and that no second withdrawal button shows. It runs in your browser on your own pages. Nothing leaves your site; only the counts of pages that passed or need a look are saved, for the Overview tab.
* Saves each withdrawal with its date and time, sends the customer an acknowledgement by email, sends you a copy, and adds a note to the matching order. If the acknowledgement cannot be sent, the withdrawal says so with a button to send it again, and the customer's confirmation on the page lists what they sent, to save or print.
* The withdrawal emails are WooCommerce emails: edit their subject, heading, intro and closing text under WooCommerce > Settings > Emails. The withdrawal details, date, time and reference are always included. Two optional emails tell the customer when you set a withdrawal to "Return arrived" or "Refund sent", once each.
* Withdrawal options: a longer withdrawal period than 14 days, a contact email for withdrawals, the footer link on every page or only on shop pages, the My Account link on or off, a required order number or order date, an optional or required "Additional information" field, and product types or categories you exclude from withdrawal (for example made-to-order goods), with your own explanation.
* Choose the words on the withdrawal link and the confirm button: Automatic (the country's legal wording, the default), another reviewed wording, or your own text, which is used only after you tick "I understand" under a warning that quotes the legal wording.
* Lets customers tick the items they send back, with each product's photo, once they enter their order number and email address. The list comes from your own shop, shows only names, quantities and photos, and the form still works with a text field when the order is not found.
* Gives each customer a status page, linked from the acknowledgement email, that shows when the withdrawal was received, when the return arrived and when the refund was sent. You move the status on the withdrawal's screen; a WooCommerce refund of the whole matched order sets "Refund sent" by itself.
* Lists received withdrawals under WooCommerce > Withdrawals, with an "Export all as CSV" button, and includes them in the WordPress personal data export and erase tools.
* EU model withdrawal form (Annex I(B) of Directive 2011/83/EU) with the [shopproof_model_form] shortcode for your withdrawal policy page: the official text in all 23 official EU language versions (Irish pages use English, as there is no Irish version), in the page language or the one you choose with lang="de", filled in with your site name, WooCommerce store address and withdrawal contact email (change them with name, address and email).
* Shows a deadline clock on every withdrawal: whether it arrived inside the withdrawal window (14 days, or the longer period your shop gave when it arrived), and the date the refund is due, with a reminder above the list when a refund is due within three days or overdue. It counts from the delivery date you enter, or from the day the order was marked complete, and reads refunds from the WooCommerce order: a refund of part of the order shows as "Partly refunded, check" and keeps the reminder running. Technical help, not legal advice.
* Connects to your returns tool, for example Sendcloud, Returnless, 8returns, AfterShip or ReturnGO: add your returns portal link to the customer's acknowledgement email, and send each withdrawal to a webhook address you choose, signed with a secret, so your returns tool or Zapier, Make or n8n can create the return.
* Shows the button label in the customer's language for Austria, Germany, France, Italy and the Netherlands, and in every other official EU language with the wording of the EU Directive itself. The withdrawal form, its messages, the digital content consent boxes and the service boxes speak all 24 official EU languages (the newer languages were written with AI help and are not yet checked by native speakers).
* Adds product safety details (EU General Product Safety Regulation): enter the manufacturer and the EU responsible person once for the shop (Quick start fills in your own shop's details for shops that make their own goods), once per brand (WooCommerce Brands, Perfect Brands or YITH Brands), or per product, also for many products at once (bulk edit and CSV import), add identifiers and warnings, and show them on the product page: by default as one line near the Add to cart button that opens to the full details, or in a "Product safety" tab. Products without details show nothing, and there is no "Powered by" credit. Headings follow the page language for English, German, French, Italian and Dutch.
* Shows hazard labelling for hazardous chemicals sold online (CLP Regulation, Article 48a): tick the hazard pictograms, choose the signal word and enter the hazard and precautionary statement codes from the label. The product page shows the pictograms and the official statement texts in the shopper's language (English, German, French, Italian or Dutch), always visible. The pictograms are served from your own site.
* Shows the official EU legal guarantee notice (Regulation (EU) 2025/1960) on product pages when you turn it on, unedited, in English, German, French, Italian or Dutch, with a text version for screen readers. The images ship with the plugin, so no outside service is contacted. Shortcode: [shopproof_guarantee_notice].
* Shows the EU durability label "GARAN" (Regulation (EU) 2025/1960) before the add to cart button on products whose producer offers a free durability guarantee of more than two years for the whole product: enter the years, brand and model identifier in the product's "Durability label" panel and tick "Free of charge" and "Covers the whole product" (the label shows only with both ticks). Set a producer's guarantee once on its brand and products without their own years use it. Each guarantee keeps a source link and the date you last checked it, and the editor reminds you after a year. The official label is shown with your values, in full or as a small strip that opens the full label. The images and fonts ship with the plugin. Shortcode: [shopproof_durability_label].
* Shows your registration numbers (WEEE, batteries, packaging, the French IDU, textiles or your own label) and how customers return old batteries and electrical devices, in English, German, French, Italian or Dutch: on product pages (all, or only products you mark as electrical equipment or with batteries), as a line in the footer, or anywhere with the [shopproof_registrations] shortcode. You enter your own numbers; Shopproof checks no registers.
* Shows food information for food and drinks (EU Regulation 1169/2011) in a "Food information" tab next to the description: name of the food, ingredients with allergens in bold (mark them with *stars*), the 14 allergens, may contain, net quantity, drained weight, storage, origin, alcohol, the food business and Nutri-Score, plus the nutrition table rounded the EU way. Labels follow the page language (English, German, French, Italian or Dutch). Products without food details show no tab. Shortcode: [shopproof_food_information].
* Unit prices (Germany PAngV, EU Directive 98/6/EC): fill in "Contents (unit price)" below the product price or on each variation, for example 500 g, and shoppers see the price per kg, l, m, m² or m³ right below the price, also in shop and category lists. Variable products show it for the chosen variation on the product page. The Product pages tab lists products whose name has a weight or volume but no contents yet (it checks the first 100 products). Off while Germanized or German Market show their own unit prices.
* Bottle deposit: set your deposit types once (amount, single-use, reusable or crate, and the country where each applies), pick them in the product editor's General panel (simple and variable products), with the number of bottles or cans per product or variation. Shoppers in that country see "plus EUR 0.25 deposit" right below every price of the product, and the cart adds the deposit as its own line. If your prices already include the deposit, the price says "Included deposit" instead, and the classic cart and checkout add an "Included deposit" line above the total. Shoppers in other countries see nothing.
* Price and delivery notes below the price on product pages, when you turn them on: "Incl. VAT, plus shipping" (linked to your shipping costs page), or a small business notice, or free shipping; a delivery time for the shop, per country or per product; the margin scheme notice and known defects for used goods. Leaves out its VAT words when your WooCommerce price suffix already mentions tax, and steps aside for Germanized or German Market until you choose it. Shortcode: [shopproof_price_notes].
* Cart notes: a one-line description of each item under its name in the cart and at checkout, and checkboxes shoppers tick before they order (your withdrawal policy, your privacy notice, up to three of your own, optionally only for carts with a tagged product). In the classic checkout they sit right below WooCommerce's own terms checkbox, with links to your pages. The block checkout shows them under the order note, without links, and leaves out boxes limited to a tag. Which boxes were ticked, and when, is saved on the order.
* Digital content consent (Article 16(m)): turn it on under Cart and checkout, and carts with a downloadable product ask for two ticks: that you may start the download before the withdrawal period ends, and that the shopper then loses the right of withdrawal. Both are saved on the order and repeated in the customer's order emails (Article 8(7)). Classic checkout, and the block checkout from WooCommerce 9.9.
* Services, subscriptions and bookings: each product has a "Right of withdrawal" type in the product editor (goods, service, or leisure, travel, catering, accommodation or car hire on a fixed date, which usually has no right of withdrawal). The deadline clock counts services from the day of the order and subscriptions to goods from the first delivery, and never restarts on a renewal. Turn on the service boxes under Cart and checkout to ask shoppers whether the service should start within the 14 days (Article 8(8)). On each withdrawal, "Service already provided" suggests what the customer pays for the part provided and what to refund (Article 14(3)), says when they owe nothing (Article 14(4)), and notes when a fully provided service has no right of withdrawal (Article 16(a)). Works with WooCommerce Subscriptions (a button cancels the subscription after a withdrawal) and WooCommerce Bookings (booking dates fill in the service period), and without them.
* Cancel button for subscriptions and memberships (Germany Section 312k BGB, France online cancellation), off until you turn it on under Shopproof, Withdrawal button: a "Cancel contracts here" link in the footer of every page and on the account page, a cancel page with a summary and the final "Cancel now" button, a confirmation email to the customer with the date and time of receipt, a copy to your shop, and WooCommerce > Cancellations to mark each one done. In English, German, French, Italian and Dutch. Shortcode: [shopproof_cancel_form].
* Works alongside WooCommerce's own withdrawal form (WooCommerce 11.1 and later): when you turn on WooCommerce's "Order withdrawal" feature, Shopproof adds no second form. Its links lead to WooCommerce's page, and every request WooCommerce accepts becomes a Shopproof withdrawal with the deadline and refund clocks, the status page, the status emails and the proof log. Under "Form customers use" on the Withdrawal button tab you can choose Shopproof's own form instead.
* Withdrawal policy check: on the Withdrawal button tab, Shopproof reads your own withdrawal policy page and compares the withdrawal period and the email address in it with its settings, in English, German, French, Italian and Dutch. When it cannot compare, it says "Not checked" with the reason, or asks you to check yourself. Nothing is stored or sent.
* Legal pages in order emails: tick the order confirmation or the completed order email under Cart and checkout, and those emails end with a line linking your terms, withdrawal policy and privacy notice, under their page titles, just before the withdrawal link. Pages you have not chosen or published are left out. Off until you tick an email.
* Dispute resolution statement (Germany § 36 VSBG, France consumer mediator): choose whether you take part in consumer dispute resolution and add the statement to your terms and legal notice with the [shopproof_dispute_statement] shortcode, which shows it in the page language, or as text to copy.
* Keeps a proof log under WooCommerce > Proof log: a daily, dated record of what your withdrawal button, guarantee notice, product safety details and registration numbers showed, plus every withdrawal received. Each entry is linked to the one before by a hash, so a later change to any entry shows up. Check the chain and download the full log as CSV at any time. The log stays in your own database; no outside service is contacted.
* Switch assistant under WooCommerce > Shopproof switch: finds Germanized, German Market or the EU Order Withdrawal Button, and takes you through moving the withdrawal button and product safety details to Shopproof in a safe order, with an undo for every switch. Copies product safety details from Germanized in one click (Germanized's data is only read, never changed, and products that already have their own Shopproof details keep them), and maps common product safety column names from other plugins and spreadsheets in WooCommerce's product importer, in English, German, French, Italian and Dutch. An empty cell in one of those columns leaves the product's details as they are.
* Works with WooCommerce order storage (HPOS) and the block cart and checkout.
* Removes its settings when you delete the plugin. Withdrawal records, the proof log and the details you entered on products (product safety, durability label, food, deposit, delivery time and cart description) are kept, because you may need them; add define( 'SHOPPROOF_REMOVE_ALL_DATA', true ); to wp-config.php before deleting to remove them too.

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

Open WooCommerce > Shopproof and press "Create the withdrawal page". You can also place the form on any page with the [shopproof_withdrawal_form] shortcode, and a link with [shopproof_withdraw_link].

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

Open WooCommerce > Shopproof > Returns. Paste the link to your returns portal, and customers get it in their withdrawal acknowledgement. To create returns automatically, paste the address your returns tool gives you (or one from Zapier, Make or n8n) under "Send withdrawals automatically", save, and press "Send a test withdrawal". Each request is a JSON POST with the event name in the X-Shopproof-Event header and an X-Shopproof-Signature header (t=<unix time>,v1=<HMAC-SHA256 of "<time>.<body>" with your security key>). If the address does not answer with a 2xx status, Shopproof tries again after 5 minutes, 1 hour and 6 hours, then emails you. Each withdrawal shows whether it was sent.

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
