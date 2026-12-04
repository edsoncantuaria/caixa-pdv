<?php

namespace App\Domain\Nfe;

use App\Domain\Exceptions\DomainException;
use DOMDocument;
use DOMElement;
use DOMXPath;

class NfeParser
{
    private const NS = 'http://www.portalfiscal.inf.br/nfe';

    private const MAX_BYTES = 1024 * 1024;

    public function parse(string $xml): Nfe
    {
        if (strlen($xml) > self::MAX_BYTES) {
            throw new DomainException('O arquivo XML é maior que 1 MB. Envie o XML original da NF-e.');
        }

        $trimmed = trim($xml);
        if ($trimmed === '') {
            throw new DomainException('O XML da NF-e está vazio.');
        }

        if (preg_match('/<!DOCTYPE\b/i', $trimmed) === 1) {
            throw new DomainException('O XML contém DOCTYPE, o que não é permitido por segurança.');
        }

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $dom = new DOMDocument;
        $loaded = $dom->loadXML($trimmed, LIBXML_NONET | LIBXML_NONET | LIBXML_NOCDATA);

        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded || $dom->documentElement === null) {
            $detail = $errors[0]->message ?? 'estrutura inválida';
            $detail = trim(preg_replace('/\s+/', ' ', $detail) ?? $detail);
            throw new DomainException('O arquivo não é um XML de NF-e válido: '.$detail.'.');
        }

        $root = $dom->documentElement;
        $rootName = $root->localName ?? $root->nodeName;

        if (! in_array($rootName, ['nfeProc', 'NFe'], true)) {
            throw new DomainException('O XML enviado não é uma NF-e/NFC-e. Envie o arquivo XML da nota (nfeProc ou NFe).');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('n', self::NS);

        $inf = $this->firstElement($xpath, '//n:infNFe');
        if (! $inf instanceof DOMElement) {
            // Tenta sem namespace (alguns XMLs avulsos)
            $xpathNoNs = new DOMXPath($dom);
            $inf = $this->firstElement($xpathNoNs, '//*[local-name()="infNFe"]');
            if (! $inf instanceof DOMElement) {
                throw new DomainException('O XML da NF-e não contém o bloco infNFe.');
            }

            return $this->parseFromInf($dom, $inf, false);
        }

        return $this->parseFromInf($dom, $inf, true);
    }

    private function parseFromInf(DOMDocument $dom, DOMElement $inf, bool $namespaced): Nfe
    {
        $xp = $this->xp($dom, $namespaced);

        $id = $inf->getAttribute('Id');
        $accessKey = preg_replace('/\D/', '', $id) ?? '';
        if (str_starts_with($id, 'NFe') && strlen($accessKey) === 44) {
            // ok
        } elseif (strlen($accessKey) !== 44) {
            // tenta pegar de chNFe no protNFe
            $accessKey = $this->digits($this->text($xp, '//*[local-name()="protNFe"]/*[local-name()="infProt"]/*[local-name()="chNFe"]'));
        }

        $ide = $this->firstElement($xp, '//*[local-name()="ide"]', $inf);
        $emit = $this->firstElement($xp, '//*[local-name()="emit"]', $inf);
        $dest = $this->firstElement($xp, '//*[local-name()="dest"]', $inf);
        $totalNode = $this->firstElement($xp, '//*[local-name()="total"]/*[local-name()="ICMSTot"]', $inf);

        if (! $emit instanceof DOMElement) {
            throw new DomainException('O XML da NF-e não contém os dados do emitente (emit).');
        }

        $items = [];
        foreach ($xp->query('.//*[local-name()="det"]', $inf) ?: [] as $det) {
            if (! $det instanceof DOMElement) {
                continue;
            }
            $items[] = $this->parseItem($xp, $det);
        }

        if ($items === []) {
            throw new DomainException('O XML da NF-e não contém nenhum item (det).');
        }

        if (! $totalNode instanceof DOMElement) {
            throw new DomainException('O XML da NF-e não contém os totais (ICMSTot).');
        }

        $number = $this->text($xp, './/*[local-name()="nNF"]', $ide) ?? '0';
        $series = $this->text($xp, './/*[local-name()="serie"]', $ide);
        $model = $this->text($xp, './/*[local-name()="mod"]', $ide) ?? '';
        $issuedAt = $this->text($xp, './/*[local-name()="dhEmi"]', $ide)
            ?? $this->text($xp, './/*[local-name()="dEmi"]', $ide);
        $nature = $this->text($xp, './/*[local-name()="natOp"]', $ide);
        $protocol = $this->text($xp, '//*[local-name()="protNFe"]/*[local-name()="infProt"]/*[local-name()="nProt"]');

        return new Nfe(
            accessKey: $accessKey,
            number: $number,
            series: $series,
            model: $model,
            issuedAt: $issuedAt,
            nature: $nature,
            protocol: $protocol,
            issuer: $this->parseParty($xp, $emit),
            recipient: $dest instanceof DOMElement ? $this->parseParty($xp, $dest) : null,
            items: $items,
            totals: $this->parseTotals($xp, $totalNode),
        );
    }

