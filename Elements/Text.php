<?php

/**
 * @file    Elements/Text.php
 * @brief   text input element
 *
 * @author Frank Hellenkamp <jonas@depage.net>
 * @author Sebastian Reinhold <sebastian@bitbernd.de>
 **/

namespace Depage\HtmlForm\Elements;

use Depage\HtmlForm\Abstracts;

/**
 * @brief HTML text input type.
 *
 * Class for the HTML input-type "text".
 *
 * Usage
 * -----
 *
 * @code
    <?php
        $form = new Depage\HtmlForm\HtmlForm('myform');

        // add a text field
        $form->addText('food', array(
            'label' => 'Favourite food',
        ));

        // process form
        $form->process();

        // Display the form.
        echo ($form);
    @endcode
 **/
class Text extends Abstracts\Input
{
    // {{{ variables
    /**
     * @brief HTML placeholder attribute
     **/
    protected $placeholder;

    /**
     * @brief wether to normalize unicode strings or not
     **/
    protected $normalize;

    /**
     * @brief HTML maxlength attribute
     **/
    protected $maxlength = false;

    /**
     * @brief HTML list
     **/
    protected $list = false;
    // }}}

    // {{{ __construct()
    /**
     * @brief   text class constructor
     *
     * @param  string $name       element name
     * @param  array  $parameters element parameters, HTML attributes, validator specs etc.
     * @param  object $form       parent form object
     * @return void
     **/
    public function __construct($name, $parameters, $form)
    {
        parent::__construct($name, $parameters, $form);

        $this->list = (isset($parameters['list']) && is_array($parameters['list'])) ? $parameters['list'] : false;
    }
    // }}}

    // {{{ setDefaults()
    /**
     * @brief   collects initial values across subclasses
     *
     * The constructor loops through these and creates settable class
     * attributes at runtime. It's a compact mechanism for initialising
     * a lot of variables.
     *
     * @return void
     **/
    protected function setDefaults(): void
    {
        parent::setDefaults();

        // textClass elements have values of type string
        $this->defaults['defaultValue'] = '';
        $this->defaults['placeholder']  = false;
        $this->defaults['maxlength']    = false;
        $this->defaults['normalize']    = true;
    }
    // }}}

    // {{{ __toString()
    /**
     * @brief   Renders element to HTML.
     *
     * @return string HTML rendered element
     **/
    public function __toString(): string
    {
        $value              = $this->htmlValue();
        $type               = $this->htmlInputType();
        $inputAttributes    = $this->htmlInputAttributes();
        $marker             = $this->htmlMarker();
        $label              = $this->htmlLabel();
        $list               = $this->htmlList();
        $wrapperAttributes  = $this->htmlWrapperAttributes();
        $errorMessage       = $this->htmlErrorMessage();
        $helpMessage        = $this->htmlHelpMessage();

        return "<p {$wrapperAttributes}>"
            . "<label>"
                . "<span class=\"depage-label\">{$label}{$marker}</span>"
                . "<input name=\"{$this->name}\" type=\"{$type}\"{$inputAttributes} value=\"{$value}\">"
                . $list
            . "</label>"
            . $errorMessage
            . $helpMessage
        . "</p>\n";
    }
    // }}}

    // {{{ htmlInputType()
    /**
     * @brief   Returns the HTML input type attribute.
     *
     * Subclasses can override this to render a different input type
     * than the one derived from the class name, without changing the
     * wrapper class (which stays derived from the element type).
     *
     * @return string $type HTML input type
     **/
    protected function htmlInputType(): string
    {
        return strtolower($this->type);
    }
    // }}}

    // {{{ htmlList()
    /**
     * @brief   Renders HTML datalist
     *
     * @param  array  $options datalist
     * @return string $htmlList   rendered HTML datalist
     **/
    protected function htmlList(?array $options = null, array|string|null $value = null): string
    {
        if ($this->list && is_array($this->list)) {
            $formName   = $this->htmlFormName();
            $options    = $this->htmlEscape($this->list);

            $htmlList = "<datalist id=\"{$formName}-{$this->name}-list\">";

            foreach ($options as $index => $option) {
                // associative arrays have index as value
                if (is_int($index)) {
                    $htmlList .= "<option value=\"{$option}\">";
                } else {
                    $htmlList .= "<option value=\"{$index}\" label=\"{$option}\">";
                }
            }

            $htmlList .= "</datalist>";
        } else {
            $htmlList = "";
        }

        return $htmlList;
    }
    // }}}

    // {{{ htmlInputAttributes()
    /**
     * @brief renders text element specific HTML attributes
     *
     * @return string $attributes rendered HTML attributes
     **/
    protected function htmlInputAttributes(): string
    {
        $attributes = parent::htmlInputAttributes();

        if ($this->maxlength) {
            $attributes .= ' maxlength="' . $this->htmlEscape((string) $this->maxlength) . '"';
        }
        if ($this->placeholder) {
            $attributes .= ' placeholder="' . $this->htmlEscape((string) $this->placeholder) . '"';
        }
        if ($this->list) {
            $attributes .= " list=\"{$this->formName}-{$this->name}-list\"";
        }

        $attributes .= $this->validator->getPatternAttribute();

        return $attributes;
    }
    // }}}

    // {{{ typeCastValue()
    /**
     * @brief   Converts value to element specific type.
     *
     * @return void
     **/
    protected function typeCastValue(): void
    {
        // strip control characters
        $this->value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $this->value);

        if ($this->normalize && class_exists("\\Normalizer")) {
            $this->value = \Normalizer::normalize($this->value);
        }
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
