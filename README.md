# zeimoto Layout

`zeimoto/layout` extends Kirby's native layout field with non-content layout
rows. Its first row type is `separator`, which exposes a size setting and no
editable blocks. Row order determines the separator's position. Copying and
pasting a layout field preserves separator order and size.

## Blueprint usage

```yaml
type: zeimoto-layout
fieldsets:
  - lead
  - quote
```

The field ships with defaults for everything else:

- `layouts`: `1/1`, `1/2, 1/2` and `1/3, 1/3, 1/3`.
- `settings`: the `fields/zeimoto-layout/settings` blueprint, which offers
  `width`, `bleed` and `anchor` from the plugin's `fields/zeimoto-layout/*`
  field blueprints. `width` runs from `narrowest` to `widest`. The `bleed`
  toggle appears only when `width` is `widest`, and asks the host to extend
  the row to the full width of its page box. A hidden toggle keeps its saved
  value, so a host applies bleed only when `width` is `widest`.

A blueprint may set its own `layouts` or `settings`; either replaces the
default rather than adding to it. To change the default settings for the
whole project, add `site/blueprints/fields/zeimoto-layout/settings.yml`.
Custom settings can still reuse the plugin's fields:

```yaml
settings:
  fields:
    width:
      extends: fields/zeimoto-layout/width
    anchor:
      extends: fields/zeimoto-layout/anchor
```

The row fields `rowtype` and `separatorsize` are added to every settings
blueprint as hidden fields, so blueprints never declare them. They are stored
in lowercase, as Kirby stores every settings key: a separator row saves
`rowtype: separator` and `separatorsize: <size>`, and content rows save
`rowtype: content`. Rows created by v0.3.1 and earlier may carry the camel-case
spelling; the plugin still reads it. The separator row's settings drawer
presents the separator size.

## Integration

The plugin owns the Panel field and row data. Public separator markup and
styling remain with the host's frontend/MDS layer. Install the plugin before
using `type: zeimoto-layout`. When a content row has an `anchor` setting, the
Duplicate action clears it on the new row so the original keeps its link.
Anchors must be unique within the field: a repeated anchor shows a notice
below the rows and fails the field's validation.

A host can reserve IDs that its own markup already uses, so no row anchor can
duplicate them. Set `zeimoto.layout.reservedAnchors` (default `[]`) in the
host config:

```php
"zeimoto.layout.reservedAnchors" => ["swup", "mds-faqs-title"],
```

A reserved anchor shows a notice below the rows and fails the field's
validation, in the same way as a repeated one.

## Development

Requires PHP 8.5 and Kirby 6. The plugin has no separate asset build; its root
Panel entry is ready to load. Develop in the plugin's own clone, linked into the
kit with `npm run plugins:link`, and set `ZEIMOTO_KIT_DIR` to the kit root for the
formatter launcher. From the kit root:

```sh
node tools/check-style.mjs --plugin site/plugins/zeimoto-layout
ZEIMOTO_TEST_AUTOLOAD="$PWD/vendor/autoload.php" php vendor/bin/phpunit -c site/plugins/zeimoto-layout/phpunit.xml
node --test site/plugins/zeimoto-layout/tests/panel.test.mjs
```

Panel text lives in `languages/blueprints/en.php`. The contract tests fail when
blueprint text is a literal string or names a key that does not resolve, or when
a toggle's text uses a Kirby core key instead of a plugin key.
