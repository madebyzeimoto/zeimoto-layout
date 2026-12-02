<?php
// ==========================================================
// Languages :: Layout :: Blueprints :: English
// ==========================================================
//
// Defines the Layout plugin's English Panel text.
//
// ==========================================================

declare(strict_types=1);

return [
  "error" => [
    "zeimoto-layout" => [
      "validation" => [
        "anchor" => 'The anchor "{anchor}" is used by more than one layout.',
      ],
    ],
  ],
  "zeimoto-layout" => [
    "fields" => [
      "anchor" => "Anchor",
      "anchor-help" => "A lowercase ID used for linking directly to this section.",
      "bleed" => "Bleed",
      "width" => [
        "label" => "Width",
        "options" => [
          "narrowest" => "Narrowest",
          "narrower" => "Narrower",
          "narrow" => "Narrow",
          "base" => "Base",
          "wide" => "Wide",
          "wider" => "Wider",
          "widest" => "Widest",
        ],
      ],
    ],
    "separator" => "Separator",
    "size" => "Size",
    "sizes" => [
      "smallest" => "Smallest",
      "smaller" => "Smaller",
      "small" => "Small",
      "base" => "Base",
      "large" => "Large",
      "larger" => "Larger",
      "largest" => "Largest",
    ],
  ],
];
