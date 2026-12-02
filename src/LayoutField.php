<?php
// ==========================================================
// Plugins :: zeimoto :: Layout :: Field
// ==========================================================
//
// Extends Kirby's native layout field for non-content layout rows.
//
// ==========================================================

declare(strict_types=1);

namespace Zeimoto\Layout;

use Kirby\Blueprint\Blueprint;
use Kirby\Cms\Fieldset;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Form\Field\LayoutField as NativeLayoutField;
use Kirby\Toolkit\Str;

final class LayoutField extends NativeLayoutField
{
  private const array SEPARATOR_SIZES = ["smallest", "smaller", "small", "base", "large", "larger", "largest"];

  protected array|null $layouts = ["1/1", "1/2, 1/2", "1/3, 1/3, 1/3"];

  // A blueprint name, not an array: Kirby merges array props into array
  // defaults, so a host's own settings would otherwise keep these fields.
  protected array|string|null $settings = "fields/zeimoto-layout/settings";

  public function props(): array
  {
    return [
      ...parent::props(),
      "reservedAnchors" => $this->reservedAnchors(),
      "separatorSizes" => self::SEPARATOR_SIZES,
    ];
  }

  public function reservedAnchors(): array
  {
    $anchors = array_map(
      fn(mixed $anchor): string => trim((string) $anchor),
      (array) $this->kirby()->option("zeimoto.layout.reservedAnchors", []),
    );

    return array_values(array_unique(array_filter($anchors, fn(string $anchor): bool => $anchor !== "")));
  }

  public function settings(): Fieldset|null
  {
    if (isset($this->settingsFieldset)) {
      return $this->settingsFieldset;
    }

    // Kirby stores only the attrs its settings declare, so the row fields
    // are always added; they replace any host field with the same name.
    $rowFields = [
      "rowtype" => ["type" => "hidden", "default" => "content"],
      "separatorsize" => ["type" => "hidden", "default" => "base"],
    ];
    $withRowFields = fn(array $fields): array => [
      ...array_filter(
        $fields,
        fn(string|int $name): bool => !isset($rowFields[strtolower((string) $name)]),
        ARRAY_FILTER_USE_KEY,
      ),
      ...$rowFields,
    ];

    $settings = Blueprint::extend($this->settings ?? []);

    if (($settings["tabs"] ?? []) !== []) {
      $tab = array_key_first($settings["tabs"]);
      $settings["tabs"][$tab]["fields"] = $withRowFields($settings["tabs"][$tab]["fields"] ?? []);
    } else {
      $settings["fields"] = $withRowFields($settings["fields"] ?? []);
    }

    $this->settings = $settings;

    return parent::settings();
  }

  public function pasteLayouts(array $layouts): array
  {
    $rows = [];

    foreach ($layouts as $layout) {
      $attrs = $layout["attrs"] ?? [];
      $rowType = $attrs["rowtype"] ?? $attrs["rowType"] ?? null;

      if ($rowType === "separator" && ($layout["columns"] ?? []) === []) {
        $size = $attrs["separatorsize"] ?? $attrs["separatorSize"] ?? "base";
        $rows[] = [
          "attrs" => [
            "rowtype" => "separator",
            "separatorsize" => in_array($size, self::SEPARATOR_SIZES, true) ? $size : "base",
          ],
          "columns" => [],
          "id" => Str::uuid(),
        ];
        continue;
      }

      foreach (parent::pasteLayouts([$layout]) as $row) {
        $rows[] = $row;
      }
    }

    return $rows;
  }

  public function validations(): array
  {
    return [
      ...parent::validations(),
      "anchors" => function (array $value): bool {
        $anchors = [];
        $reserved = $this->reservedAnchors();

        foreach ($value as $layout) {
          $attrs = $layout["attrs"] ?? [];

          if (($attrs["rowtype"] ?? $attrs["rowType"] ?? null) === "separator") {
            continue;
          }

          $anchor = trim((string) ($attrs["anchor"] ?? ""));

          if ($anchor === "") {
            continue;
          }

          if (in_array($anchor, $reserved, true)) {
            throw new InvalidArgumentException(
              key: "zeimoto-layout.validation.reserved-anchor",
              data: ["anchor" => $anchor],
            );
          }

          if (isset($anchors[$anchor])) {
            throw new InvalidArgumentException(
              key: "zeimoto-layout.validation.anchor",
              data: ["anchor" => $anchor],
            );
          }

          $anchors[$anchor] = true;
        }

        return true;
      },
    ];
  }
}
