<?php
// ==========================================================
// Tests :: Layout Contracts
// ==========================================================
//
// Verifies the public field registration and native inheritance contract.
//

declare(strict_types=1);

namespace Zeimoto\Layout\Tests;

use Kirby\Form\Field;
use Kirby\Form\Field\LayoutField;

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
}
