<?php

/**
 * @file    Abstracts/HtmlDom.php
 * @brief   DOM-class for html-content
 *
 * @author    Frank Hellenkamp [jonas@depage.net]
 */

namespace Depage\HtmlForm\Abstracts;

/**
 * @brief DOMDocument for html-content
 *
 * Serializable subclass of DOMDocument with helper methods especially
 * for html-content, and for removing up unwanted tags from html.
 */
class HtmlDom extends \DOMDocument
{
    // {{{ variables
    /**
     * @brief Default tags that are allowed inside of html
     **/
    public const DEFAULT_ALLOWED_TAGS = [
        "p",
        "br",
        "h1",
        "h2",
        "ul",
        "ol",
        "li",

        "a",
        "b",
        "strong",
        "i",
        "em",
    ];

    /**
     * @brief Tags that are allowed inside of html
     **/
    protected $allowedTags = self::DEFAULT_ALLOWED_TAGS;

    /**
     * @brief allowedAttributes
     **/
    protected $allowedAttributes = [
        'class',
        'href',
        'target',
        'alt',
        'title',
        'data-dbid',
    ];

    /**
     * @brief DANGEROUS_SCHEMES
     *
     * URI schemes that must not be the value of an href/src/action/
     * formaction attribute; cleanHTML and cleanXML share them
     * @var array
     **/
    const DANGEROUS_SCHEMES = ['javascript', 'vbscript', 'data', 'file', 'blob', 'about'];
    // }}}

    // {{{ constructor()
    /**
     * @brief   htmldom class constructor
     *
     * @param string $version  xml-version
     * @param string $encoding encoding of xml document
     *
     * @return Depage::HtmlForm::Abstracts::HtmlDom htmlDOM
     **/
    public function __construct($version = "1.0", $encoding = "")
    {
        parent::__construct($version, $encoding);
    }
    // }}}

