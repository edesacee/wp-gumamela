=== Gumamela ===
Contributors: appgumamela
Tags: seo, seo audit, meta description, seo title, seo monitor
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://gnu.org

Monitor SEO health across your WordPress websites in one unified dashboard.

== Description ==

View and audit SEO titles, meta descriptions, and no-index tags across all your WordPress websites in one unified dashboard—without logging into each site one by one.

= Features =
* Connect multiple WordPress websites to your Gumamela account.
* Audit SEO titles, meta descriptions, and no-index tags across pages, posts, and custom post types.
* Compatible with Rank Math, Yoast SEO, and All in One SEO.

= External Services =
This plugin connects your WordPress site to the Gumamela web application (https://gumamela.app) via the WordPress REST API to retrieve and display SEO metadata (titles, meta descriptions, and index status) in real time inside your Gumamela dashboard. No website content or SEO metadata is stored on Gumamela's servers.

* Website: https://gumamela.app
* Terms of Use: https://gumamela.app/terms-of-use/
* Privacy Policy: https://gumamela.app/privacy-policy/

== Installation ==

= Minimum Requirements =
* A Gumamela account (https://gumamela.app)
* WordPress 6.8 or greater
* PHP version 7.4 or greater
* Rank Math, Yoast SEO, or All in One SEO installed

= Account Setup =
1. Go to https://gumamela.app/create-account/ and create your account.
2. Go to https://my.gumamela.app/login and enter your login details.

= How to Connect Your Website =
1. Install using the WordPress built-in Plugin installer, or extract the zip file and upload the contents to the `/wp-content/plugins/` directory of your WordPress installation.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. In the **Gumamela** menu in WordPress, follow the setup instructions. Activate exactly one supported SEO plugin: Rank Math, Yoast SEO, or All in One SEO.
4. Create an Application Password from **Users > Profile** using an Administrator account. Copy the generated password; do not use your regular WordPress password.
5. Sign in at https://my.gumamela.app, click **Add WP Site**, and enter your site URL, WordPress username, and Application Password.
6. After saving the site, click **Inspect** beside it in the Gumamela dashboard to view its Pages, Posts, and Blocked Pages.

= Troubleshooting =
* If the Gumamela page reports an SEO plugin issue, activate one supported SEO plugin and deactivate any other supported SEO plugins.
* Use HTTPS and confirm that your site's WordPress REST API is reachable at `/wp-json/`.
* If WordPress is set to discourage search engines, review **Settings > Reading**. This setting can prevent search engines from indexing the site.

== Changelog ==

= 1.0.0 =
* Initial release.