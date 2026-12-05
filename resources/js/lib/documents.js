export function onlyDigits(value) {
    return String(value ?? '').replace(/\D/g, '');
}

export function isCnpj(value) {
    return onlyDigits(value).length === 14;
}

export function maskDocument(value) {
    const digits = onlyDigits(value).slice(0, 14);

    if (digits.length <= 11) {
        return digits.replace(
            /^(\d{3})(\d{0,3})(\d{0,3})(\d{0,2}).*/,
            (_, area, first, second, check) =>
                area + (first ? '.' + first : '') + (second ? '.' + second : '') + (check ? '-' + check : ''),
        );
    }

    return digits.replace(
        /^(\d{2})(\d{0,3})(\d{0,3})(\d{0,4})(\d{0,2}).*/,
        (_, branch, block, digits, order, check) =>
            branch +
            (block ? '.' + block : '') +
            (digits ? '.' + digits : '') +
            (order ? '/' + order : '') +
            (check ? '-' + check : ''),
    );
}

export function titleCaseCity(city) {
    return city.toLowerCase().replace(/(^|\s)\S/g, (character) => character.toUpperCase());
}
