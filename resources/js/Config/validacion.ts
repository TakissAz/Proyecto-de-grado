/** Conserva letras Unicode, espacios, apóstrofes y guiones. */
export const soloLetras = (valor: string): string =>
    valor.replace(/[^\p{L}\s'-]/gu, '').replace(/\s{2,}/g, ' ');

/** Conserva únicamente dígitos del 0 al 9. */
export const soloDigitos = (valor: string): string => valor.replace(/\D/g, '');
