<?php

/**
 * @file    Elements/Color.php
 * @brief   color input element
 **/

namespace Depage\HtmlForm\Elements;

/**
 * @brief   HTML color input type.
 *
 * Without the alpha option the element renders a native
 * `<input type="color">`, which is limited to opaque colors. With
 * `'alpha' => true` it renders an editable text input instead, so
 * colors with transparency (e.g. `#ff993380`) can be stored. The CMS
 * attaches a color picker (spectrum) to both variants.
 *
 * Usage
 * -----
 *
 * @code
    <?php
        $form = new Depage\HtmlForm\HtmlForm('myform');

        // add a color field
        $form->addColor('favcolor', array(
            'label' => 'Favourite color',
        ));

        // add a color field with alpha/transparency support
        $form->addColor('overlay', array(
            'label' => 'Overlay color',
            'alpha' => true,
        ));
    @endcode
 **/
class Color extends Text
{
    // {{{ variables
    /**
     * @brief wether to allow alpha/transparency for the color
     **/
    protected $alpha;
    // }}}

    // {{{ setDefaults()
    /**
     * @brief   collects initial values across subclasses
     *
     * @return void
     **/
    protected function setDefaults(): void
    {
        parent::setDefaults();

        $this->defaults['alpha'] = false;
    }
    // }}}

    // {{{ typeCastValue()
    /**
     * @brief   Converts value into element specific type.
     *
     * @return void
     **/
    protected function typeCastValue(): void
    {
        parent::typeCastValue();

        $this->value = \Depage\HtmlForm\Validators\Color::normalizeColor($this->value);
    }
    // }}}

    // {{{ htmlInputType()
    /**
     * @brief   Returns the HTML input type attribute.
     *
     * Colors with alpha are rendered as text inputs, because native
     * color inputs silently drop the alpha channel of their value.
     *
     * @return string $type HTML input type
     **/
    protected function htmlInputType(): string
    {
        if ($this->alpha) {
            return 'text';
        }

        return parent::htmlInputType();
    }
    // }}}

    // {{{ htmlInputAttributes()
    /**
     * @brief renders color element specific HTML attributes
     *
     * @return string $attributes rendered HTML attributes
     **/
    protected function htmlInputAttributes(): string
    {
        $attributes = parent::htmlInputAttributes();

        if ($this->alpha) {
            $attributes .= ' data-alpha="true"';
        }

        return $attributes;
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
