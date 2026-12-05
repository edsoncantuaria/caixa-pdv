<?php

namespace App\Domain\Nfe;

use DOMDocument;
use DOMElement;
use DOMXPath;

class NfeXml
{
    private const NS = 'http://www.portalfiscal.inf.br/nfe';

    private readonly DOMXPath $xp;

    public function __construct(DOMDocument $dom, bool $namespaced)
    {
        $this->xp = new DOMXPath($dom);
        if ($namespaced) {
            $this->xp->registerNamespace('n', self::NS);
        }
    }

    /**
     * @return iterable<DOMElement>
     */
    public function elements(string $expression, ?DOMElement $context = null): iterable
    {
        $nodes = $this->xp->query($expression, $context);
        if ($nodes === false) {
            return;
        }

        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                yield $node;
            }
        }
    }

    public function firstElement(string $expression, ?DOMElement $context = null): ?DOMElement
    {
        foreach ($this->elements($expression, $context) as $node) {
            return $node;
        }

        return null;
    }

    public function text(string $expression, ?DOMElement $context = null): ?string
    {
        $node = $this->firstElement($expression, $context);
        if ($node === null) {
            return null;
        }

        $value = trim($node->textContent);

        return $value === '' ? null : $value;
    }

    public function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    public function digitsOrNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = $this->digits($value);

        return $digits === '' ? null : $digits;
    }

    public function moneyToCents(string $value): int
    {
        $clean = trim($value);
        if ($clean === '' || ! is_numeric($clean)) {
            return 0;
        }

        return (int) round((float) $clean * 100);
    }

    public function decimal(string $value): float
    {
        $clean = trim($value);

        return is_numeric($clean) ? (float) $clean : 0.0;
    }
}
