import { isCnpj as isCnpjDigits, maskDocument, onlyDigits, titleCaseCity } from '../lib/documents';

export const documentField = ({ url, nameId, cityId }) => ({
    value: '',
    status: '',
    loading: false,

    digits() {
        return onlyDigits(this.value);
    },

    isCnpj() {
        return isCnpjDigits(this.value);
    },

    mask() {
        this.value = maskDocument(this.value);
        this.status = '';
    },

    async lookup() {
        this.loading = true;
        this.status = '';
        try {
            const response = await fetch(url.replace('__CNPJ__', this.digits()), {
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            if (!response.ok) {
                this.status = data.message || 'Não foi possível consultar o CNPJ.';
                return;
            }

            this.fillField(nameId, data.nome_fantasia || data.razao_social);
            this.fillField(cityId, data.municipio ? titleCaseCity(data.municipio) : '');
            const place = [data.municipio, data.uf].filter(Boolean).join('/');
            this.status = `${data.razao_social} — situação ${data.situacao.toLowerCase()}${place ? ' — ' + place : ''}`;
        } catch {
            this.status = 'Sem conexão. Preencha os dados manualmente.';
        } finally {
            this.loading = false;
        }
    },

    fillField(id, text) {
        const element = document.getElementById(id);
        if (element && text && !element.value.trim()) element.value = text;
    },
});
