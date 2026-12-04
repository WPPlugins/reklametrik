=== Reklametrik – Account Audit for Google Ads ===
Contributors: hcandnmz
Tags: google ads, audit, ppc, advertising, marketing
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Request a free preview audit of your Google Ads account from your dashboard: account score, category scores and the list of findings.

== Description ==

Reklametrik connects your WordPress dashboard to the GDO Medya audit service at googleadskurulum.com. You apply from the plugin screen, and the free preview of the audit appears on the same screen when it is ready:

* **Account score** out of 100.
* **Category scores**: conversion tracking, keywords and search terms, bidding and budget, ads, assets, targeting, landing pages and more.
* **Number of checks run** and how many findings came out, by priority.
* **A few findings with their figures** taken from your own account data.
* **The titles of all findings**, in priority order.

The audit reads your Google Ads account through a manager-account link that you accept in Google Ads. Nothing in your account is changed, and you can remove the link at any time.

= How it works =

1. Open **Reklametrik** in your dashboard and fill in the short form: your name, e-mail address, Google Ads customer ID and what you sell.
2. Confirm your e-mail address with the link sent to you. The audit does not start before this, so nobody can request an audit of an account that is not theirs.
3. Accept the link invitation in Google Ads (Admin > Access and security > Managers).
4. The audit runs for about half an hour. The plugin screen shows the progress and then the preview.

= What is free and what is not =

Everything this plugin does is free and nothing in it is locked: the application, the audit and the preview shown in your dashboard.

The service also offers a **full report** as a separate paid product: for every finding it contains the evidence from your account, why it matters, step-by-step fixes, ready-made keyword lists and a PDF. The full report is ordered and delivered on the service website, not in this plugin. The plugin only shows a link to it.

= Language =

The plugin screen, the preview (category names and finding titles), the e-mails and your application page on the service website are available in English and Turkish. On a dashboard in any other language they are shown in English.

The full report is currently produced in Turkish only; the English edition is in preparation. For an English application the plugin says so instead of pointing to the purchase page.

== External services ==

This plugin is an interface to an external audit service operated by **GDO Medya Limited Şirketi** at **googleadskurulum.com**. The audit itself runs on that service; the plugin cannot work without it.

**No data is sent until you submit the application form and tick the consent box.** Installing or activating the plugin does not contact the service.

When you submit the form, the following is sent to `https://googleadskurulum.com/api/eklenti/v1`:

* the name and e-mail address you entered,
* your Google Ads customer ID,
* the target country you chose and the language of your dashboard (Turkish or English),
* the description of your business, the business model and the brand terms you entered,
* the address of your WordPress site (home URL),
* the version of the plugin.

After that, while an application exists, the plugin contacts the same service to read the status of the application and the preview when you open the plugin screen, every 30 seconds while that screen is open and waiting, and when you use the "send the e-mail again" or "check now" buttons. These requests carry only the application key returned by the service.

The service then reads your Google Ads account through the link you accept in Google Ads. That connection is between Google Ads and the service; the plugin has no access to your Google Ads account.

The plugin stores one option in your site's database: the application key, the e-mail address and the customer ID you entered, and the time of the application. It is removed when you delete the plugin (on a multisite network, from every site), or when you use "Remove from this site". When a form action ends with a message, the message is kept for up to two minutes to be shown on the next page; if the application was not accepted, the values you typed are kept with it for the same two minutes so that the form can be shown filled in again.

The plugin does not track visitors, does not add anything to the public pages of your site and does not load scripts, styles or fonts from other servers.

* Terms of use of the service: https://googleadskurulum.com/kullanim-kosullari
* Privacy policy of the service: https://googleadskurulum.com/gizlilik-politikasi

== Installation ==

1. Upload the plugin to `/wp-content/plugins/reklametrik/`, or install it from the Plugins screen.
2. Activate it.
3. Open **Reklametrik** in the dashboard menu and fill in the form.

== Frequently Asked Questions ==

= Do I need an account on the service? =

No separate registration is needed. Your application creates a member record for your e-mail address on the service, and you confirm that address with the link sent to you.

= Does the audit change anything in my Google Ads account? =

No. The audit only reads the account.

= How do I find my Google Ads customer ID? =

It is the 10-digit number at the top right of your Google Ads account, in the form 123-456-7890.

= How long does the audit take? =

About half an hour after you accept the link invitation. You also get an e-mail when the preview is ready.

= Can I audit more than one account? =

Each Google Ads account gets one free preview. To apply for another account, use "Remove from this site" on the plugin screen and submit a new application; the earlier preview stays available on the service website.

= Is the full report required? =

No. The preview is complete on its own and stays available. The full report is an optional paid product of the service.

= My account has no spend. Will the audit work? =

The audit needs recent activity to measure. If the account had no spend in the last 90 days, the service tells you so instead of producing a preview.

= How do I remove my data? =

"Remove from this site" deletes what the plugin stored in WordPress. To have the data on the service deleted, contact the service through the address in its privacy policy.

== Screenshots ==

1. The application form.
2. The steps while the audit is running.
3. The free preview: account score, category scores and findings.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
