# Portable content installation

The existing Unpacker Tools screen accepts available Gateway packages or uploaded ZIPs. It retains the schema 1 Core-only Pattern archive workflow and recognizes the selection-scoped schema 2 format on the portable-content feature branch.

## Site preparation

Install and activate the Unpacker ZIP. It includes the SyndaMorph Runtime for custom blocks and production layouts on WordPress 6.7 or newer. Import checks each required component version before writing posts or assets. Core-only selections remain available on WordPress 6.5 and newer.

To upgrade a site with a standalone Runtime, replace the existing Unpacker in place, then deactivate the standalone Runtime and check a previously imported page. If both plugins are active, the standalone Runtime serves its existing components until it is deactivated. Replacing Unpacker in place retains its Gateway connection and installed WordPress content.

For remote Gateway connections, use a public HTTPS origin. For a customer-only loopback Gateway on a local WordPress site, explicitly set the deployment values in `wp-config.php`.

```php
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'SMUP_LOCAL_GATEWAY_ORIGIN', 'http://127.0.0.1:8087' );
```

Enter the same origin and the issued customer credential in Tools → Unpacker POC. The local exception permits only the configured literal IPv4 loopback address and port. Requests use only the client protocol paths and reject redirects.

## What remains installed

Pages are unpublished WordPress drafts. Patterns are native unsynced Patterns. Images are WordPress attachments. Resolved font and style dependencies remain in WordPress storage. Keep Unpacker active for custom blocks and the isolated production canvas. Import, editing, and rendering continue locally after Gateway disconnection. Lease revocation bars new leased downloads.

For a saved Pattern, the Runtime supplies local font faces to inserted copies. The destination theme continues to control layout for native pages. Production-canvas pages use their own verified stylesheet.

Reimporting the same item, including one that was later offered in a larger selection, reuses the installed record and preserves user edits. Exact file and version integrity are checked before installation. If a new item fails to install, Unpacker removes new records and files from that attempt.

## Verification

```text
php tests/import-test.php
php tests/gateway-client-test.php
php tests/portable-package-test.php
php tests/updater-test.php
```

The portable archive test requires PHP ZipArchive. The producer's `runtime/build.py --bundle` generates `syndamorph-unpacker-poc/runtime/` and its checksum inventory. Commit the generated tree with changes to the client compatibility contract. The release packager verifies the inventory before writing the plugin ZIP. See the [producer's portable content contract](https://github.com/gnznovus/SyndaMorph/blob/feat/secure-gateway-leasing-v1/docs/portable-content-v1.md).
