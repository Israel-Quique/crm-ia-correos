<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class EmailHtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'a', 'blockquote', 'br', 'code', 'del', 'div', 'font', 'h1', 'h2', 'h3',
        'hr', 'li', 'ol', 'p', 'pre', 's', 'span', 'strong', 'table', 'tbody',
        'td', 'th', 'thead', 'tr', 'u', 'ul',
    ];

    private const REMOVED_TAGS = [
        'audio', 'embed', 'form', 'head', 'iframe', 'img', 'input', 'link', 'meta',
        'object', 'script', 'source', 'style', 'svg', 'title', 'video',
    ];

    public function sanitize(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorSetting = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        $root = $document->getElementsByTagName('div')->item(0);
        if (! $root) {
            return '';
        }

        $this->sanitizeChildren($root);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $parent->removeChild($child);
                }

                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::REMOVED_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $href = $tag === 'a' ? $element->getAttribute('href') : null;
        $fontColor = $tag === 'font' ? strtolower($element->getAttribute('color')) : null;
        $style = $this->sanitizeStyle($element->getAttribute('style'));
        $role = $tag === 'table' && $element->getAttribute('role') === 'presentation' ? 'presentation' : null;
        $width = in_array($tag, ['table', 'td', 'th'], true) ? $element->getAttribute('width') : '';
        $cellPadding = $tag === 'table' ? $element->getAttribute('cellpadding') : '';
        $cellSpacing = $tag === 'table' ? $element->getAttribute('cellspacing') : '';
        $border = $tag === 'table' ? $element->getAttribute('border') : '';
        $align = in_array($tag, ['table', 'td', 'th'], true) ? strtolower($element->getAttribute('align')) : '';

        while ($element->attributes->length > 0) {
            $element->removeAttributeNode($element->attributes->item(0));
        }

        if ($tag === 'a' && $href && $this->isSafeLink($href)) {
            $element->setAttribute('href', $href);
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'noopener noreferrer');
        }

        if ($tag === 'font' && $fontColor && preg_match('/^(#[0-9a-f]{3,8}|[a-z]{1,20})$/', $fontColor)) {
            $element->setAttribute('color', $fontColor);
        }

        if ($role !== null) {
            $element->setAttribute('role', $role);
        }

        if ($width !== '' && preg_match('/^\d{1,3}%?$/', $width)) {
            $element->setAttribute('width', $width);
        }

        foreach (['cellpadding' => $cellPadding, 'cellspacing' => $cellSpacing, 'border' => $border] as $attribute => $value) {
            if ($value !== '' && preg_match('/^\d{1,2}$/', $value)) {
                $element->setAttribute($attribute, $value);
            }
        }

        if (in_array($align, ['left', 'center', 'right'], true)) {
            $element->setAttribute('align', $align);
        }

        if ($style !== '') {
            $element->setAttribute('style', $style);
        }
    }

    private function sanitizeStyle(string $style): string
    {
        $safeStyles = [];
        $colorPattern = '(#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|[a-z]{1,20})';
        $sizePattern = '\d{1,3}(px|pt|em|rem|%)';
        $spacingPattern = '(0|auto|\d{1,3}(px|pt|em|rem|%)?)(\s+(0|auto|\d{1,3}(px|pt|em|rem|%)?)){0,3}';

        foreach (explode(';', $style) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $value] = array_map('trim', explode(':', $declaration, 2));
            $property = strtolower($property);
            $value = strtolower($value);

            if ($property === 'color' && preg_match('/^'.$colorPattern.'$/', $value)) {
                $safeStyles[] = 'color: '.$value;
            } elseif ($property === 'background-color' && preg_match('/^'.$colorPattern.'$/', $value)) {
                $safeStyles[] = 'background-color: '.$value;
            } elseif ($property === 'text-align' && in_array($value, ['left', 'center', 'right', 'justify'], true)) {
                $safeStyles[] = 'text-align: '.$value;
            } elseif (in_array($property, ['width', 'max-width'], true) && preg_match('/^'.$sizePattern.'$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif (in_array($property, ['padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left'], true) && preg_match('/^'.$spacingPattern.'$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif (in_array($property, ['border', 'border-top', 'border-right', 'border-bottom', 'border-left'], true) && preg_match('/^(?:\d{1,2}px\s+)?(?:solid|dashed)\s+'.$colorPattern.'$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'border-radius' && preg_match('/^'.$sizePattern.'$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif (in_array($property, ['border-top-left-radius', 'border-top-right-radius', 'border-bottom-left-radius', 'border-bottom-right-radius'], true) && preg_match('/^'.$sizePattern.'$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'font-family' && preg_match('/^[a-z0-9 ,_-]{1,60}$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'font-size' && preg_match('/^'.$sizePattern.'$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'font-weight' && preg_match('/^(normal|bold|[1-9]00)$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'line-height' && preg_match('/^(?:\d{1,2}(?:\.\d{1,2})?|'.$sizePattern.')$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'letter-spacing' && preg_match('/^'.$sizePattern.'$/', $value)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'display' && in_array($value, ['block', 'inline-block'], true)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'text-transform' && in_array($value, ['uppercase', 'lowercase', 'capitalize'], true)) {
                $safeStyles[] = $property.': '.$value;
            } elseif ($property === 'text-decoration' && in_array($value, ['none', 'underline'], true)) {
                $safeStyles[] = $property.': '.$value;
            }
        }

        return implode('; ', $safeStyles);
    }

    private function isSafeLink(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }
}
