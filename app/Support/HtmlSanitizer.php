<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

final class HtmlSanitizer
{
    private const INLINE_TAGS = ['br', 'em', 'strong', 'b', 'i', 'small', 'span'];

    private const RICH_TAGS = [
        'p', 'br', 'em', 'strong', 'b', 'i', 'u', 's',
        'h2', 'h3', 'h4', 'h5',
        'ul', 'ol', 'li',
        'blockquote', 'code', 'pre',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'a', 'hr',
    ];

    private const STRIP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript', 'form'];

    public static function cleanInline(?string $html): string
    {
        return self::sanitize((string) ($html ?? ''), self::INLINE_TAGS);
    }

    public static function cleanRich(?string $html): string
    {
        return self::sanitize((string) ($html ?? ''), self::RICH_TAGS);
    }

    private static function sanitize(string $html, array $allowedTags): string
    {
        if (trim($html) === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<!DOCTYPE html><html><body><div id="__et_root">'.mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, ~0], 'UTF-8').'</div></body></html>';
            $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);

            $root = $dom->getElementById('__et_root');
            if (! $root) {
                return e(strip_tags($html));
            }

            self::cleanNode($root, $allowedTags);

            $output = '';
            foreach ($root->childNodes as $child) {
                $output .= $dom->saveHTML($child);
            }

            return $output;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private static function cleanNode(DOMNode $node, array $allowedTags): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::STRIP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }

            self::cleanNode($child, $allowedTags);

            if (! in_array($tag, $allowedTags, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            self::cleanAttributes($child, $tag);
        }
    }

    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        $keep = [];

        if ($tag === 'a' && $element->hasAttribute('href')) {
            $href = trim($element->getAttribute('href'));
            if (self::isSafeHref($href)) {
                $keep['href'] = $href;
                $keep['rel'] = 'noopener noreferrer';
            }
        }

        while ($element->attributes->length > 0) {
            $attr = $element->attributes->item(0);
            if ($attr) {
                $element->removeAttributeNode($attr);
            }
        }

        foreach ($keep as $name => $value) {
            $element->setAttribute($name, $value);
        }
    }

    private static function isSafeHref(string $href): bool
    {
        if ($href === '') {
            return false;
        }

        if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
            return true;
        }

        if (str_starts_with($href, '#')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }
}
