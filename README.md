# SyndaMorph Unpacker

WordPress plugin for importing SyndaMorph packages as native Gutenberg drafts or Patterns. It includes the Runtime for SyndaMorph custom blocks and layouts. A Gateway connection is optional for local imports and can be disconnected after delivery.

## Install and test

Install `syndamorph-unpacker-poc.zip`, activate it, then open **Tools → Unpacker POC**. Keep the plugin active to render custom blocks and layouts. WordPress can render Core-only Patterns after deactivation. Archives are stored under `wp-content/uploads/syndamorph-unpacker-archives/`.

See [plugin documentation](syndamorph-unpacker-poc/README.md) and [updater test procedure](syndamorph-unpacker-poc/UPDATER-TEST.md).

## Development

```sh
php tests/import-test.php
php tests/updater-test.php
python3 scripts/package_release.py . dist/syndamorph-unpacker-poc.zip 0.1.6
```

The updater requires a **published stable GitHub Release** with the exact asset `syndamorph-unpacker-poc.zip`. A source archive is not an update package. The normal release workflow creates a draft. The separately authorized 0.1.6 coexistence release is published from the portable-content branch by its version-specific release workflow.

This repository owns the Unpacker implementation. SyndaMorph's repo owns the production backend and source conversion tools, not this client installation plugin.
