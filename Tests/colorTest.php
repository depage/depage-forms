<?php

use PHPUnit\Framework\TestCase;
use Depage\HtmlForm\Elements\Color;
use Depage\HtmlForm\Validators\Validator;

/**
 * Tests for the color input element and validator.
 **/
class colorTest extends TestCase
{
    protected $form;

    // {{{ setUp()
    public function setUp(): void
    {
        $this->form = new nameTestForm();
    }
    // }}}

    // {{{ testFactory()
    /**
     * The color validator is selected automatically by the element type.
     **/
    public function testFactory()
    {
        $this->assertInstanceOf(
            '\\Depage\\HtmlForm\\Validators\\Color',
            Validator::factory('Color')
        );
    }
    // }}}

    // {{{ testNormalizeColor()
    /**
     * Valid colors without leading # receive one.
     **/
    public function testNormalizeColor()
    {
        $this->assertSame('#ff9933', \Depage\HtmlForm\Validators\Color::normalizeColor('ff9933'));
        $this->assertSame('#f93', \Depage\HtmlForm\Validators\Color::normalizeColor('f93'));
        $this->assertSame('#ff993380', \Depage\HtmlForm\Validators\Color::normalizeColor('ff993380'));
        $this->assertSame('#ff9933', \Depage\HtmlForm\Validators\Color::normalizeColor('#ff9933'));
        $this->assertSame('', \Depage\HtmlForm\Validators\Color::normalizeColor(''));
        $this->assertSame('invalid', \Depage\HtmlForm\Validators\Color::normalizeColor('invalid'));
    }
    // }}}

    // {{{ testValidate()
    /**
     * Valid and invalid color values.
     **/
    public function testValidate()
    {
        $validator = Validator::factory('Color');

        $this->assertTrue($validator->validate('#ff9933'));
        $this->assertTrue($validator->validate('ff9933'));
        $this->assertTrue($validator->validate('#f93'));
        $this->assertTrue($validator->validate('f93'));
        $this->assertTrue($validator->validate('#ff993380'));
        $this->assertTrue($validator->validate('ff993380'));

        $this->assertTrue($validator->validate('aaaaaa'));
        $this->assertSame('#aaaaaa', \Depage\HtmlForm\Validators\Color::normalizeColor('aaaaaa'));
        $this->assertFalse($validator->validate('zzzzzz'));
        $this->assertFalse($validator->validate('ggg'));
        $this->assertFalse($validator->validate('#12'));
        $this->assertFalse($validator->validate('rgb(255, 153, 51)'));
    }
    // }}}

    // {{{ testElementNormalize()
    /**
     * The color element normalizes missing # before validation.
     **/
    public function testElementNormalize()
    {
        $color = new Color('textName', ['alpha' => true], $this->form);

        $color->setValue('ff993380');

        $this->assertSame('#ff993380', $color->getValue());
        $this->assertTrue($color->validate());
    }
    // }}}

    // {{{ testElementInvalid()
    /**
     * Invalid colors remain invalid.
     **/
    public function testElementInvalid()
    {
        $color = new Color('textName', ['alpha' => true], $this->form);

        $color->setValue('ggg');

        $this->assertSame('ggg', $color->getValue());
        $this->assertFalse($color->validate());
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
