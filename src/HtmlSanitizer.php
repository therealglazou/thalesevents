<?php
declare(strict_types=1);

/**
 * Filtre HTML par liste blanche pour le texte riche (descriptions, mails).
 * Toute balise / attribut non listé est retiré ; les URL sont restreintes à http(s), mailto et chemins relatifs.
 */
final class HtmlSanitizer
{
    private const TAGS = [
        'p' => [], 'br' => [], 'div' => [], 'span' => [], 'hr' => [],
        'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [], 's' => [], 'strike' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'blockquote' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'width', 'height'],
    ];
    /** Classes autorisées (carte Google Maps insérée par l'éditeur) ; toute autre classe est retirée. */
    private const CLASSES = ['te-map', 'te-map__img', 'te-map__btn'];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'form', 'textarea', 'select', 'button', 'head', 'title', 'meta', 'link'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="__root">' . $html . '</div></body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root');
        if (!$root) {
            return '';
        }
        self::walk($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        $out = trim($out);
        // Contenu vide de l'éditeur (ex. "<br>" ou "<p><br></p>")
        if (trim(strip_tags($out, '<img>')) === '') {
            return '';
        }
        return $out;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction || $child instanceof DOMCdataSection) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }
            self::walk($child);
            if (!array_key_exists($tag, self::TAGS)) {
                // Balise inconnue : on conserve son contenu.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            $allowed = self::TAGS[$tag];
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if ($name === 'class' && in_array($tag, ['div', 'p', 'a', 'img'], true)) {
                    $keep = array_values(array_intersect(preg_split('/\s+/', trim($attr->value)) ?: [], self::CLASSES));
                    if ($keep) {
                        $child->setAttribute('class', implode(' ', $keep));
                        continue;
                    }
                }
                if (!in_array($name, $allowed, true)) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a') {
                $href = self::safeUrl($child->getAttribute('href'), true);
                if ($href === null) {
                    $child->removeAttribute('href');
                } else {
                    $child->setAttribute('href', $href);
                    $child->setAttribute('target', '_blank');
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }
            if ($tag === 'img') {
                $src = self::safeUrl($child->getAttribute('src'), false);
                if ($src === null) {
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('src', $src);
                foreach (['width', 'height'] as $dim) {
                    if ($child->hasAttribute($dim) && !ctype_digit($child->getAttribute($dim))) {
                        $child->removeAttribute($dim);
                    }
                }
            }
        }
    }

    private static function safeUrl(string $url, bool $allowMailto): ?string
    {
        $url = trim(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
        if ($url === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $url) || ($allowMailto && preg_match('#^mailto:#i', $url))) {
            return $url;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        return null;
    }

    /** Rend les URL relatives absolues (nécessaire dans les mails). */
    public static function absolutize(string $html): string
    {
        $origin = preg_replace('#^(https?://[^/]+).*$#', '$1', Config::baseUrl());
        return (string) preg_replace('#(src|href)="/(?!/)#', '$1="' . $origin . '/', $html);
    }

    public static function toText(string $html): string
    {
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $html = preg_replace('#</(p|div|h[1-6]|li|blockquote|tr)>#i', "\n", (string) $html);
        $html = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', (string) $html);
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
