<?php

/**
 * @file    Validators/Validator.php
 * @brief   basic validator
 **/

namespace Depage\HtmlForm\Validators;

/**
 * @brief parent validator class
 *
 * Basic validator. Contaіns validator factory.
 **/
class Validator
{
    // {{{ variables
    /**
     * @brief log object
     **/
    protected $log;
    // }}}

    // {{{ __construct()
    /**
     * @brief   validator constructor
     *
     * Attaches error logging object to validator.
     *
     * @param  object $log error logging object
     * @return void
     **/
    public function __construct($log = null)
    {
        $this->log = $log;
    }
    // }}}

    // {{{ factory()
    /**
     * @brief   valdiator object factory
     *
     * Static validator object factory. Picks validator type depending on
     * $argument.
     *
     * @param  string $argument validator type or regular expression or closure
     * @param  object $log      error logging object
     * @return object validator object
     **/
    public static function factory($argument, $log = null)
    {
        if (!is_string($argument) && is_callable($argument, false)) {
            $closureValidator = new Closure($log);
            $closureValidator->setFunc($argument);

            return $closureValidator;
        } elseif (($argument[0] === '/') && ($argument[strlen($argument) - 1] === '/')) {
            $regExValidator = new RegEx($log);
            $regExValidator->setRegEx($argument);

            return $regExValidator;
        } else {
            $type = 'Depage\\HtmlForm\\Validators\\' . $argument;

            if (class_exists($type)) {
                return new $type($log);
            } else {
                return new Validator($log);
            }
        }
    }
    // }}}

    // {{{ validate()
    /**
     * @brief   default validator.
     *
     * Everything is valid. To be overriden in specific validator objects.
     *
     * @param  mixed $value      value to be validated
     * @param  array $parameters validation parameters
     * @return bool  validation result
     **/
    public function validate($value, $parameters = [])
    {
        return true;
    }
    // }}}

    // {{{ log()
    /**
     * @brief   error logging method
     *
     * @param  string $argument error message
     * @param  string $type     error type
     * @return void
     **/
    protected function log($argument, $type)
    {
        if (is_callable([$this->log, 'log'])) {
            $this->log->log($argument, $type);
        } else {
            error_log($argument);
        }
    }
    // }}}

    // {{{ getPatternAttribute()
    /**
     * @brief   returns validators' regular expression as HTML5 pattern attribute
     *
     * @return string HTML pattern attribute
     **/
    public function getPatternAttribute()
    {
        if (isset($this->regEx)) {
            return ' pattern="' . htmlspecialchars(self::toVModeRegex($this->regEx), ENT_QUOTES) . '"';
        }
    }
    // }}}

    // {{{ toVModeRegex()
    /**
     * @brief   converts a PCRE pattern to a pattern valid in the browser's
     *          HTML pattern attribute
     *
     * Browsers compile the pattern attribute with the JavaScript "v"
     * (unicodeSets) flag, which forbids unescaped "-" and the syntax
     * characters ( ) [ ] { } / inside character classes unless they form
     * valid escapes. This escapes them, keeping ranges (a-z) intact, so
     * that PHP's preg_match() and the browser validation behave the same.
     *
     * @param  string $regEx PHP regular expression including delimiters
     * @return string pattern valid in the HTML pattern attribute
     **/
    protected static function toVModeRegex($regEx)
    {
        $reserved = '()[]{}\/';

        // strip delimiters
        $pattern = $regEx;
        if ((mb_strlen($pattern) > 2) && (mb_substr($pattern, 0, 1) === '/')) {
            $pattern = mb_substr($pattern, 1, mb_strlen($pattern) - 2);
        }

        $out = "";
        $inClass = false;
        $first = false;    // nothing emitted in class yet (after [ or [^)
        $prev = null;      // last emitted class member: "char" | "esc" | "caret" | "range" | null

        for ($i = 0; $i < mb_strlen($pattern); $i++) {
            $c = mb_substr($pattern, $i, 1);

            // escape sequence: copy verbatim (\d, \w, \-, \., \p{...}, ...)
            if ($c === '\\') {
                if (($i + 1 < mb_strlen($pattern)) && in_array(mb_substr($pattern, $i + 1, 1), ['p', 'P'], true)) {
                    // property class \p{...} / \P{...}: copy the whole brace block verbatim
                    $j = $i + 2;
                    $depth = 0;
                    $block = '\\' . mb_substr($pattern, $i + 1, 1);
                    while ($j < mb_strlen($pattern)) {
                        $block .= mb_substr($pattern, $j, 1);
                        if (mb_substr($pattern, $j, 1) === '{') {
                            $depth++;
                        } elseif (mb_substr($pattern, $j, 1) === '}') {
                            $depth--;
                            if ($depth === 0) {
                                $j++;
                                break;
                            }
                        }
                        $j++;
                    }
                    $out .= $block;
                    $i = $j - 1;
                    if ($inClass) {
                        $prev = 'esc';
                        $first = false;
                    }
                    continue;
                }

                $out .= $c;
                if ($i + 1 < mb_strlen($pattern)) {
                    $i++;
                    $out .= mb_substr($pattern, $i, 1);
                }
                if ($inClass) {
                    $prev = 'esc';
                    $first = false;
                }
                continue;
            }

            if (!$inClass) {
                if ($c === '[') {
                    $inClass = true;
                    $first = true;
                    $prev = null;
                    $out .= $c;
                } else {
                    $out .= $c;
                }
                continue;
            }

            // ---- inside class ----

            if ($first) {
                if ($c === '^') {
                    $out .= '^';
                    $prev = 'caret';
                    // keep $first: a ] or - right after [^ is still literal
                } elseif ($c === '-') {
                    // a hyphen at the start of the class is a literal: escape it
                    $out .= '\\-';
                    $prev = 'esc';
                    $first = false;
                } elseif ($c === ']') {
                    // a ] right after [ or [^ is a literal: escape it
                    $out .= '\\]';
                    $prev = 'char';
                    $first = false;
                } else {
                    $out .= (strpos($reserved, $c) !== false) ? '\\' . $c : $c;
                    $prev = 'char';
                    $first = false;
                }
                continue;
            }

            if ($c === ']') {
                $out .= $c; // closing bracket
                $inClass = false;
                $prev = null;
                continue;
            }

            if ($c === '-') {
                $next = ($i + 1 < mb_strlen($pattern)) ? mb_substr($pattern, $i + 1, 1) : null;
                $endpointOk =
                    ($next !== null) &&
                    ($next !== ']') &&
                    !(($next === '\\') && (($i + 2 < mb_strlen($pattern)) && (mb_substr($pattern, $i + 2, 1) === ']')));

                if (($prev === 'char') && $endpointOk) {
                    // real range a-z: keep hyphen + endpoint (escape reserved endpoint)
                    $out .= '-';
                    $i++;
                    $ep = mb_substr($pattern, $i, 1);
                    $out .= (strpos($reserved, $ep) !== false) ? '\\' . $ep : $ep;
                    $prev = 'range';
                    continue;
                }

                // literal hyphen: escape it
                $out .= '\\-';
                $prev = 'esc';
                continue;
            }

            $out .= (strpos($reserved, $c) !== false) ? '\\' . $c : $c;
            $prev = 'char';
        }

        return $out;
    }
    // }}}

    // isValid() {{{
    /**
     * Returns a bool value indicating whether or not the input passes
     * the given element's validation criteria.
     *
     * @return bool isValid
     */
    public static function isValid($input)
    {
        $el = \get_called_class();
        $el = new $el();

        return $el->validate($input);
    }
    // }}}
}
