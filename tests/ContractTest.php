<?php
// ==========================================================
// Tests :: Layout Contracts
// ==========================================================
//
// Verifies the public field registration, native inheritance, paste
// and anchor validation contracts.
//

declare(strict_types=1);

namespace Zeimoto\Layout\Tests;

use Kirby\Form\Field;
use Kirby\Form\Field\LayoutField;
use Zeimoto\Layout\LayoutField as ZeimotoLayoutField;

final class ContractTest extends PluginTestCase
{
  public function testFieldIsRegistered(): void
  {
    $this->app();
    self::assertSame("Zeimoto\\Layout\\LayoutField", Field::resolve("zeimoto-layout"));
  }

  public function testPluginFieldExtendsNativeLayoutField(): void
  {
    $this->app();
    self::assertTrue(is_a(Field::resolve("zeimoto-layout"), LayoutField::class, true));
  }

  public function testMixedPasteKeepsSeparatorsAndFiltersUnsupportedLayouts(): void
  {
    $this->app();
    $field = new ZeimotoLayoutField(name: "sections", props: ["layouts" => ["1/1"]]);
    $rows = $field->pasteLayouts([
      ["id" => "first", "attrs" => ["anchor" => "overview"], "columns" => [["id" => "column", "width" => "1/1", "blocks" => []]]],
      ["id" => "separator", "attrs" => ["rowtype" => "separator", "separatorsize" => "large"], "columns" => []],
      ["id" => "unsupported", "attrs" => [], "columns" => [["width" => "1/2"]]],
      ["id" => "last", "attrs" => [], "columns" => [["width" => "1/1"]]],
    ]);

    self::assertCount(3, $rows);
    self::assertSame(["anchor" => "overview"], $rows[0]["attrs"]);
    self::assertNotSame("column", $rows[0]["columns"][0]["id"]);
    self::assertSame(["rowtype" => "separator", "separatorsize" => "large"], $rows[1]["attrs"]);
    self::assertSame([], $rows[1]["columns"]);
    self::assertNotSame("separator", $rows[1]["id"]);
    self::assertSame("1/1", $rows[2]["columns"][0]["width"]);
  }

  public function testRepeatedAnchorsFailValidation(): void
  {
    $this->app();
    $row = fn(string $id, array $attrs): array => [
      "id" => $id,
      "attrs" => $attrs,
      "columns" => [["id" => $id . "-column", "width" => "1/1", "blocks" => []]],
    ];
    $separator = ["id" => "separator", "attrs" => ["rowtype" => "separator", "anchor" => "overview"], "columns" => []];
    $errors = fn(array $rows): array => new ZeimotoLayoutField(name: "sections", props: ["layouts" => ["1/1"]])
      ->fill($rows)
      ->errors();

    self::assertSame(
      ["anchors" => 'The anchor "overview" is used by more than one layout.'],
      $errors([$row("first", ["anchor" => "overview"]), $row("second", ["anchor" => " overview "])]),
    );
    self::assertSame([], $errors([
      $row("first", ["anchor" => "overview"]),
      $row("second", ["anchor" => "details"]),
      $row("third", ["anchor" => ""]),
      $row("fourth", []),
      $separator,
    ]));
  }
}