    private function parseParty(DOMXPath $xp, DOMElement $node): NfeParty
    {
        $cnpj = $this->digitsOrNull($this->text($xp, './/*[local-name()="CNPJ"]', $node));
        $cpf = $this->digitsOrNull($this->text($xp, './/*[local-name()="CPF"]', $node));
        $name = $this->text($xp, './/*[local-name()="xNome"]', $node) ?? 'Sem nome';
        $trade = $this->text($xp, './/*[local-name()="xFant"]', $node);
        $ie = $this->text($xp, './/*[local-name()="IE"]', $node);

        $addressParts = array_filter([
            $this->text($xp, './/*[local-name()="enderEmit"]/*[local-name()="xLgr"]', $node)
                ?? $this->text($xp, './/*[local-name()="enderDest"]/*[local-name()="xLgr"]', $node),
            $this->text($xp, './/*[local-name()="enderEmit"]/*[local-name()="nro"]', $node)
                ?? $this->text($xp, './/*[local-name()="enderDest"]/*[local-name()="nro"]', $node),
            $this->text($xp, './/*[local-name()="enderEmit"]/*[local-name()="xMun"]', $node)
                ?? $this->text($xp, './/*[local-name()="enderDest"]/*[local-name()="xMun"]', $node),
            $this->text($xp, './/*[local-name()="enderEmit"]/*[local-name()="UF"]', $node)
                ?? $this->text($xp, './/*[local-name()="enderDest"]/*[local-name()="UF"]', $node),
        ], fn (?string $v) => $v !== null && $v !== '');

        return new NfeParty(
            cnpj: $cnpj,
            cpf: $cpf,
            name: $name,
            tradeName: $trade,
            stateRegistration: $ie,
            address: $addressParts === [] ? null : implode(', ', $addressParts),
        );
    }

    private function parseItem(DOMXPath $xp, DOMElement $det): NfeItem
    {
        $prod = $this->firstElement($xp, './/*[local-name()="prod"]', $det);
        if (! $prod instanceof DOMElement) {
            throw new DomainException('Um item da NF-e está sem o bloco prod.');
        }

        $nItem = (int) ($det->getAttribute('nItem') ?: '0');
        $code = $this->text($xp, './/*[local-name()="cProd"]', $prod) ?? '';
        $name = $this->text($xp, './/*[local-name()="xProd"]', $prod) ?? 'Item sem descrição';
        $barcode = $this->parseBarcode($xp, $prod);
        $ncm = $this->text($xp, './/*[local-name()="NCM"]', $prod);
        $cfop = $this->text($xp, './/*[local-name()="CFOP"]', $prod);
        $unit = $this->text($xp, './/*[local-name()="uCom"]', $prod) ?? 'UN';
        $qCom = $this->decimal($this->text($xp, './/*[local-name()="qCom"]', $prod) ?? '0');
        $vUnCom = $this->moneyToCents($this->text($xp, './/*[local-name()="vUnCom"]', $prod) ?? '0');
        $vProd = $this->moneyToCents($this->text($xp, './/*[local-name()="vProd"]', $prod) ?? '0');
        $vDesc = $this->moneyToCents($this->text($xp, './/*[local-name()="vDesc"]', $prod) ?? '0');

        return new NfeItem(
            line: $nItem,
            code: $code,
            barcode: $barcode,
            name: $name,
            ncm: $ncm,
            cfop: $cfop,
            unit: $unit,
            quantity: $qCom,
            unitPriceCents: $vUnCom,
            totalCents: $vProd,
            discountCents: $vDesc,
        );
    }

