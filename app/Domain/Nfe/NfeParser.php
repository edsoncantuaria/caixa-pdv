<?php

namespace App\Domain\Nfe;

use App\Domain\Exceptions\DomainException;
use DOMDocument;
use DOMElement;

class NfeParser
{
    private const MAX_BYTES = 1024 * 1024;

    public function parse(string $xml): Nfe
    {
        $trimmed = $this->sanitize($xml);
        $dom = $this->loadDocument($trimmed);
        $this->guardRootName($dom);
        [$inf, $namespaced] = $this->findInfBlock($dom);

        return $this->parseFromInf($dom, $inf, $namespaced);
    }

    private function sanitize(string $xml): string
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

        return $trimmed;
    }

    private function loadDocument(string $xml): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $dom = new DOMDocument;
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);

        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded || $dom->documentElement === null) {
            $detail = $errors[0]->message ?? 'estrutura inválida';
            $detail = trim(preg_replace('/\s+/', ' ', $detail) ?? $detail);
            throw new DomainException('O arquivo não é um XML de NF-e válido: '.$detail.'.');
        }

        return $dom;
    }

    private function guardRootName(DOMDocument $dom): void
    {
        $root = $dom->documentElement;
        $rootName = $root->localName ?? $root->nodeName;

        if (! in_array($rootName, ['nfeProc', 'NFe'], true)) {
            throw new DomainException('O XML enviado não é uma NF-e/NFC-e. Envie o arquivo XML da nota (nfeProc ou NFe).');
        }
    }

    /**
     * @return array{0: DOMElement, 1: bool}
     */
    private function findInfBlock(DOMDocument $dom): array
    {
        $namespaced = new NfeXml($dom, true);
        $inf = $namespaced->firstElement('//n:infNFe');
        if ($inf instanceof DOMElement) {
            return [$inf, true];
        }

        $inf = (new NfeXml($dom, false))->firstElement('//*[local-name()="infNFe"]');
        if ($inf instanceof DOMElement) {
            return [$inf, false];
        }

        throw new DomainException('O XML da NF-e não contém o bloco infNFe.');
    }

    private function parseFromInf(DOMDocument $dom, DOMElement $inf, bool $namespaced): Nfe
    {
        $xml = new NfeXml($dom, $namespaced);
        $accessKey = $this->extractAccessKey($xml, $inf);

        $ide = $xml->firstElement('//*[local-name()="ide"]', $inf);
        $emit = $xml->firstElement('//*[local-name()="emit"]', $inf);
        $dest = $xml->firstElement('//*[local-name()="dest"]', $inf);
        $totalNode = $xml->firstElement('//*[local-name()="total"]/*[local-name()="ICMSTot"]', $inf);

        if (! $emit instanceof DOMElement) {
            throw new DomainException('O XML da NF-e não contém os dados do emitente (emit).');
        }

        $items = $this->collectItems($xml, $inf);
        if ($items === []) {
            throw new DomainException('O XML da NF-e não contém nenhum item (det).');
        }

        if (! $totalNode instanceof DOMElement) {
            throw new DomainException('O XML da NF-e não contém os totais (ICMSTot).');
        }

        return new Nfe(
            accessKey: $accessKey,
            number: $xml->text('.//*[local-name()="nNF"]', $ide) ?? '0',
            series: $xml->text('.//*[local-name()="serie"]', $ide),
            model: $xml->text('.//*[local-name()="mod"]', $ide) ?? '',
            issuedAt: $xml->text('.//*[local-name()="dhEmi"]', $ide)
                ?? $xml->text('.//*[local-name()="dEmi"]', $ide),
            nature: $xml->text('.//*[local-name()="natOp"]', $ide),
            protocol: $xml->text('//*[local-name()="protNFe"]/*[local-name()="infProt"]/*[local-name()="nProt"]'),
            issuer: $this->parseParty($xml, $emit),
            recipient: $dest instanceof DOMElement ? $this->parseParty($xml, $dest) : null,
            items: $items,
            totals: $this->parseTotals($xml, $totalNode),
        );
    }

    private function extractAccessKey(NfeXml $xml, DOMElement $inf): string
    {
        $id = $inf->getAttribute('Id');
        $accessKey = $xml->digits($id);

        if (str_starts_with($id, 'NFe') && strlen($accessKey) === 44) {
            return $accessKey;
        }

        if (strlen($accessKey) !== 44) {
            $fromProtocol = $xml->text('//*[local-name()="protNFe"]/*[local-name()="infProt"]/*[local-name()="chNFe"]');

            return $xml->digits($fromProtocol ?? '');
        }

        return $accessKey;
    }

    /**
     * @return array<int, NfeItem>
     */
    private function collectItems(NfeXml $xml, DOMElement $inf): array
    {
        $items = [];
        foreach ($xml->elements('.//*[local-name()="det"]', $inf) as $det) {
            $items[] = $this->parseItem($xml, $det);
        }

        return $items;
    }

    private function parseParty(NfeXml $xml, DOMElement $node): NfeParty
    {
        $addressParts = array_filter([
            $xml->text('.//*[local-name()="enderEmit"]/*[local-name()="xLgr"]', $node)
                ?? $xml->text('.//*[local-name()="enderDest"]/*[local-name()="xLgr"]', $node),
            $xml->text('.//*[local-name()="enderEmit"]/*[local-name()="nro"]', $node)
                ?? $xml->text('.//*[local-name()="enderDest"]/*[local-name()="nro"]', $node),
            $xml->text('.//*[local-name()="enderEmit"]/*[local-name()="xMun"]', $node)
                ?? $xml->text('.//*[local-name()="enderDest"]/*[local-name()="xMun"]', $node),
            $xml->text('.//*[local-name()="enderEmit"]/*[local-name()="UF"]', $node)
                ?? $xml->text('.//*[local-name()="enderDest"]/*[local-name()="UF"]', $node),
        ], fn (?string $value) => $value !== null && $value !== '');

        return new NfeParty(
            cnpj: $xml->digitsOrNull($xml->text('.//*[local-name()="CNPJ"]', $node)),
            cpf: $xml->digitsOrNull($xml->text('.//*[local-name()="CPF"]', $node)),
            name: $xml->text('.//*[local-name()="xNome"]', $node) ?? 'Sem nome',
            tradeName: $xml->text('.//*[local-name()="xFant"]', $node),
            stateRegistration: $xml->text('.//*[local-name()="IE"]', $node),
            address: $addressParts === [] ? null : implode(', ', $addressParts),
        );
    }

    private function parseItem(NfeXml $xml, DOMElement $det): NfeItem
    {
        $prod = $xml->firstElement('.//*[local-name()="prod"]', $det);
        if (! $prod instanceof DOMElement) {
            throw new DomainException('Um item da NF-e está sem o bloco prod.');
        }

        return new NfeItem(
            line: (int) ($det->getAttribute('nItem') ?: '0'),
            code: $xml->text('.//*[local-name()="cProd"]', $prod) ?? '',
            barcode: $this->parseBarcode($xml, $prod),
            name: $xml->text('.//*[local-name()="xProd"]', $prod) ?? 'Item sem descrição',
            ncm: $xml->text('.//*[local-name()="NCM"]', $prod),
            cfop: $xml->text('.//*[local-name()="CFOP"]', $prod),
            unit: $xml->text('.//*[local-name()="uCom"]', $prod) ?? 'UN',
            quantity: $xml->decimal($xml->text('.//*[local-name()="qCom"]', $prod) ?? '0'),
            unitPriceCents: $xml->moneyToCents($xml->text('.//*[local-name()="vUnCom"]', $prod) ?? '0'),
            totalCents: $xml->moneyToCents($xml->text('.//*[local-name()="vProd"]', $prod) ?? '0'),
            discountCents: $xml->moneyToCents($xml->text('.//*[local-name()="vDesc"]', $prod) ?? '0'),
        );
    }

    private function parseBarcode(NfeXml $xml, DOMElement $prod): ?string
    {
        foreach (['.//*[local-name()="cEAN"]', './/*[local-name()="cEANTrib"]'] as $path) {
            $value = $xml->text($path, $prod);
            if ($value === null) {
                continue;
            }

            $normalized = strtoupper(trim($value));
            if ($normalized === '' || $normalized === 'SEM GTIN') {
                continue;
            }

            $digits = $xml->digits($normalized);
            if ($digits === '' || preg_match('/^0+$/', $digits) === 1) {
                continue;
            }

            return $digits;
        }

        return null;
    }

    private function parseTotals(NfeXml $xml, DOMElement $node): NfeTotals
    {
        return new NfeTotals(
            productsCents: $xml->moneyToCents($xml->text('.//*[local-name()="vProd"]', $node) ?? '0'),
            discountCents: $xml->moneyToCents($xml->text('.//*[local-name()="vDesc"]', $node) ?? '0'),
            freightCents: $xml->moneyToCents($xml->text('.//*[local-name()="vFrete"]', $node) ?? '0'),
            icmsCents: $xml->moneyToCents($xml->text('.//*[local-name()="vICMS"]', $node) ?? '0'),
            stCents: $xml->moneyToCents($xml->text('.//*[local-name()="vST"]', $node) ?? '0'),
            ipiCents: $xml->moneyToCents($xml->text('.//*[local-name()="vIPI"]', $node) ?? '0'),
            totalCents: $xml->moneyToCents($xml->text('.//*[local-name()="vNF"]', $node) ?? '0'),
        );
    }
}
