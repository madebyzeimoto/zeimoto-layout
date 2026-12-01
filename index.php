<?php
// ==========================================================
// Plugins :: zeimoto :: Layout
// ==========================================================
//
// Extends Kirby's layout editor with non-content layout rows,
// initially separators.
//
// ==========================================================

declare(strict_types=1);

use Zeimoto\Layout\LayoutField;

$flatten = require __DIR__ . "/languages/flatten-blueprint-translations.php";

load([
  LayoutField::class => "src/LayoutField.php",
], __DIR__);

Kirby::plugin("zeimoto/layout", [
  "fields" => [
    "zeimoto-layout" => LayoutField::class,
  ],
  "translations" => [
    "en" => $flatten(require __DIR__ . "/languages/blueprints/en.php"),
  ],
]);
