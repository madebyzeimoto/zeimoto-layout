<?php
// ==========================================================
// Tests :: Layout Bootstrap
// ==========================================================
//
// Boots Kirby and the disposable plugin fixture for the test suite.
//

declare(strict_types=1);

$autoload = getenv("ZEIMOTO_TEST_AUTOLOAD") ?: dirname(__DIR__) . "/vendor/autoload.php";
require dirname($autoload, 2) . "/kirby/bootstrap.php";
require __DIR__ . "/PluginTestCase.php";

\Kirby\Cms\App::$enableWhoops = false;
