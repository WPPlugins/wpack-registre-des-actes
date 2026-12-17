=== WPack Registre des actes en ligne ===
Contributors: wpackfr
Tags: government, municipality, transparency, documents, pdf
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish French local authorities' official acts as the 2022 reform requires: full PDF, publication timestamp, integrity check, public register.

== Description ==

Since **1 July 2022**, French local authorities publish their acts electronically on their own website (ordinance no. 2021-1310 and decree no. 2021-1311 of 7 October 2021, articles L2131-1 and R2131-1 of the CGCT). This applies to municipalities of 3,500 inhabitants or more, inter-municipal bodies with their own tax status, open mixed syndicates, departments and regions, and also to smaller municipalities that did not choose paper publication.

The law sets precise conditions. Acts must be published:

* **in full**, in a **non-editable format** (PDF);
* in conditions that ensure their **preservation**, guarantee their **integrity** and allow their **download**;
* with the **date they were put online**;
* **permanently and free of charge**, for at least two months in an easily accessible way, then in an archive with a search engine.

In addition, the **list of deliberations** and the **minutes of each council meeting** (procès-verbal) must be put online within a week.

Most small authorities simply drop PDFs on a "Documents" page. This plugin turns that into a proper public register.

= What the plugin does =

* A dedicated "Acts" section in the admin: deliberations, lists of deliberations, minutes, orders (arrêtés), decisions and other acts.
* For each act: subject, number, date, optional subject matter (ACTES nomenclature, used for the prefecture legality check) and an optional plain-language summary.
* An act cannot be published without its PDF, type, date and subject. Incomplete acts stay as drafts, with a clear message.
* When an act is published, the **date and time it was put online are recorded automatically**, along with a **SHA-256 fingerprint** of the PDF.
* Once published, the PDF is **locked**: it cannot be swapped, and it cannot be deleted from the media library. To correct a mistake, you publish a new act.
* Only administrators can delete an act that has been published. An act that is missing its PDF, type or date is never published: it stays a draft, including for scheduled publication (the site administrator is notified by email).
* Any later correction of the act's information (number, date, subject…) is recorded in a **log**: who, when, what.
* An **integrity check** in the admin list compares each PDF with its fingerprint and warns you if a file was replaced or removed on the server.
* A public, **searchable register** inserted with a shortcode: keyword or number search, filters by type and year, pagination.
* A "recent acts" view listing the acts published in the last two months (the minimum publication period), for example on the home page.
* A public page for each act, with its details, a download link, the fingerprint and the reminder that anyone can ask for a paper copy.
* Accessible markup (labelled forms, table caption and headers, download links that state the file format and size, mobile layout), so the register can fit into an RGAA-compliant site. The accessibility of the PDF files themselves remains your responsibility (a scanned document without text is not accessible).

= Shortcodes =

* `[wpack_actes]`: the full register, with search and filters.
* `[wpack_actes recents="1"]`: acts published in the last two months.
* `[wpack_actes type="deliberation,liste_deliberations,proces_verbal"]`: only some types of acts. Possible types: deliberation, liste_deliberations, proces_verbal, arrete, decision, autre.
* `par_page="30"`: number of acts per page (the default is set in the settings).

= What the plugin does not do =

* It does not sign documents or transmit acts to the prefecture (legality check). Use your usual tools for that.
* It does not anonymise documents. The acts subject to legal publication are published in full; other documents published as open data must be anonymised beforehand.
* It does not replace the paper register of deliberations, which remains mandatory.

This plugin is published by WPack, a French publisher of WordPress plugins for the public sector. It is not affiliated with the French State.

== Installation ==

1. Install and activate the plugin.
2. Go to **Actes publiés → Réglages** and enter the name of your authority.
3. Create a page (for example "Actes administratifs") and insert the shortcode `[wpack_actes]` with a Shortcode block. Select this page in the settings.
4. Publish your acts from **Actes publiés → Publier un acte**.

== Frequently Asked Questions ==

= Why can't I replace the PDF of a published act? =

The law requires the integrity of published acts to be guaranteed. If a document could be silently replaced, nobody could prove what was published and when. To correct a mistake, publish a new act (for example a corrective deliberation) and keep the original online.

= What is the SHA-256 fingerprint? =

It is a unique code calculated from the content of the PDF at the moment it was put online. If a single character of the file changes, the fingerprint changes. Anyone can recalculate the fingerprint of a downloaded file and compare it with the one shown on the act's page.

= How long must acts stay online? =

The law requires permanent and free availability. The decree sets a minimum of two months of easily accessible publication; after that, an archive with a search engine is considered adequate by the French government's guidance. The register provided by this plugin is that archive: keep your acts online.

= What happens to my acts if I uninstall the plugin? =

Nothing. Published acts are administrative documents that must be preserved: uninstalling the plugin only deletes its settings. The acts and their PDF files stay in your database and media library.

= Does it work with the block editor? =

The act form uses the classic edit screen, on purpose: it guarantees that the PDF, the date and the type are saved before the publication timestamp is recorded. The rest of your site keeps using the block editor. The register is displayed with a Shortcode block.

= Is my data sent anywhere? =

No. The plugin makes no external request and collects no data. Everything stays on your site.

== Screenshots ==

1. The public register: every act with its type, date and PDF, searchable by keyword, type and year.
2. The public page of an act, with its publication date and the SHA-256 fingerprint of the PDF.
3. Searching the register.
4. The register on a phone.
5. Entering an act in the admin: type, number, date and PDF.
6. Once published, the PDF is locked and its fingerprint is kept.
7. The list of acts in the admin.
8. The settings page.

== Changelog ==

= 1.0.0 =
* First release.
