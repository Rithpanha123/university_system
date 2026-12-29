<?php

namespace Tests\Unit;

use App\Services\InvoiceDesigner\TemplateSanitizer;
use PHPUnit\Framework\TestCase;

class TemplateSanitizerTest extends TestCase
{
    private TemplateSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sanitizer = new TemplateSanitizer;
    }

    public function test_it_removes_script_tags_and_event_handlers(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<div onclick="alert(1)">Hi <script>alert(2)</script>'
            .'<img src="assets/logo.png" onerror="alert(3)"></div>'
        );

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('alert(2)', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringContainsString('Hi', $clean);
        $this->assertStringContainsString('assets/logo.png', $clean);
    }

    public function test_it_keeps_placeholders_and_drops_dangerous_tags(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<p>{{student_name}}</p><iframe src="https://evil.test"></iframe>'
            .'<svg onload="alert(1)"></svg><p>{{ invoice_no }}</p>'
        );

        $this->assertStringContainsString('{{student_name}}', $clean);
        $this->assertStringContainsString('{{ invoice_no }}', $clean);
        $this->assertStringNotContainsString('iframe', $clean);
        $this->assertStringNotContainsString('svg', $clean);
    }

    public function test_it_cleans_style_blocks_but_keeps_child_selectors(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<style>@import url(https://evil.test/x.css); .a > b { color: red; } '
            .'.x { background: url("javascript:alert(1)"); }</style><p class="a">x</p>'
        );

        $this->assertStringContainsString('<style>', $clean);
        $this->assertStringContainsString('.a > b', $clean);
        $this->assertStringNotContainsString('@import', $clean);
        $this->assertStringNotContainsString('evil.test', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function test_it_removes_javascript_urls_and_marks_blank_links(): void
    {
        $clean = $this->sanitizer->sanitize(
            '<a href="javascript:alert(1)">x</a>'
            .'<a href="https://example.com" target="_blank">y</a>'
        );

        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('https://example.com', $clean);
    }

    public function test_it_accepts_only_safe_urls(): void
    {
        $this->assertTrue($this->sanitizer->isSafeUrl('https://example.com/a.png'));
        $this->assertTrue($this->sanitizer->isSafeUrl('/assets/logo.png'));
        $this->assertTrue($this->sanitizer->isSafeUrl('assets/logo.png'));
        $this->assertTrue($this->sanitizer->isSafeUrl('#top'));
        $this->assertTrue($this->sanitizer->isSafeUrl('data:image/png;base64,iVBORw0KGgo='));

        $this->assertFalse($this->sanitizer->isSafeUrl('javascript:alert(1)'));
        $this->assertFalse($this->sanitizer->isSafeUrl("java\nscript:alert(1)"));
        $this->assertFalse($this->sanitizer->isSafeUrl('&#106;avascript:alert(1)'));
        $this->assertFalse($this->sanitizer->isSafeUrl('data:text/html;base64,PHNjcmlwdD4='));
        $this->assertFalse($this->sanitizer->isSafeUrl('//evil.test/x.png'));
        $this->assertFalse($this->sanitizer->isSafeUrl('vbscript:msgbox(1)'));
    }
}
