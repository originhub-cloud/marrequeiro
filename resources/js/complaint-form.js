import axios from 'axios';

/**
 * Formulário simplificado de reclamação (uma única tela, pensado para celular).
 * Envia tudo em uma requisição multipart com indicador de progresso; o servidor revalida tudo.
 */
export default function complaintForm(config) {
    return {
        uploadRules: config.uploadRules,
        maxFiles: config.maxFiles,
        submitUrl: config.submitUrl,
        form: {
            complaint_category_id: config.preselectedCategory ? String(config.preselectedCategory) : '',
            title: '',
            description: '',
            frequency: 'occasional',
            is_anonymous: config.loggedIn ? '0' : '1',
            reporter_name: config.userName || '',
            terms: false,
        },
        files: [],
        errors: {},
        submitting: false,
        progress: 0,
        fileError: '',

        err(field) {
            return this.errors[field] ? this.errors[field][0] : '';
        },

        validate() {
            const e = {};
            const f = this.form;
            if (f.title.trim().length < 5) e.title = [f.title.trim() ? 'O título deve ter pelo menos 5 caracteres.' : 'Informe um título para a reclamação.'];
            if (f.description.trim().length < 10) e.description = [f.description.trim() ? 'Conte um pouco mais (pelo menos 10 caracteres).' : 'Descreva o problema.'];
            if (f.is_anonymous === '0' && f.reporter_name.trim().length < 2) e.reporter_name = ['Informe seu nome ou escolha a reclamação anônima.'];
            if (!f.terms) e.terms = ['É necessário aceitar os Termos de Uso e a Política de Privacidade.'];
            this.errors = e;

            return Object.keys(e).length === 0;
        },

        focusFirstError() {
            this.$nextTick(() => {
                const el = this.$root.querySelector('[aria-invalid="true"]');
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    el.focus({ preventScroll: true });
                } else {
                    this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        // ---------- Anexos (opcionais) ----------
        typeOf(file) {
            const ext = file.name.split('.').pop().toLowerCase();
            for (const [type, rule] of Object.entries(this.uploadRules)) {
                if (rule.mimes.includes(file.type) || rule.extensions.includes(ext)) return type;
            }
            return null;
        },
        addFiles(fileList) {
            this.fileError = '';
            for (const file of Array.from(fileList)) {
                if (this.files.length >= this.maxFiles) {
                    this.fileError = `Você pode anexar no máximo ${this.maxFiles} arquivos.`;
                    break;
                }
                const type = this.typeOf(file);
                if (!type) {
                    this.fileError = `"${file.name}" não é um formato aceito. Envie fotos, vídeos, áudios ou PDF.`;
                    continue;
                }
                if (file.size > this.uploadRules[type].max_kb * 1024) {
                    this.fileError = `"${file.name}" excede o limite de ${this.formatSize(this.uploadRules[type].max_kb * 1024)}.`;
                    continue;
                }
                this.files.push({
                    id: crypto.randomUUID ? crypto.randomUUID() : String(Date.now() + Math.random()),
                    file,
                    type,
                    name: file.name,
                    size: file.size,
                    preview: type === 'image' ? URL.createObjectURL(file) : null,
                });
            }
            if (this.$refs.fileInput) this.$refs.fileInput.value = '';
        },
        removeFile(id) {
            const f = this.files.find((x) => x.id === id);
            if (f?.preview) URL.revokeObjectURL(f.preview);
            this.files = this.files.filter((x) => x.id !== id);
        },
        formatSize(bytes) {
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1048576) return `${(bytes / 1024).toFixed(1).replace('.', ',')} KB`;
            return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
        },
        typeLabel(type) {
            return this.uploadRules[type]?.label || 'Arquivo';
        },

        // ---------- Envio ----------
        async submit() {
            if (this.submitting) return;
            if (!this.validate()) {
                this.focusFirstError();
                return;
            }
            this.submitting = true;
            this.progress = 0;
            const data = new FormData();
            for (const [key, value] of Object.entries(this.form)) {
                if (typeof value === 'boolean') data.append(key, value ? '1' : '0');
                else if (value !== null && value !== '') data.append(key, value);
            }
            if (this.form.is_anonymous === '1') data.delete('reporter_name');
            this.files.forEach((f) => data.append('attachments[]', f.file, f.name));

            try {
                const response = await axios.post(this.submitUrl, data, {
                    headers: { Accept: 'application/json' },
                    onUploadProgress: (e) => { if (e.total) this.progress = Math.round((e.loaded * 100) / e.total); },
                });
                window.location.href = response.data.redirect;
            } catch (error) {
                this.submitting = false;
                const status = error.response?.status;
                if (status === 422) {
                    const out = {};
                    for (const [key, messages] of Object.entries(error.response.data.errors || {})) {
                        out[key.startsWith('attachments') ? 'attachments' : key] = messages;
                    }
                    this.errors = out;
                } else if (status === 429) {
                    this.errors = { general: ['Muitas tentativas em pouco tempo. Aguarde alguns minutos e tente novamente.'] };
                } else if (status === 413) {
                    this.errors = { general: ['Os arquivos são grandes demais. Remova alguns anexos e tente novamente.'] };
                } else if (status === 419) {
                    this.errors = { general: ['Sua sessão expirou. Recarregue a página e tente novamente.'] };
                } else {
                    this.errors = { general: ['Não foi possível enviar agora. Verifique sua conexão e tente novamente.'] };
                }
                this.focusFirstError();
            }
        },
    };
}
