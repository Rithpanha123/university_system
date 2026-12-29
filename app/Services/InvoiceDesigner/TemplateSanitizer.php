<?php

namespace App\Services\InvoiceDesigner;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Whitelist-based HTML/CSS cleaner for the Invoice Designer.
 *
 * - <script>, <iframe>, <object>, <embed>, <form>, <svg>, <link>, <meta>, ...
 *   are removed together with their content.
 * - on* event handlers are always removed.
 * - href/src only accept http(s), mailto, tel, site-relative paths, "#" and
 *   inline raster images (data:image/png|jpeg|gif|webp).
 * - <style> blocks and inline style="..." are cleaned from @import,
 *   expression(), behavior and dangerous url(...) values.
 *
 * The cleaner is deterministic and works on fragments (Header/Body/Footer).
 */
class TemplateSanitizer
{
    private const ALLOWED_TAGS = [
        'div', 'span', 'p', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'small', 'sub', 'sup', 'mark',
        'blockquote', 'pre', 'code', 'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'img', 'a', 'figure', 'figcaption', 'section', 'article',
        'header', 'footer', 'main', 'aside', 'font', 'center', 'time', 'abbr',
    ];

    /** Tags removed together with everything inside them. */
    private const DROP_WITH_CONTENT = [
        'script', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select',
        'option', 'textarea', 'link', 'meta', 'base', 'svg', 'math', 'noscript',
        'template', 'frame', 'frameset', 'applet', 'audio', 'video', 'source', 'canvas',
    ];

    /** Attributes allowed for every element. */
    private const COMMON_ATTRS = [
        'style', 'class', 'id', 'title', 'dir', 'lang', 'align', 'valign', 'width',
        'height', 'bgcolor', 'color', 'face', 'size', 'role', 'aria-label',
        'aria-hidden', 'nowrap', 'colspan', 'rowspan', 'border', 'cellpadding',
        'cellspacing',
    ];

    /** Extra attributes per tag. */
    private const TAG_ATTRS = [
        'a' => ['href', 'target', 'rel', 'name'],
        'img' => ['src', 'alt', 'width', 'height'],
        'table' => ['border', 'cellpadding', 'cellspacing', 'width', 'summary'],
        'col' => ['span', 'width'],
    ];

    /** Attributes whose value is a URL. */
    private const URL_ATTRS = ['href', 'src'];

    /**
     * Sanitizes one HTML fragment (Header, Body or Footer).
     */
    public function sanitize(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        // Hard cap so an accidental paste can never exhaust memory.
        if (strlen($html) > 2_000_000) {
            $html = substr($html, 0, 2_000_000);
        }

        // <style> blocks are extracted first: DOMDocument serializes their CSS
        // as text, which would escape "&" and ">" (child selectors).
        $styles = [];
        $nonce = 'INVST'.bin2hex(random_bytes(4));

        $html = preg_replace_callback(
            '/<style\b([^>]*)>(.*?)(<\/style>|$)/is',
            function (array $match) use (&$styles, $nonce): string {
                $styles[] = [
                    'attrs' => $this->cleanStyleTagAttributes($match[1]),
                    'css' => $this->sanitizeCss($match[2]),
                ];

                return $nonce.'_'.(count($styles) - 1).'_END';
            },
            $html
        ) ?? $html;

        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        $wrapped = '<!DOCTYPE html><html><head>'
            .'<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
            .'</head><body><div id="__inv_root__">'.$html.'</div></body></html>';

        $loaded = $dom->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return '';
        }

        $root = $dom->getElementById('__inv_root__');

        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->cleanChildren($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= (string) $dom->saveHTML($child);
        }

        // Restore the cleaned <style> blocks.
        foreach ($styles as $index => $style) {
            $css = $style['css'];

            $replacement = $css === ''
                ? ''
                : '<style'.$style['attrs'].'>'.$css.'</style>';

            $output = str_replace($nonce.'_'.$index.'_END', $replacement, $output);
        }