    // {{{ loadHTML()
    /**
     * @brief   loads html from a htmls string
     *
     * Loads html into the htmldom. Invalid content is allowed.
     * Only nodes inside of the body will be added to the dom.
     *
     * @param string $html html to parse
     *
     * @return boolean true on success, false on error
     **/
    public function loadHTML($html, $options = 0): bool
    {
        $tmpDOM = new \DOMDocument();

        $encoding = mb_http_input();
        if ($encoding == '') {
            $encoding = "utf-8";
        }

        // @todo take original content-type if available
        // wrap the html in an explicit body-tag so that parsing does not
        // depend on libxml-version specific implied tags: libxml < 2.14
        // would otherwise put bare text into an additional p-element
        $success = @$tmpDOM->loadHTML("<meta http-equiv=\"content-type\" content=\"text/html; charset=$encoding\"><body>$html</body>", $options);

        $xpath = new \DOMXPath($tmpDOM);
        $nodelist = $xpath->query("//body/node()");

        $this->resolveExternals = true;
        $this->loadXML('<?xml version="1.0" encoding="utf-8"?>
            <!DOCTYPE html [
                <!ENTITY nbsp "&#160;">
            ]>
            <body></body>');
        if ($tmpDOM->encoding != '') {
            $this->encoding = $tmpDOM->encoding;
        }
        $rootnode = $this->documentElement;

        // elements that get moved into head by the html-parser as long as
        // they appear before the first actual body content
        $headElements = ["meta", "link", "title", "base", "script", "style"];
        $foundContent = false;

        foreach ($nodelist as $node) {
            if (!$foundContent) {
                if ($node->nodeType == XML_ELEMENT_NODE && in_array($node->nodeName, $headElements)) {
                    // skip head-elements that appear before any body content
                    continue;
                }
                if ($node->nodeType == XML_TEXT_NODE && trim($node->textContent) == "") {
                    // skip whitespace before the first body content
                    continue;
                }
                if ($node->nodeType == XML_COMMENT_NODE) {
                    // skip comments before the first body content
                    continue;
                }
                $foundContent = true;
            }

            // copy all nodes inside the body tag to target document
            $newnode = $this->importNode($node, true);
            $rootnode->appendChild($newnode);
        }

        return $success;
    }
    // }}}

    // {{{ cleanHTML()
    /**
     * @brief   cleans up a htmlDOM
     *
     * cleans up a htmlDOM and removes all tags and attributes
     * that are not allowed.
     *
     * @param array $allowedTags array of tags that are alowed inside of html
     *
     * @return void
     **/
    public function cleanHTML($allowedTags = null, $allowedAttributes = null, $wrapTextNodes = true)
    {
        $xpath = new \DOMXPath($this);

        if (is_null($allowedTags)) {
            $allowedTags = $this->allowedTags;
        }
        if (is_null($allowedAttributes)) {
            $allowedAttributes = $this->allowedAttributes;
        }

        // {{{ split tags and classnames
        $tags = [];
        $classByTag = [];

        foreach ($allowedTags as $t) {
            preg_match("/([a-zA-Z0-9]*)(\.(.*))?/", $t, $matches);

            $tag = $matches[1] ?? "";
            $class = $matches[3] ?? "";
            $tags[$tag] = true;
            if (!isset($classByTag[$tag])) {
                $classByTag[$tag] = [];
            }
            if (!empty($class)) {
                $classByTag[$tag][] = $class;
            } else {
                $classByTag[$tag][] = "";
            }
        }
        // }}}

        // the dangerous URI schemes — the constant, shared with cleanXML()
        $dangerousSchemes = self::DANGEROUS_SCHEMES;

        // {{{ move textNode in body into p-tags
        if ($wrapTextNodes) {
            $nodelist = $xpath->query("//body/text()");

            for ($i = $nodelist->length - 1; $i >= 0; $i--) {
                $node = $nodelist->item($i);

                if (!empty(trim($node->textContent))) {
                    // put text nodes into additional p when added directly to body
                    $paragraph = $node->parentNode->insertBefore($this->createElement("p"), $node);
                    $paragraph->appendChild($node);
                } else {
                    // remove empty text nodes
                    $node->parentNode->removeChild($node);
                }
            }
        }
        // }}}

        // {{{ remove all nodes with tagnames that are not allowed
        $nodelist = $xpath->query("//body//*");

        for ($i = $nodelist->length - 1; $i >= 0; $i--) {
            $node = $nodelist->item($i);

            if (!isset($tags[$node->nodeName])) {
                // move child nodes before element itself
                while ($node->firstChild != null) {
                    if ($node->parentNode->nodeName == "body"
                         && $node->firstChild->nodeType   == XML_TEXT_NODE
                         && !empty(trim($node->firstChild->textContent))
                    ) {
                        // put text nodes into additional p when added directly to body
                        $paragraph = $node->parentNode->insertBefore($this->createElement("p"), $node);
                        $paragraph->appendChild($node->firstChild);
                    } else {
                        $node->parentNode->insertBefore($node->firstChild, $node);
                    }
                }

                // delete empty node
                $node->parentNode->removeChild($node);
            } else {
                // test for allowed attributes
                for ($j = $node->attributes->length - 1; $j >= 0; $j--) {
                    $attr = $node->attributes->item($j);
                    $attrName = strtolower($attr->name);

                    // Remove event handler attributes (on*)
                    if (strpos($attrName, 'on') === 0) {
                        $node->removeAttribute($attr->name);
                        continue;
                    }

                    // Remove attributes that are not in allowedAttributes
                    if (!in_array($attrName, $allowedAttributes)) {
                        $node->removeAttribute($attr->name);
                        continue;
                    }

                    // Sanitize href/src/action attributes to block dangerous URI schemes
                    if (in_array($attrName, ['href', 'src', 'action', 'formaction'])) {
                        $attrValue = trim($attr->value);
                        foreach ($dangerousSchemes as $dangerous) {
                            $prefix = $dangerous . ':';
                            if (stripos($attrValue, $prefix) === 0) {
                                $node->removeAttribute($attr->name);
                                break;
                            }
                            // Also strip leading whitespace/comments that might be used to bypass
                            if (preg_match('/^\s*(?:\/\*.*\*\/\s*)?' . preg_quote($prefix, '/') . '/i', $attrValue)) {
                                $node->removeAttribute($attr->name);
                                break;
                            }
                        }
                    }
                }

                // remove invalid classnames
                if ($node->getAttribute("class") != "") {
                    $attr = implode(" ", array_intersect(
                        explode(" ", $node->getAttribute("class")),
                        $classByTag[$node->nodeName],
                    ));
                    if (empty($attr)) {
                        $node->removeAttribute("class");
                    } else {
                        $node->setAttribute("class", $attr);
                    }
                }
            }
        }
        // }}}

        // {{{ add br to empty paragraphs to keep them
        $nodelist = $xpath->query("//p[. = '' and count(br) = 0]");

        foreach ($nodelist as $node) {
            $node->appendChild($this->createElement("br"));
        }
        // }}}

        // {{{ make sure li-nodes are always inside ul, ol or menu
        $nodelist = $xpath->query("//li");
        $parentNodes = ["ul", "ol", "menu"];

        foreach ($nodelist as $node) {
            if (!in_array($node->parentNode->nodeName, $parentNodes)) {
                // find previous XML-element-node
                $previous = $node->previousSibling;
                while (!is_null($previous) && $previous->nodeType != XML_ELEMENT_NODE) {
                    $previous = $previous->previousSibling;
                }

                if (!is_null($previous) && in_array($previous->nodeName, $parentNodes)) {
                    // previous element is a list -> add node to it
                    $listNode->appendChild($node);
                } else {
                    // create a new ul-list and add element to it
                    $listNode = $node->parentNode->insertBefore($this->createElement("ul"), $node);
                    $listNode->appendChild($node);
                }
            }
        }
        // }}}

        // {{{ remove empty inline element
        $nodelist = $xpath->query("//b[not(node())] | //i[not(node())] | //strong[not(node())] | //span[not(node())] | //a[not(node())] | //u[not(node())]");

        for ($i = $nodelist->length - 1; $i >= 0; $i--) {
            $node = $nodelist->item($i);

            $node->parentNode->removeChild($node);
        }
        // }}}

        // {{{ clean nodes if only one paragraph with a br to leave only empty string in result body
        $nodes = $this->getBodyNodes();
        if ($nodes->length == 1) {
            $node = $nodes->item(0);
            if ($node->nodeName == "p" && $node->childNodes->length == 1 && $node->childNodes->item(0)->nodeName == "br") {
                $node->parentNode->removeChild($node);
            }
        }
        // }}}
    }
    // }}}

    // {{{ loadXML()
    /**
     * @brief   loads xml content into the dom
     *
     * The xml path of loadHTML(): the content carries its root node —
     * the content element it belongs to — so no body is wrapped around
     * it, no text nodes are moved into paragraphs; the structure stays
     * as it is. cleanXML() validates the loaded content.
     *
     * The nbsp entity is declared as in the html path — xml content
     * carries it like html content does. The declaration goes in only
     * when the source carries no DOCTYPE of its own — the skeleton of
     * the html path and restored documents do, and a second
     * declaration would make them malformed.
     *
     * @param string $xml xml content to parse
     * @param int $options libxml options, as in DOMDocument::loadXML
     *
     * @return boolean true on success, false on error
     **/
    public function loadXML(string $xml, int $options = 0): bool
    {
        if (!preg_match('/<!DOCTYPE\b/i', $xml)) {
            // the nbsp entity — declared before the root element,
            // after an xml declaration if the content carries one
            $declaration = "";

            if (preg_match('/^<\?xml\b.*?\?>\s*/s', $xml, $matches)) {
                $declaration = $matches[0];
                $xml = substr($xml, strlen($declaration));
            }

            $xml = $declaration . '<!DOCTYPE content [<!ENTITY nbsp "&#160;">]>' . $xml;
        }

        $internalErrors = libxml_use_internal_errors(true);
        $loaded = @parent::loadXML($xml, $options);
        libxml_clear_errors();
        libxml_use_internal_errors($internalErrors);

        return $loaded;
    }
    // }}}

    // {{{ cleanXML()
    /**
     * @brief   validates or cleans xml content against the allowed tags
     *
     * The xml path of cleanHTML(): the content carries its root node —
     * the field it belongs to — so the walk covers the children of the
     * root, the content itself; the root is the field, no content tag,
     * and is not checked against the list. The html normalizations of
     * cleanHTML() (paragraph wrapping, list repair) are the form
     * path's — this one keeps the structure as it is.
     *
     * The modes:
     *
     * - "clean" — normalizes: disallowed tags are removed (their child
     *   nodes stay, the text of a removed heading remains), event
     *   handler attributes and attributes with a dangerous URI scheme
     *   are removed
     * - "strict" — the document is not touched, the violations are
     *   reported
     *
     * Both modes return the report — in "clean" mode what was removed:
     *
     *     [["type" => "tag", "name" => "h3", "reason" => "not allowed"],
     *      ["type" => "attribute", "name" => "onclick",
     *       "reason" => "event handler"], …]
     *
     * The attribute whitelist of cleanHTML() is not part of this path:
     * the xml content carries the database ids and the language
     * attributes of the stored nodes, they travel with the content.
     *
     * @param array $allowedTags array of tags that are allowed inside
     * @param string $mode "clean" (default) or "strict"
     *
     * @return array the report — in clean mode: the removals
     **/
    public function cleanXML(array $allowedTags, string $mode = "clean"): array
    {
        if (!in_array($mode, ["clean", "strict"], true)) {
            throw new \InvalidArgumentException("unknown mode: " . $mode);
        }

        $strict = $mode === "strict";
        $allowed = [];

        foreach ($allowedTags as $tag) {
            $allowed[strtolower($tag)] = true;
        }

        $report = [];
        $root = $this->documentElement;

        if ($root === null) {
            return $report;
        }

        $xpath = new \DOMXPath($this);

        // the content — the descendants of the root; the walk runs in
        // document order so the report reads top down — the removals
        // of the clean mode stay safe, a moved node keeps its place
        // in the list
        $nodelist = $xpath->query("//*");

        for ($i = 0; $i < $nodelist->length; $i++) {
            $node = $nodelist->item($i);

            if ($node === $root) {
                continue;
            }

            if (!isset($allowed[strtolower($node->nodeName)])) {
                $report[] = ["type" => "tag", "name" => $node->nodeName, "reason" => "not allowed"];

                if (!$strict) {
                    // the child nodes stay — the text of the removed
                    // tag remains in its place
                    while ($node->firstChild != null) {
                        $node->parentNode->insertBefore($node->firstChild, $node);
                    }

                    $node->parentNode->removeChild($node);
                }

                continue;
            }

            // the attributes — event handlers and dangerous URI schemes
            // never belong into content, in both modes
            for ($j = $node->attributes->length - 1; $j >= 0; $j--) {
                $attr = $node->attributes->item($j);
                $attrName = strtolower($attr->name);

                // Remove event handler attributes (on*) — the check of
                // cleanHTML()
                if (strpos($attrName, "on") === 0) {
                    $report[] = ["type" => "attribute", "name" => $attr->name, "reason" => "event handler"];

                    if (!$strict) {
                        $node->removeAttribute($attr->name);
                    }

                    continue;
                }

                // Sanitize href/src/action attributes to block dangerous URI schemes
                if (in_array($attrName, ["href", "src", "action", "formaction"])) {
                    $attrValue = trim($attr->value);

                    foreach (self::DANGEROUS_SCHEMES as $dangerous) {
                        $prefix = $dangerous . ":";

                        if (stripos($attrValue, $prefix) === 0) {
                            $this->reportScheme($report, $attr, $attrValue);

                            if (!$strict) {
                                $node->removeAttribute($attr->name);
                            }

                            break;
                        }

                        // leading whitespace or comments must not hide
                        // the scheme — as in cleanHTML()
                        if (preg_match('/^\s*(?:\/\*.*\*\/\s*)?' . preg_quote($prefix, "/") . "/i", $attrValue)) {
                            $this->reportScheme($report, $attr, $attrValue);

                            if (!$strict) {
                                $node->removeAttribute($attr->name);
                            }

                            break;
                        }
                    }
                }
            }
        }

        return $report;
    }
    // }}}

    // {{{ reportScheme()
    /**
     * @brief   adds a dangerous scheme violation to the report
     *
     * @param array $report the report, added to
     * @param \DOMAttr $attr the attribute with the scheme
     * @param string $attrValue the trimmed value
     *
     * @return void
     **/
    protected function reportScheme(array &$report, \DOMAttr $attr, string $attrValue)
    {
        $report[] = [
            "type" => "attribute",
            "name" => $attr->name,
            "value" => $attrValue,
            "reason" => "dangerous scheme",
        ];
    }
    // }}}

    // {{{ cutToMaxlength()
    /**
     * @brief cutToMaxlength
     *
     * @param mixed $max
     * @return void
     **/
    public function cutToMaxlength($max)
    {
        $charsToRemove = mb_strlen($this->documentElement->textContent) - $max;

        if ($charsToRemove <= 0) {
            return;
        }

        $xpath = new \DOMXPath($this);
        $textNodes = $xpath->query("//text()");
        $i = $textNodes->length - 1;
        while ($charsToRemove > 0 && $i >= 0) {
            $n = $textNodes->item($i);
            $len = mb_strlen($n->textContent);
            $parent = $n->parentNode;

            if ($len <= $charsToRemove) {
                $parent->removeChild($n);
                $charsToRemove -= $len;
            } else {
                $restNode = $n->splitText($len - $charsToRemove);
                $parent->removeChild($restNode);
                $charsToRemove = 0;
            }

            // remove empty nodes
            if (mb_strlen($parent->textContent) == 0) {
                $parent->parentNode->removeChild($parent);
            }

            $i--;
        }
    }
    // }}}

    // {{{ __toString()
    /**
     * @brief __toString
     *
     * @param mixed
     * @return void
     **/
    public function __toString()
    {
        $html = "";
        foreach ($this->documentElement->childNodes as $node) {
            $html .= $this->saveHTML($node) . "\n";
        }

        return $html;
    }
    // }}}

    // {{{ __serialize()
    public function __serialize(): array
    {
        return [
            'xml' => $this->saveXML(),
        ];
    }
    // }}}

    // {{{ __unserialize()
    public function __unserialize(array $data): void
    {
        $this->loadXML($data['xml']);
    }
    // }}}

    // {{{ getBodyNodes()
    /**
     * @brief   gets a nodelist with all nodes inside the body
     *
     * @return nodelist nodes from body
     **/
    public function getBodyNodes()
    {
        $xpath = new \DOMXPath($this);
        $nodelist = $xpath->query("//body/*");

        return $nodelist;
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
