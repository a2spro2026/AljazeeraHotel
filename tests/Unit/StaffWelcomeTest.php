<?php

namespace Tests\Unit;

use App\Support\StaffWelcome;
use PHPUnit\Framework\TestCase;

class StaffWelcomeTest extends TestCase
{
    public function test_login_hint_changes_with_selected_status(): void
    {
        $this->assertStringContainsString('Réception', StaffWelcome::loginHint('reception'));
        $this->assertStringContainsString('House Keeping', StaffWelcome::loginHint('housekeeping'));
        $this->assertNotSame(
            StaffWelcome::loginHint('reception'),
            StaffWelcome::loginHint('direction')
        );
    }
}
