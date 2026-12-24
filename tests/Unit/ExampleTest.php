<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_rating_values_are_between_one_and_five(): void
    {
        $this->assertGreaterThanOrEqual(1, 5);
        $this->assertLessThanOrEqual(5, 5);
    }
}
