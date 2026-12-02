# zeimoto Layout

`zeimoto/layout` extends Kirby's native layout field with non-content layout
rows. Its first row type is `separator`, which exposes a size setting and no
editable blocks. Row order determines the separator's position. Copying and
pasting a layout field preserves separator order and size.

## Blueprint usage

```yaml
type: zeimoto-layout
layouts:
  - "1/1"
  - "1/2, 1/2"
fieldsets:
  - lead
  - quote
settings:
  fields:
    rowType:
      type: hidden
      default: content
    separatorSize:
      type: select
      options:
        smallest: Smallest
        smaller: Smaller
        small: Small
        base: Base
        large: Large
        larger: Larger
        largest: Largest
      default: base
```

The host may keep `rowType` and `separatorSize` in the settings blueprint;
the Panel hides them from ordinary content-layout settings and presents the
separator size in the separator row's settings drawer.

## Integration

The plugin owns the Panel field and row data. Public separator markup and
styling remain with the host's frontend/MDS layer. Install the plugin before
using `type: zeimoto-layout`. When a content row has an `anchor` setting, the
Duplicate action clears it on the new row so the original keeps its link.
Anchors must be unique within the field: a repeated anchor shows a notice
below the rows and fails the field's validation.

## Development

Requires PHP 8.5 and Kirby 6. The plugin has no separate asset build; its root
Panel entry is ready to load. From the kit root:

```sh
node tools/check-style.mjs --plugin site/plugins/zeimoto-layout
ZEIMOTO_TEST_AUTOLOAD="$PWD/vendor/autoload.php" php vendor/bin/phpunit -c site/plugins/zeimoto-layout/phpunit.xml
node --test site/plugins/zeimoto-layout/tests/panel.test.mjs
```
