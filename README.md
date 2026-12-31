<div align="center">

![My Site Hand Banner](https://ps.w.org/my-site-hand/assets/banner-772x250.png)

# My Site Hand

### AI website builder and MCP server for WordPress

[![WordPress](https://img.shields.io/badge/WordPress-6.6%2B-21759B?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/plugins/my-site-hand/)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![Version](https://img.shields.io/badge/Version-1.6.1-1B4FD8?style=flat-square)](https://wordpress.org/plugins/my-site-hand/)
[![License](https://img.shields.io/badge/License-GPL%20v2-green?style=flat-square)](https://www.gnu.org/licenses/gpl-2.0.html)

**[WordPress.org page](https://wordpress.org/plugins/my-site-hand/) · [Report a problem or suggest an idea](https://github.com/taninrahman21/my-site-hand/issues)**

</div>

---

## What it does

An extra hand for your WordPress site. Build, manage and check it with Claude, ChatGPT or another AI app, or do it by hand.

- **Website.** Ten finished starter sites in plain WordPress blocks. Edit words, pictures, colours, sections and pages right on the page, in a private draft. Preview it, put it live, undo it. No AI needed and no lock-in.
- **Checkup.** Twelve checks, a score out of 100, and a list in plain words with what to fix first. Many problems can be fixed right in the list.
- **AI apps.** An MCP server for Claude, ChatGPT, Cursor, VS Code and other MCP clients. An app connects by signing in, and you choose look only, write drafts or full help. Pause or disconnect it any time.
- **History.** Everything you and your AI apps changed, with a button to put a change back, plus a full log of every request.

## The 52 Abilities

<details>
<summary><strong>Content Management (9 abilities)</strong></summary>
<br>

| Ability | Description |
|---------|-------------|
| `list-posts` | Filter posts by status, type, category, tag, author |
| `get-post` | Retrieve full HTML content, meta, and SEO data |
| `create-post` | Create posts/pages with featured images and meta |
| `update-post` | Modify title, content, status, or meta |
| `delete-post` | Trash or permanently delete entries |
| `bulk-update-posts` | Apply changes to multiple post IDs at once |
| `list-post-types` | List all registered post types |
| `list-taxonomies` | List all registered taxonomies |
| `get-post-revisions` | View revision history for any post |

</details>

<details>
<summary><strong>SEO for Yoast and Rank Math (6 abilities)</strong></summary>
<br>

| Ability | Description |
|---------|-------------|
| `analyze-seo` | Check keyword density, heading hierarchy, link ratios |
| `set-meta-description` | Update meta description via Yoast SEO or Rank Math |
| `set-focus-keyword` | Set focus keyword directly in SEO plugin data |
| `bulk-seo-audit` | Scan multiple posts for SEO issues at once |
| `get-sitemap-urls` | Discover all sitemap endpoints |
| `check-broken-links` | HTTP HEAD checks on all outgoing links |

</details>

<details>
<summary><strong>WooCommerce (12 abilities)</strong></summary>
<br>

| Ability | Description |
|---------|-------------|
| `woo-list-products` | Browse full product inventory |
| `woo-get-product` | Get detailed product information |
| `woo-create-product` | Add new products to catalog |
| `woo-update-product` | Edit existing product details |
| `woo-delete-product` | Move a product to the trash |
| `woo-list-orders` | View all orders with filters |
| `woo-get-order` | Get full order details |
| `woo-update-order-status` | Change order state with notes |
| `woo-store-summary` | Revenue, order counts, top products |
| `woo-list-coupons` | Browse all coupons |
| `woo-create-coupon` | Generate new discount codes |
| `woo-list-customers` | View customer database |

</details>

<details>
<summary><strong>Media Library (6 abilities)</strong></summary>
<br>

| Ability | Description |
|---------|-------------|
| `list-media` | Browse images, videos, and PDFs |
| `update-media-alt-text` | Single alt text update |
| `bulk-update-alt-text` | Update alt text across multiple files |
| `get-unattached-media` | Find files not used in any post |
| `get-large-media` | Locate heavy files above custom MB threshold |
| `get-media-library-stats` | Total size, file counts by type |

</details>

<details>
<summary><strong>Diagnostics & Health (7 abilities)</strong></summary>
<br>

| Ability | Description |
|---------|-------------|
| `site-health-report` | PHP version, DB size, memory, SSL status |
| `get-error-logs` | Read last N lines of debug.log |
| `list-plugin-updates` | All outdated plugins with changelogs |
| `list-cron-jobs` | View all scheduled cron events |
| `get-site-options` | Read WordPress site configuration |
| `list-transients` | View all active transients |
| `get-db-table-sizes` | Database table size breakdown |

</details>

<details>
<summary><strong>User Management (5 abilities)</strong></summary>
<br>

| Ability | Description |
|---------|-------------|
| `list-users` | Browse all users with filters |
| `get-user` | Get full user profile and meta |
| `update-user-role` | Change user permissions |
| `list-roles` | View all registered roles |
| `get-user-stats` | User counts by role |

</details>

<details>
<summary><strong>Website builder (7 abilities)</strong></summary>
<br>

List, read, stage, update, apply and undo starter sites. Applying and undoing need an explicit confirmation.

</details>

---

## Installation

Install **My Site Hand** from **Plugins > Add New**, activate it, and choose what you want a hand with.

### Connect an AI app

1. Open **My Site Hand > AI apps** and pick your app.
2. Claude, Cursor and VS Code open with everything filled in. In ChatGPT and other apps, paste the link.
3. Log in to your website, choose what the app may do and press **Allow**.

Signing in is OAuth 2.1 with PKCE, dynamic client registration and client ID metadata documents. It needs HTTPS and pretty permalinks. Apps that cannot sign in use an access key:

```json
{
  "mcpServers": {
    "my-site-hand": {
      "url": "https://example.com/wp-json/my-site-hand/v1/mcp/streamable",
      "headers": { "Authorization": "Bearer YOUR_TOKEN" }
    }
  }
}
```

---

## Security

| Layer | How it works |
|-------|--------------|
| **Signing in** | OAuth 2.1 with PKCE. Tokens last an hour, refresh tokens change on every use, reuse ends the sign-in |
| **Access levels** | Look only, Write drafts or Full help, checked on every request |
| **Access keys** | Stored as SHA-256 hashes, shown once, with an optional expiry date and IP allowlist |
| **Permissions** | Every ability checks the WordPress permissions of the user who connected the app, for each item it touches |
| **Limits** | Hourly and daily request limits for each token |
| **Log** | Every request is recorded with its input and result |
| **Privacy** | No account needed. Usage data through Freemius is opt-in and can be skipped |

---

## Development

No build step: PHP 8.1, vanilla JavaScript and CSS.

```
admin/          Menu, assets and shared interface parts
api/            REST routes and sign-in
includes/       Abilities, checkup, builder, tokens and log
starter-sites/  The ten starter sites
templates/      Admin pages
languages/      Translations
```

The classes load through a static Composer classmap in `vendor/composer`. Add new classes there. `vendor/freemius` is the unchanged [Freemius SDK 2.13.5](https://github.com/Freemius/wordpress-sdk/tree/2.13.5).

---

## Author

**Tanin Rahman** · [WordPress.org](https://profiles.wordpress.org/builtbytanin/) · [GitHub](https://github.com/taninrahman21) · [LinkedIn](https://www.linkedin.com/in/taninrahman/)

Licensed under the [GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
