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

use Kirby\Exception\InvalidArgumentException;
use Kirby\Form\Field\LayoutField as NativeLayoutField;
use Kirby\Toolkit\Str;

final class LayoutField extends NativeLayoutField
{
  private const array SEPARATOR_SIZES = ["smallest", "smaller", "small", "base", "large", "larger", "largest"];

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

        foreach ($value as $layout) {
          $attrs = $layout["attrs"] ?? [];

          if (($attrs["rowtype"] ?? $attrs["rowType"] ?? null) === "separator") {
            continue;
          }

          $anchor = trim((string) ($attrs["anchor"] ?? ""));

          if ($anchor === "") {
            continue;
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
