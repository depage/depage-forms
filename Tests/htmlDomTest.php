<?php

use PHPUnit\Framework\TestCase;
use Depage\HtmlForm\Abstracts\HtmlDom;

/**
 * Tests for boolean input element rendering.
 **/
class htmlDomTest extends TestCase
{
    protected $htmldom;

    // {{{ setUp()
    public function setUp(): void
    {
        $this->htmldom = new HtmlDom();
    }
    // }}}

    // {{{ testToString()
    /**
     * Test parsing and automatic newslines for output
     **/
    public function testToString()
    {
        $this->htmldom->loadHTML("<p>line 1</p><p>line 2</p>");
        $expected = "<p>line 1</p>\n"
            . "<p>line 2</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testCleanHtmlTags()
    /**
     * Test cleaning of html tags
     **/
    public function testCleanHtmlTags()
    {
        $this->htmldom->loadHTML("<script>bla</script><h1>headline 1</h1><p>line 2 <b>bold</b></p>");
        $this->htmldom->cleanHtml(['p']);

        $expected = "<p>headline 1</p>\n"
            . "<p>line 2 bold</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testCleanHtmlClassAttributes()
    /**
     * Test cleaning of html class attributes
     **/
    public function testCleanHtmlClassAttributes()
    {
        $this->htmldom->loadHTML("<p class='allowed not-allowed'>line 1</p><p class='not-allowed'>line 2</p>");
        $this->htmldom->cleanHtml([
            'p.allowed',
        ]);

        $expected = "<p class=\"allowed\">line 1</p>\n"
            . "<p>line 2</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testCleanHtmlAttributes()
    /**
     * Test cleaning of html attributes
     **/
    public function testCleanHtmlAttributes()
    {
        $this->htmldom->loadHTML("<p onClick='not-allowed'>line 1</p>");
        $this->htmldom->cleanHtml();

        $expected = "<p>line 1</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testEmptyParagraphs()
    /**
     * Test fixing of empty paragraphs
     **/
    public function testEmptyParagraphs()
    {
        $this->htmldom->loadHTML("<p>line 1</p><p></p><p>line 2</p>");
        $this->htmldom->cleanHtml();

        $expected = "<p>line 1</p>\n"
            . "<p><br></p>\n"
            . "<p>line 2</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testListFix()
    /**
     * Test fixing of list elements
     **/
    public function testListFix()
    {
        $this->htmldom->loadHTML("<li>line 1</li><li>line 2</li>");
        $this->htmldom->cleanHtml();

        $expected = "<ul>"
            . "<li>line 1</li>"
            . "<li>line 2</li>"
            . "</ul>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testRemoveEmptyInlineElements()
    /**
     * Test removing of empty inline elements
     **/
    public function testRemoveEmptyInlineElements()
    {
        $this->htmldom->loadHTML("<p>line 1 <b></b> line 2</p>");
        $this->htmldom->cleanHtml();

        $expected = "<p>line 1  line 2</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testCutToMaxLength()
    /**
     * Test cutting of text to max length
     **/
    public function testCutToMaxLength()
    {
        $this->htmldom->loadHTML("<p>line 1</p><p>this is a longer text</p>");
        $this->htmldom->cutToMaxLength(8);

        $expected = "<p>line 1</p>\n"
            . "<p>th</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testCutToMaxLengthWithChild()
    /**
     * Test cutting of text to max length with child element
     **/
    public function testCutToMaxLengthWithChild()
    {
        $this->htmldom->loadHTML("<p>line 1</p><p><b>this</b> is a longer text</p>");
        $this->htmldom->cutToMaxLength(8);

        $expected = "<p>line 1</p>\n"
            . "<p><b>th</b></p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testEmptyContent()
    /**
     * Test empty content
     **/
    public function testEmptyContent()
    {
        $this->htmldom->loadHTML("");
        $this->htmldom->cleanHtml();

        $expected = "";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testTextContentOnly()
    /**
     * Test text content only
     **/
    public function testTextContentOnly()
    {
        $this->htmldom->loadHTML("text only");
        $this->htmldom->cleanHtml();

        $expected = "<p>text only</p>\n";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}
    // {{{ testEmptyContentParagraph()
    /**
     * Test empty content
     **/
    public function testEmptyContentParagraph()
    {
        $this->htmldom->loadHTML("<p></p>");
        $this->htmldom->cleanHtml();

        $expected = "";

        $this->assertEquals($expected, $this->htmldom->__toString());
    }
    // }}}

    // {{{ testLoadXml()
    /**
     * Test xml content loading — the content carries its root node, no
     * body is wrapped around it and the namespaces survive
     **/
    public function testLoadXml()
    {
        $loaded = $this->htmldom->loadXML(
            '<edit:text_formatted xmlns:edit="http://cms.depagecms.net/ns/edit"'
            . ' xmlns:db="http://cms.depagecms.net/ns/database"'
            . ' db:id="3720" lang="en"><p>text&nbsp;here</p></edit:text_formatted>'
        );

        $this->assertTrue($loaded);
        $this->assertSame("edit:text_formatted", $this->htmldom->documentElement->nodeName);
        $this->assertSame("3720", $this->htmldom->documentElement->getAttribute("db:id"));
        $this->assertSame("en", $this->htmldom->documentElement->getAttribute("lang"));

        // the nbsp entity is resolved like in the html path
        $this->assertStringContainsString("\u{00a0}here", $this->htmldom->documentElement->textContent);

        // no body wrapping — the html path would carry one
        $this->assertStringNotContainsString("<body>", $this->htmldom->saveXML());
    }
    // }}}

    // {{{ testLoadXmlKeepsAnExistingDoctype()
    /**
     * Test the nbsp declaration — a source that carries a DOCTYPE of
     * its own keeps it, the content declaration does not stack a
     * second one on top; the html path relies on this (its skeleton
     * declares one), restored documents too
     **/
    public function testLoadXmlKeepsAnExistingDoctype()
    {
        $loaded = $this->htmldom->loadXML(
            '<?xml version="1.0"?>'
            . '<!DOCTYPE html [<!ENTITY nbsp "&#160;">]>'
            . '<edit:text_formatted xmlns:edit="http://cms.depagecms.net/ns/edit">'
            . '<p>a&nbsp;b</p>'
            . "</edit:text_formatted>"
        );

        $this->assertTrue($loaded);
        $this->assertSame("edit:text_formatted", $this->htmldom->documentElement->nodeName);

        // one DOCTYPE — the document's own, not a stacked second
        $this->assertSame(1, substr_count($this->htmldom->saveXML(), "<!DOCTYPE"));

        // the entity resolves through the document's own declaration
        $this->assertStringContainsString("a\u{00a0}b", $this->htmldom->documentElement->textContent);
    }
    // }}}

    // {{{ testLoadXmlSerializeRoundTrip()
    /**
     * Test the serialize round trip — __unserialize() loads through
     * the same override: a restored document keeps its content, its
     * entity and its single DOCTYPE, from the xml and the html path
     **/
    public function testLoadXmlSerializeRoundTrip()
    {
        $this->htmldom->loadXML(
            '<edit:text_formatted xmlns:edit="http://cms.depagecms.net/ns/edit">'
            . '<p>a&nbsp;b</p>'
            . "</edit:text_formatted>"
        );

        $restored = unserialize(serialize($this->htmldom));

        $this->assertSame("edit:text_formatted", $restored->documentElement->nodeName);
        $this->assertStringContainsString("a\u{00a0}b", $restored->documentElement->textContent);
        $this->assertSame(1, substr_count($restored->saveXML(), "<!DOCTYPE"));

        // the html path — its skeleton declared a DOCTYPE, the restore
        // does not stack another on it
        $html = new HtmlDom();
        $html->loadHTML("<p>hello</p>");
        $restoredHtml = unserialize(serialize($html));

        $this->assertSame("hello", trim($restoredHtml->documentElement->textContent));
    }
    // }}}

    // {{{ testCleanXmlStrictReportsViolations()
    /**
     * Test the strict mode — the violations are reported, the document
     * is not touched
     **/
    public function testCleanXmlStrictReportsViolations()
    {
        $this->htmldom->loadXML(
            '<edit:text_formatted xmlns:edit="http://cms.depagecms.net/ns/edit"'
            . ' xmlns:db="http://cms.depagecms.net/ns/database"'
            . ' db:id="3720" lang="en">'
            . '<h3>Heading</h3>'
            . '<p>text <strong>bold</strong></p>'
            . '<edit:img src="libref://projects/x/y.jpg"/>'
            . "</edit:text_formatted>"
        );

        $report = $this->htmldom->cleanXML(["p", "strong", "br"], "strict");

        // the heading and the image node — outside the list of the
        // text field; the root field itself is not checked
        $this->assertCount(2, $report);
        $this->assertSame("tag", $report[0]["type"]);
        $this->assertSame("h3", $report[0]["name"]);
        $this->assertSame("tag", $report[1]["type"]);
        $this->assertSame("edit:img", $report[1]["name"]);

        // the document is untouched
        $xml = $this->htmldom->saveXML();
        $this->assertStringContainsString("<h3>Heading</h3>", $xml);
        $this->assertStringContainsString("<edit:img", $xml);
        $this->assertStringContainsString('db:id="3720"', $xml);
    }
    // }}}

    // {{{ testCleanXmlStrictCleanContent()
    /**
     * Test the strict mode with content inside the list — the report
     * stays empty and the database ids travel with the content
     **/
    public function testCleanXmlStrictCleanContent()
    {
        $this->htmldom->loadXML(
            '<edit:text_formatted xmlns:edit="http://cms.depagecms.net/ns/edit"'
            . ' xmlns:db="http://cms.depagecms.net/ns/database"'
            . ' db:id="3720" lang="en">'
            . '<ul><li><a href="http://example.com">link</a></li></ul>'
            . "</edit:text_formatted>"
        );

        $report = $this->htmldom->cleanXML(["a", "b", "strong", "i", "em", "small", "p", "br", "ul", "ol", "li"], "strict");

        $this->assertSame([], $report);

        // the database id and the language survive the validation
        $xml = $this->htmldom->saveXML();
        $this->assertStringContainsString('db:id="3720"', $xml);
        $this->assertStringContainsString('lang="en"', $xml);
    }
    // }}}

    // {{{ testCleanXmlCleanMode()
    /**
     * Test the clean mode — the disallowed tags are removed, their
     * text stays, the report names the removals
     **/
    public function testCleanXmlCleanMode()
    {
        $this->htmldom->loadXML(
            '<edit:text_formatted xmlns:edit="http://cms.depagecms.net/ns/edit"'
            . ' xmlns:db="http://cms.depagecms.net/ns/database"'
            . ' db:id="3720" lang="en">'
            . '<h3>Heading</h3><p>text</p>'
            . "</edit:text_formatted>"
        );

        $report = $this->htmldom->cleanXML(["p", "strong", "br"], "clean");

        $this->assertCount(1, $report);
        $this->assertSame("h3", $report[0]["name"]);

        // the heading is gone, its text stays in place
        $xml = $this->htmldom->saveXML();
        $this->assertStringNotContainsString("<h3>", $xml);
        $this->assertStringContainsString("Heading", $xml);
        $this->assertStringContainsString("<p>text</p>", $xml);
    }
    // }}}

    // {{{ testCleanXmlAttributes()
    /**
     * Test the attribute checks — event handlers and dangerous URI
     * schemes are reported and removed, the database attributes travel
     **/
    public function testCleanXmlAttributes()
    {
        $this->htmldom->loadXML(
            '<edit:text_formatted xmlns:edit="http://cms.depagecms.net/ns/edit"'
            . ' xmlns:db="http://cms.depagecms.net/ns/database"'
            . ' db:id="3720" lang="en">'
            . '<p onclick="alert(1)" href="http://example.com">text</p>'
            . '<a href="javascript:alert(1)">link</a>'
            . "</edit:text_formatted>"
        );

        $report = $this->htmldom->cleanXML(["p", "a"], "strict");

        $this->assertCount(2, $report);
        $this->assertSame("attribute", $report[0]["type"]);
        $this->assertSame("onclick", $report[0]["name"]);
        $this->assertSame("event handler", $report[0]["reason"]);
        $this->assertSame("attribute", $report[1]["type"]);
        $this->assertSame("href", $report[1]["name"]);
        $this->assertSame("dangerous scheme", $report[1]["reason"]);

        // the clean mode removes them
        $this->htmldom->cleanXML(["p", "a"], "clean");

        $xml = $this->htmldom->saveXML();
        $this->assertStringNotContainsString("onclick", $xml);
        $this->assertStringNotContainsString("javascript:", $xml);
        // the database id stays — it is not an html attribute
        $this->assertStringContainsString('db:id="3720"', $xml);
    }
    // }}}

    // {{{ testCleanXmlUnknownMode()
    /**
     * Test the mode parameter — an unknown mode is refused
     **/
    public function testCleanXmlUnknownMode()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->htmldom->cleanXML(["p"], "nope");
    }
    // }}}
}
