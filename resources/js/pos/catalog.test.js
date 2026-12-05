import { describe, expect, it } from 'vitest';
import { filterProducts, findProductByCode } from './catalog';
import { isCnpj, maskDocument, onlyDigits, titleCaseCity } from '../lib/documents';

const products = [
    { id: 1, display_name: 'Café coado', sku: 'CAF01', barcode: '7891000100103', category_id: 10 },
    { id: 2, display_name: 'Pão de queijo', sku: 'PAO02', barcode: '7891000100202', category_id: 20 },
];

describe('filterProducts', () => {
    it('filters by category and search term', () => {
        expect(filterProducts(products, 'café', 'all').map((product) => product.id)).toEqual([1]);
        expect(filterProducts(products, '', '20').map((product) => product.id)).toEqual([2]);
        expect(filterProducts(products, '7891000100202', 'all').map((product) => product.id)).toEqual([2]);
    });

    it('returns every product for an empty search and all categories', () => {
        expect(filterProducts(products, '', 'all')).toHaveLength(2);
    });
});

describe('findProductByCode', () => {
    it('finds a product by barcode or sku', () => {
        expect(findProductByCode(products, '7891000100103')?.id).toBe(1);
        expect(findProductByCode(products, 'PAO02')?.id).toBe(2);
    });

    it('returns undefined for an unknown code', () => {
        expect(findProductByCode(products, '000')).toBeUndefined();
    });
});

describe('document helpers', () => {
    it('keeps digits only and detects CNPJ length', () => {
        expect(onlyDigits('11.222.333/0001-81')).toBe('11222333000181');
        expect(isCnpj('11222333000181')).toBe(true);
        expect(isCnpj('11222333001')).toBe(false);
    });

    it('masks CPF and CNPJ progressively', () => {
        expect(maskDocument('11222333001')).toBe('112.223.330-01');
        expect(maskDocument('11222333000181')).toBe('11.222.333/0001-81');
        expect(maskDocument('123')).toBe('123');
    });

    it('title-cases a city name', () => {
        expect(titleCaseCity('são paulo')).toBe('São Paulo');
    });
});
