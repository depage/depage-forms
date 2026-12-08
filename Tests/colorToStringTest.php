<?php

use PHPUnit\Framework\TestCase;
use Depage\HtmlForm\Elements\Color;

/**
 * Tests for color element rendering.
 **/
class colorToStringTest extends TestCase
{
    protected $form;

    // {{{ setUp()
    public function setUp(): void
    {
        $this->form = new nameTestForm();
    }
    // }}}

    // {{{ testValue()
    /**
     * Element with default setup has no alpha attribute.
     **/
    public function testValue()
    {
        $expected = '<p id="formName-textName" class="input-color" data-errormessage="Please enter valid data">'
            . '<label>'
                . '<span class="depage-label">textName</span>'
                . '<input name="textName" type="color" value="#ff9933">'
            . '</label>'
        . '</p>' . "\n";

        $color = new Color('textName', [], $this->form);
        $color->setValue('#ff9933');
        $this->assertEquals($expected, $color->__toString());
    }
    // }}}

    // {{{ testAlpha()
    /**
     * Element with alpha option renders a text input, because native
     * color inputs would drop the alpha channel of the value.
     **/
    public function testAlpha()
    {
        $expected = '<p id="formName-textName" class="input-color" data-errormessage="Please enter valid data">'
            . '<label>'
                . '<span class="depage-label">textName</span>'
                . '<input name="textName" type="text" data-alpha="true" value="#ff993380">'
            . '</label>'
        . '</p>' . "\n";

        $color = new Color('textName', [
            'alpha' => true,
        ], $this->form);
        $color->setValue('#ff993380');
        $this->assertEquals($expected, $color->__toString());
    }
    // }}}

    // {{{ testNormalize()
    /**
     * Values without leading # are normalized before rendering.
     **/
    public function testNormalize()
    {
        $expected = '<p id="formName-textName" class="input-color" data-errormessage="Please enter valid data">'
            . '<label>'
                . '<span class="depage-label">textName</span>'
                . '<input name="textName" type="text" data-alpha="true" value="#ff993380">'
            . '</label>'
        . '</p>' . "\n";

        $color = new Color('textName', [
            'alpha' => true,
        ], $this->form);
        $color->setValue('ff993380');
        $this->assertEquals($expected, $color->__toString());
    }
    // }}}
}
/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
