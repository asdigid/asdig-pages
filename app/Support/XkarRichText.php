<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

final class XkarRichText
{
    private const TAGS = ['p', 'div', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr', 'a', 'img'];

    public static function clean(string $html): string
    {
        $input = new DOMDocument('1.0', 'UTF-8');
        $input->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $output = new DOMDocument('1.0', 'UTF-8');
        $fragment = $output->createDocumentFragment();
        $body = $input->getElementsByTagName('body')->item(0);
        if ($body) {
            self::copyChildren($body, $fragment, $output);
        }

        $cleaned = '';
        foreach ($fragment->childNodes as $node) {
            $cleaned .= $output->saveHTML($node);
        }

        return $cleaned;
    }

    private static function copyChildren(DOMNode $from, DOMNode $to, DOMDocument $document): void
    {
        foreach ($from->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                $to->appendChild($document->createTextNode($node->nodeValue));
                continue;
            }
            if (!$node instanceof DOMElement ||
                in_array($node->tagName, ['script', 'style', 'iframe', 'object', 'svg', 'math', 'template'], true)) {
                continue;
            }
            $tag = $node->tagName;
            if (!in_array($tag, self::TAGS, true)) {
                self::copyChildren($node, $to, $document);
                continue;
            }
            $element = $document->createElement($tag);
            if ($tag === 'a' && self::validUrl($node->getAttribute('href'), true)) {
                $element->setAttribute('href', $node->getAttribute('href'));
            }
            if ($tag === 'img') {
                if (!self::validUrl($node->getAttribute('src'), false)) {
                    continue;
                }
                $element->setAttribute('src', $node->getAttribute('src'));
                $element->setAttribute('alt', $node->getAttribute('alt'));
            }
            self::copyChildren($node, $element, $document);
            $to->appendChild($element);
        }
    }

    private static function validUrl(string $url, bool $allowAnchor): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, chr(92))) {
            return false;
        }

        return (str_starts_with($url, '/') && !str_starts_with($url, '//'))
            || ($allowAnchor && str_starts_with($url, '#'))
            || (preg_match('~\Ahttps?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL));
    }
}
