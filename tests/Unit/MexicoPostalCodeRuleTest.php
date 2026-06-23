<?php

namespace Tests\Unit;

use App\Rules\MexicoPostalCodeRule;
use PHPUnit\Framework\TestCase;

class MexicoPostalCodeRuleTest extends TestCase
{
    private function fails(string $value): bool
    {
        $failed = false;
        (new MexicoPostalCodeRule)->validate('codigo_postal', $value, function () use (&$failed) {
            $failed = true;
        });

        return $failed;
    }

    /** @test */
    public function acepta_codigo_postal_dentro_de_rango_valido()
    {
        $this->assertFalse($this->fails('01210'));
        $this->assertFalse($this->fails('44100'));
    }

    /** @test */
    public function rechaza_codigo_postal_con_menos_de_5_digitos()
    {
        $this->assertTrue($this->fails('1234'));
    }

    /** @test */
    public function rechaza_codigo_postal_fuera_de_rango()
    {
        $this->assertTrue($this->fails('00000'));
    }
}
