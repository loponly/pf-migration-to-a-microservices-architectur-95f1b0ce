<?php

namespace Tests\Unit;

use App\Services\AclAdapter;
use PHPUnit\Framework\TestCase;

class AclAdapterUnitTest extends TestCase
{
    public function test_validate_rejects_short_token(): void
    {
        $a = new AclAdapter();
        $this->assertFalse($a->validateLegacyToken('abc', 'passport'));
    }

    public function test_validate_rejects_unknown_legacy_type(): void
    {
        $a = new AclAdapter();
        $this->assertFalse($a->validateLegacyToken('long-enough-token', 'unknown-type'));
    }

    public function test_validate_accepts_long_passport_token(): void
    {
        $a = new AclAdapter();
        $this->assertTrue($a->validateLegacyToken('long-enough-token', 'passport'));
    }

    public function test_derive_subject_is_deterministic(): void
    {
        $a = new AclAdapter();
        $s1 = $a->deriveSubject('legacy-token-1234', 'sanctum');
        $s2 = $a->deriveSubject('legacy-token-1234', 'sanctum');
        $this->assertSame($s1, $s2);
        $this->assertStringStartsWith('legacy:sanctum:', $s1);
    }
}
