<?php

/**
 * @file    Elements/Color.php
 * @brief   color input element
 **/

namespace Depage\HtmlForm\Elements;

/**
 * @brief   HTML color input type.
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
 *
 * @todo    dummy - no validator implemented yet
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