    private function parseBarcode(DOMXPath $xp, DOMElement $prod): ?string
    {
        foreach (['.//*[local-name()="cEAN"]', './/*[local-name()="cEANTrib"]'] as $path) {
            $value = $this->text($xp, $path, $prod);
            if ($value === null) {
                continue;
            }
            $normalized = strtoupper(trim($value));
            if ($normalized === '' || $normalized === 'SEM GTIN') {
                continue;
            }
            $digits = preg_replace('/\D/', '', $normalized) ?? '';
            if ($digits === '' || preg_match('/^0+$/', $digits) === 1) {
                continue;
            }

            return $digits;
        }

        return null;
    }

    private function parseTotals(DOMXPath $xp, DOMElement $node): NfeTotals
    {
        return new NfeTotals(
            productsCents: $this->moneyToCents($this->text($xp, './/*[local-name()="vProd"]', $node) ?? '0'),
            discountCents: $this->moneyToCents($this->text($xp, './/*[local-name()="vDesc"]', $node) ?? '0'),
            freightCents: $this->moneyToCents($this->text($xp, './/*[local-name()="vFrete"]', $node) ?? '0'),
            icmsCents: $this->moneyToCents($this->text($xp, './/*[local-name()="vICMS"]', $node) ?? '0'),
            stCents: $this->moneyToCents($this->text($xp, './/*[local-name()="vST"]', $node) ?? '0'),
            ipiCents: $this->moneyToCents($this->text($xp, './/*[local-name()="vIPI"]', $node) ?? '0'),
            totalCents: $this->moneyToCents($this->text($xp, './/*[local-name()="vNF"]', $node) ?? '0'),
        );
    }

    private function xp(DOMDocument $dom, bool $namespaced): DOMXPath
    {
        $xp = new DOMXPath($dom);
        if ($namespaced) {
            $xp->registerNamespace('n', self::NS);
        }

        return $xp;
    }

    private function firstElement(DOMXPath $xp, string $expression, ?DOMElement $context = null): ?DOMElement
    {
        $nodes = $xp->query($expression, $context);
        if ($nodes === false || $nodes->length === 0) {
            return null;
        }
        $node = $nodes->item(0);

        return $node instanceof DOMElement ? $node : null;
    }

    private function text(DOMXPath $xp, string $expression, ?DOMElement $context = null): ?string
    {
        $nodes = $xp->query($expression, $context);
        if ($nodes === false || $nodes->length === 0) {
            return null;
        }
        $node = $nodes->item(0);
        if ($node === null) {
            return null;
        }
        $value = trim($node->textContent);

        return $value === '' ? null : $value;
    }

    private function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    private function digitsOrNull(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $digits = $this->digits($value);

        return $digits === '' ? null : $digits;
    }

    private function moneyToCents(string $value): int
    {
        $clean = trim($value);
        if ($clean === '' || ! is_numeric($clean)) {
            return 0;
        }

        return (int) round((float) $clean * 100);
    }

    private function decimal(string $value): float
    {
        $clean = trim($value);

        return is_numeric($clean) ? (float) $clean : 0.0;
    }
}