        return trim($output);
    }

    /**
     * Removes dangerous CSS: @import, expression(), behavior and bad url().
     */
    public function sanitizeCss(?string $css): string
    {
        $css = (string) $css;

        if (trim($css) === '') {
            return '';
        }

        // Comments could hide tokens such as "expr/**/ession(".
        $css = preg_replace('/\/\*.*?\*\//s', ' ', $css) ?? $css;

        $css = preg_replace('/@import[^;{}]*;?/i', '', $css) ?? $css;
        $css = preg_replace('/expression\s*\([^)]*\)/i', '', $css) ?? $css;
        $css = preg_replace('/(behavior|-moz-binding)\s*:[^;{}]*;?/i', '', $css) ?? $css;
        $css = preg_replace('/javascript\s*:/i', '', $css) ?? $css;
        $css = preg_replace('/vbscript\s*:/i', '', $css) ?? $css;

        $css = preg_replace_callback(
            '/url\s*\(\s*([\'"]?)(.*?)\1\s*\)/is',
            fn (array $match): string => $this->isSafeUrl($match[2]) ? $match[0] : 'none',
            $css
        ) ?? $css;

        // "<" can never be part of a safe declaration and would allow a
        // "</style>" breakout when the CSS is written back into the page.
        $css = str_replace('<', '', $css);

        return trim($css);
    }

    /**
     * Only http(s), mailto, tel, site-relative paths, "#" and inline raster
     * images are accepted. Everything else (javascript:, data:text/html,
     * protocol-relative //host, vbscript:, ...) is rejected.
     */
    public function isSafeUrl(string $url): bool
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($url === '') {
            return false;
        }

        // Strip control characters/whitespace used to smuggle a scheme.
        $compact = preg_replace('/[\x00-\x20\x7F]+/', '', $url) ?? $url;

        if (str_starts_with($compact, '#')) {
            return true;
        }

        // Site-relative path (but never protocol-relative "//host").
        if (str_starts_with($compact, '/')) {
            return ! str_starts_with($compact, '//');
        }

        if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=]+$#i', $compact)) {
            return true;
        }

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $compact, $match)) {
            return in_array(strtolower($match[1]), ['http', 'https', 'mailto', 'tel'], true);
        }

        // Relative path without a scheme (e.g. "assets/logo.png").
        return (bool) preg_match('#^[A-Za-z0-9._~\-/]+(\?[^\s]*)?(\#[^\s]*)?$#', $compact);
    }

    private function cleanChildren(DOMNode $node): void
    {
        $children = [];

        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }

            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $child instanceof DOMElement) {
                $node->removeChild($child);

                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unknown wrapper (e.g. <marquee>): keep the children, drop the tag.
                $this->cleanChildren($child);

                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }

                $node->removeChild($child);

                continue;
            }

            $this->cleanAttributes($child, $tag);
            $this->cleanChildren($child);
        }
    }

    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $names = [];

        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->nodeName;
        }

        $allowed = array_merge(self::COMMON_ATTRS, self::TAG_ATTRS[$tag] ?? []);

        foreach ($names as $name) {
            $lower = strtolower($name);
            $value = $element->getAttribute($name);

            if (str_starts_with($lower, 'on') || ! in_array($lower, $allowed, true)) {
                $element->removeAttribute($name);

                continue;
            }

            if ($lower === 'style') {
                $clean = $this->sanitizeCss($value);

                if ($clean === '') {
                    $element->removeAttribute($name);
                } else {
                    $element->setAttribute($name, $clean);
                }

                continue;
            }

            if (in_array($lower, self::URL_ATTRS, true) && ! $this->isSafeUrl($value)) {
                $element->removeAttribute($name);

                continue;
            }

            if ($lower === 'target' && strtolower($value) !== '_blank') {
                $element->removeAttribute($name);

                continue;
            }

            if (in_array($lower, ['bgcolor', 'color', 'face'], true)
                && ! preg_match('/^[#a-zA-Z0-9(),.%\s\-]+$/', $value)) {
                $element->removeAttribute($name);
            }
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function cleanStyleTagAttributes(string $attributes): string
    {
        if (! preg_match('/\bmedia\s*=\s*(["\'])([^"\']*)\1/i', $attributes, $match)) {
            return '';
        }

        $media = preg_replace('/[^a-z0-9,\s\-:()]/i', '', $match[2]) ?? '';

        return $media === '' ? '' : ' media="'.$media.'"';
    }
}
