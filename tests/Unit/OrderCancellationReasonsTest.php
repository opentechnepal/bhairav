<?php

namespace Tests\Unit;

use App\Support\OrderCancellationReasons;
use PHPUnit\Framework\TestCase;

class OrderCancellationReasonsTest extends TestCase
{
    public function test_build_note_without_details(): void
    {
        $this->assertSame('Cancelled by customer', OrderCancellationReasons::buildNote(null, null));
    }

    public function test_build_note_with_preset_and_custom_note(): void
    {
        $note = OrderCancellationReasons::buildNote('changed_mind', 'Will reorder later');

        $this->assertSame('Cancelled by customer: Changed my mind — Will reorder later', $note);
    }
}
