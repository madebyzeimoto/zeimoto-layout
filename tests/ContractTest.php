<?php
// ==========================================================
// Tests :: Layout Contracts
// ==========================================================
//
// Verifies the public field registration, native inheritance, defaults,
// row settings, translations, paste and anchor validation contracts.
//

declare(strict_types=1);

namespace Zeimoto\Layout\Tests;

use Kirby\Data\Json;
use Kirby\Data\Yaml;
use Kirby\Form\Field;
use Kirby\Form\Field\LayoutField;
use Kirby\Toolkit\I18n;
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

  public function testDefaultsProvideLayoutsAndRowSettings(): void
  {
    $this->app();
    $field = new ZeimotoLayoutField(name: "layout");
    $fields = $field->settings()->fields();

    self::assertSame([["1/1"], ["1/2", "1/2"], ["1/3", "1/3", "1/3"]], $field->layouts());
    self::assertSame(["width", "bleed", "anchor", "rowtype", "separatorsize"], array_keys($fields));
    self::assertSame("select", $fields["width"]["type"]);
    self::assertSame(["*" => "zeimoto-layout.fields.width.label"], $fields["width"]["label"]);
    self::assertSame(
      ["narrowest", "narrower", "narrow", "base", "wide", "wider", "widest"],
      array_keys($fields["width"]["options"]),
    );
    self::assertSame("toggle", $fields["bleed"]["type"]);
    self::assertSame(["width" => "widest"], $fields["bleed"]["when"]);
    self::assertSame("^[a-z][a-z0-9-]*$", $fields["anchor"]["pattern"]);
    self::assertSame(["smallest", "smaller", "small", "base", "large", "larger", "largest"], $field->props()["separatorSizes"]);
  }

  public function testBlueprintTranslationKeysExist(): void
  {
    $translations = (require dirname(__DIR__) . "/languages/flatten-blueprint-translations.php")(
      require dirname(__DIR__) . "/languages/blueprints/en.php",
    );
    $keys = [];
    foreach (glob(dirname(__DIR__) . "/blueprints/fields/*.yml") as $file) {
      $blueprint = Yaml::read($file);
      array_walk_recursive($blueprint, function (mixed $value, string|int $key) use (&$keys): void {
        if ($key === "*") {
          $keys[] = $value;
        }
      });
    }

    self::assertNotEmpty($keys);
    self::assertSame([], array_values(array_diff($keys, array_keys($translations))));
  }

  public function testRowFieldsReplaceHostFieldsAndJoinTheFirstTab(): void
  {
    $this->app();
    $fields = new ZeimotoLayoutField(name: "layout", settings: [
      "fields" => ["rowType" => ["type" => "text"], "separatorSize" => ["type" => "select"], "theme" => ["type" => "text"]],
    ])->settings()->fields();
    $tabs = new ZeimotoLayoutField(name: "layout", settings: [
      "tabs" => ["main" => ["fields" => ["theme" => ["type" => "text"]]], "more" => ["fields" => ["note" => ["type" => "text"]]]],
    ])->settings()->tabs();

    self::assertSame(["theme", "rowtype", "separatorsize"], array_keys($fields));
    self::assertSame("hidden", $fields["rowtype"]["type"]);
    self::assertSame("hidden", $fields["separatorsize"]["type"]);
    self::assertSame(["theme", "rowtype", "separatorsize"], array_keys($tabs["main"]["fields"]));
    self::assertSame(["note"], array_keys($tabs["more"]["fields"]));
  }

  public function testSeparatorAttrsAreStoredWithoutHostSettings(): void
  {
    $this->app();
    $stored = json_decode(new ZeimotoLayoutField(name: "layout")->fill([
      ["id" => "separator", "attrs" => ["rowtype" => "separator", "separatorsize" => "large"], "columns" => []],
    ])->toStoredValue(), true);

    self::assertSame("separator", $stored[0]["attrs"]["rowtype"]);
    self::assertSame("large", $stored[0]["attrs"]["separatorsize"]);
  }

  public function testMixedPasteKeepsSeparatorsAndFiltersUnsupportedLayouts(): void
  {
    $this->app();
    $field = new ZeimotoLayoutField(name: "layout", props: ["layouts" => ["1/1"]]);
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
    $errors = fn(array $rows): array => new ZeimotoLayoutField(name: "layout", layouts: ["1/1"], settings: [
      "fields" => ["anchor" => ["type" => "text"]],
    ])
      ->fill($rows)
      ->errors();

    self::assertSame(
      ["anchors" => 'The anchor "overview" is used by more than one row.'],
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

  public function testReservedAnchorsFailValidation(): void
  {
    $this->app(["zeimoto.layout.reservedAnchors" => [" swup ", "swup", "", "mds-faqs-title"]]);
    $field = fn(array $rows = []): ZeimotoLayoutField => new ZeimotoLayoutField(name: "layout", layouts: ["1/1"], settings: [
      "fields" => ["anchor" => ["type" => "text"]],
    ])->fill($rows);
    $row = fn(string $id, string $anchor): array => [
      "id" => $id,
      "attrs" => ["anchor" => $anchor],
      "columns" => [["id" => $id . "-column", "width" => "1/1", "blocks" => []]],
    ];

    self::assertSame(["swup", "mds-faqs-title"], $field()->props()["reservedAnchors"]);
    self::assertSame(
      ["anchors" => 'The anchor "swup" is reserved by the site. Choose another.'],
      $field([$row("first", "swup")])->errors(),
    );
    self::assertSame([], $field([
      $row("first", "overview"),
      ["id" => "separator", "attrs" => ["rowtype" => "separator", "anchor" => "swup"], "columns" => []],
    ])->errors());
  }

  public function testReservedAnchorsDefaultToNone(): void
  {
    $this->app();

    self::assertSame([], new ZeimotoLayoutField(name: "layout")->props()["reservedAnchors"]);
  }

  public function testBlueprintTextUsesTranslationKeys(): void
  {
    $app = $this->app();
    $core = Json::read($app->root("i18n:translations") . "/en.json");
    $properties = ["label", "title", "name", "help", "placeholder", "empty", "text"];
    // Children of these keys are names chosen by the blueprint, not properties.
    $names = ["fields", "tabs", "columns", "sections", "fieldsets", "options"];
    $problems = [];
    $check = function (string $file, string $key, mixed $value, bool $toggle = false) use (&$check, &$problems, $core): void {
      // A toggle's text is a list of two values, each translated separately.
      if ($key === "text" && is_array($value) && array_is_list($value)) {
        foreach ($value as $item) {
          $check($file, $key, $item, true);
        }
        return;
      }
      $text = is_array($value) && array_keys($value) === ["*"] ? $value["*"] : $value;
      // Kirby's words for a state can read wrongly beside the plugin's, such as
      // German "Gesperrt" for disabled, so the plugin owns both toggle words.
      if ($toggle && is_string($text) && array_key_exists($text, $core)) {
        $problems[] = $file . ": " . $key . " " . json_encode($value) . " is a Kirby core key";
        return;
      }
      if (!is_string($text) || I18n::translate($text, null, "en") === null) {
        $problems[] = $file . ": " . $key . " " . json_encode($value);
      }
    };
    $walk = function (array $data, string $file, bool $named = false) use (&$walk, $check, $properties, $names): void {
      foreach ($data as $key => $value) {
        if (!$named && in_array($key, $properties, true) && $value !== false) {
          $check($file, $key, $value);
          continue;
        }
        if (is_array($value)) {
          $walk($value, $file, !$named && in_array($key, $names, true));
        }
      }
    };
    $root = dirname(__DIR__) . "/blueprints";
    $files = 0;
    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
      if ($file->getExtension() === "yml") {
        $walk(Yaml::read($file->getPathname()), substr($file->getPathname(), strlen($root) + 1));
        $files++;
      }
    }

    self::assertGreaterThan(0, $files);
    self::assertSame([], $problems);
  }
}
