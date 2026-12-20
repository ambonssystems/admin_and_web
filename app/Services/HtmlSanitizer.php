<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list sanitizer for admin-written policy text (including pasted Google Docs / Word HTML).
 * Keeps headings, paragraphs, lists, links, emphasis and simple tables; everything else is dropped.
 * Output has no attributes except safe links and table spans, so it can be rendered with {!! !!}.
 */
class HtmlSanitizer
{
    private const KEEP = ['p', 'br', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'strong', 'em', 'u', 'a', 'blockquote', 'hr', 'code', 'pre', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
    private const RENAME = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'b' => 'strong', 'i' => 'em'];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'head', 'title', 'meta', 'link', 'noscript', 'template', 'img', 'video', 'audio', 'canvas'];

    private static bool $images = false;
    /** Class names the blog editor emits (image figures and copyable command blocks); any other class is dropped. */
    private const CLASSES = ['blog-img', 'cmd-block', 'cmd-head', 'cmd-copy-btn'];

    /** $images = also keep <img> (src http(s) or site-relative only, alt text, nothing else): blog and page bodies. */
    public static function clean(string $html, bool $images = false): string
    {
        self::$images = $images;
        $html = trim($html);
        if ($html === '') return '';
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $dom->getElementById('__root');
        if (!$root) return '';

        $out = self::children($root);
        $out = preg_replace('#<(p|h2|h3|h4|li|strong|em|u|blockquote)>(\s|&nbsp;|<br>)*</\1>#i', '', $out);
        $out = preg_replace('#(<br>\s*){3,}#i', '<br><br>', $out);

        return trim($out);
    }

    private static function children(DOMNode $node): string
    {
        $s = '';
        foreach (iterator_to_array($node->childNodes) as $c) $s .= self::node($c);

        return $s;
    }

    private static function node(DOMNode $n): string
    {
        if ($n->nodeType === XML_TEXT_NODE) return htmlspecialchars(str_replace("\xC2\xA0", ' ', $n->nodeValue), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (!$n instanceof DOMElement) return '';

        $tag = strtolower($n->tagName);
        if ($tag === 'img' && self::$images) {
            $src = trim((string) $n->getAttribute('src'));
            if (!preg_match('#^(https?://|/(?!/))#i', $src)) return '';

            return '<img src="' . htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $n->getAttribute('alt'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" loading="lazy">';
        }
        if (in_array($tag, self::DROP_WITH_CONTENT, true) && !(self::$images && $tag === 'button')) return '';
        $style = strtolower((string) $n->getAttribute('style'));
        $inner = self::children($n);

        if (self::$images && in_array($tag, ['div', 'span', 'figure', 'figcaption', 'button'], true)) {   // blog bodies: editor blocks keep their allow-listed classes
            $cls = implode(' ', array_intersect(preg_split('/\s+/', trim((string) $n->getAttribute('class'))) ?: [], self::CLASSES));
            $attr = $cls !== '' ? " class=\"$cls\"" : '';
            if (in_array($n->getAttribute('data-align'), ['left', 'center', 'right'], true)) $attr .= ' data-align="' . $n->getAttribute('data-align') . '"';
            if ($tag === 'figure' && preg_match('/^width:\s*\d{1,3}(\.\d+)?%;?$/', trim($style))) $attr .= ' style="' . trim($style) . '"';
            if ($tag === 'button') return $cls === 'cmd-copy-btn' ? "<button type=\"button\" class=\"cmd-copy-btn\">$inner</button>" : $inner;
            if ($attr !== '' || $tag === 'figure' || $tag === 'figcaption') return "<$tag$attr>$inner</$tag>";
        }

        // Docs/Word wrap everything in <b style="font-weight:normal">; spans carry bold/italic/underline as inline style.
        if ($tag === 'b' && preg_match('/font-weight\s*:\s*(normal|400|300)/', $style)) return $inner;
        if ($tag === 'span' || $tag === 'font' || $tag === 'div' && !self::blockInside($n)) {
            if (trim(strip_tags($inner)) === '' ) return $inner;
            if (preg_match('/font-weight\s*:\s*(bold|[6-9]00)/', $style)) $inner = "<strong>$inner</strong>";
            if (preg_match('/font-style\s*:\s*italic/', $style)) $inner = "<em>$inner</em>";
            if (preg_match('/text-decoration[^;]*underline/', $style)) $inner = "<u>$inner</u>";

            return $tag === 'div' ? "<p>$inner</p>" : $inner;
        }

        $tag = self::RENAME[$tag] ?? $tag;
        if ($tag === 'a') {
            $href = trim((string) $n->getAttribute('href'));
            if (!preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $href) || preg_match('#^\s*(javascript|data|vbscript):#i', $href)) return $inner;
            $ext = preg_match('#^https?://#i', $href);

            return '<a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . ($ext ? ' target="_blank" rel="noopener noreferrer nofollow"' : '') . ">$inner</a>";
        }
        if (!in_array($tag, self::KEEP, true)) return $inner;   // unknown wrapper: keep the text
        if ($tag === 'br' || $tag === 'hr') return "<$tag>";
        if (in_array($tag, ['h2', 'h3', 'h4'], true)) {
            $inner = preg_replace('#</?(strong|b)>#i', '', $inner);   // headings carry their own weight
        }
        $attr = '';
        if ($tag === 'td' || $tag === 'th') {
            foreach (['colspan', 'rowspan'] as $a) if (ctype_digit((string) $n->getAttribute($a)) && (int) $n->getAttribute($a) > 1 && (int) $n->getAttribute($a) <= 20) $attr .= " $a=\"" . (int) $n->getAttribute($a) . '"';
        }
        // A paragraph that only wraps list/heading content (Docs does <li><p>…</p></li>) is flattened.
        if ($tag === 'p' && $n->parentNode && strtolower($n->parentNode->nodeName) === 'li') return $inner;

        return "<$tag$attr>$inner</$tag>";
    }

    private static function blockInside(DOMElement $n): bool
    {
        foreach (['p', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'table', 'blockquote', 'div'] as $t) {
            if ($n->getElementsByTagName($t)->length) return true;
        }

        return false;
    }
}
