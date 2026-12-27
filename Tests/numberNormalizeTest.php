<?php

use PHPUnit\Framework\TestCase;
use Depage\HtmlForm\Elements\Number;

/**
 * Tests for the canonical number form — Number::normalizeValue().
 *
 * The value a number is stored in reads the same in every locale:
 * dot decimal, no thousand marks — the form the number widgets write
 * their value back in. The heuristic reads user input the way the
 * element's typeCastValue() always did.
 **/
class numberNormalizeTest extends TestCase
{
    // {{{ canonical values stay
    /**
     * a value already in the canonical form comes back unchanged
     **/
    public function testCanonicalValuesStay()
    {
        $cases = [
            "integer" => ["66", "66"],
            "dot decimal" => ["144.5", "144.5"],
            "trailing zero" => ["144.50", "144.5"],
            "negative" => ["-5", "-5"],
            "zero" => ["0", "0"],
            "decimal fraction" => ["0.5", "0.5"],
            "plus sign" => ["+5", "5"],
            "leading zeros" => ["007", "7"],
            "int value" => [7331, "7331"],
            "float value" => [144.5, "144.5"],
        ];

        foreach ($cases as $name => [$value, $expected]) {
            $this->assertSame($expected, Number::normalizeValue($value), $name);
        }
    }
    // }}}

    // {{{ foreign formats normalize
    /**
     * a value in a foreign format comes back in the canonical form
     **/
    public function testForeignFormatsNormalize()
    {
        $cases = [
            "comma decimal" => ["144,50", "144.5"],
            "german format" => ["1.234,56", "1234.56"],
            "english format" => ["1,234.56", "1234.56"],
            "thousand marks" => ["1.234.567", "1234567"],
            "comma thousand marks" => ["12,34,567", "1234567"],
            "space thousand mark" => ["1 234,56", "1234.56"],
            "a lone comma is the decimal mark" => ["1,234", "1.234"],
        ];

        foreach ($cases as $name => [$value, $expected]) {
            $this->assertSame($expected, Number::normalizeValue($value), $name);
        }
    }
    // }}}

    // {{{ no number
    /**
     * a value that is no number at all comes back null
     **/
    public function testNoNumber()
    {
        $cases = [
            "letters" => "abc",
            "unit attached" => "144,50 €",
            "currency sign" => "50€",
            "empty" => "",
            "whitespace" => " ",
            "exponent" => "1e5",
            "array" => ["1", "2"],
        ];

        foreach ($cases as $name => $value) {
            $this->assertNull(Number::normalizeValue($value), $name);
        }
    }
    // }}}
}