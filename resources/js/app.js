import './bootstrap';

import Alpine from 'alpinejs';
import complaintForm from './complaint-form';
import shareCard from './share-card';
import mobilePager from './mobile-pager';

window.Alpine = Alpine;

Alpine.data('complaintForm', complaintForm);
Alpine.data('shareCard', shareCard);
Alpine.data('mobilePager', mobilePager);

/**
 * Máscara do protocolo: o morador digita só os números e os hífens aparecem sozinhos.
 * Formato: ordem no mês + mês e ano (MM-AA) → 01-12-26 (ou 123-12-26 a partir da 100ª do mês).
 */
export function formatProtocol(value) {
    const d = String(value).replace(/\D/g, '').slice(0, 8);
    if (d.length <= 6) return d.match(/.{1,2}/g)?.join('-') ?? '';
    return [d.slice(0, d.length - 4), ...d.slice(-4).match(/.{2}/g)].join('-');
}
window.formatProtocol = formatProtocol;

// <input data-protocol-mask>
document.addEventListener('input', (event) => {
    const el = event.target;
    if (el instanceof HTMLInputElement && el.hasAttribute('data-protocol-mask')) {
        el.value = formatProtocol(el.value);
    }
});

// Confirmação antes de ações destrutivas: <form data-confirm="Mensagem">
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

// Estado de carregamento em formulários: <form data-loading>
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.hasAttribute('data-loading') && !event.defaultPrevented) {
        form.querySelectorAll('button[type="submit"]').forEach((btn) => {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            btn.dataset.originalText = btn.innerHTML;
            btn.innerHTML = '<svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg> Aguarde…';
        });
    }
});

// Selecionar todos em tabelas com ações em lote
document.addEventListener('change', (event) => {
    const el = event.target;
    if (el instanceof HTMLInputElement && el.dataset.checkAll) {
        document.querySelectorAll(`input[data-check-item="${el.dataset.checkAll}"]`).forEach((cb) => {
            cb.checked = el.checked;
            cb.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }
});

Alpine.start();
