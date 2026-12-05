/**
 * Card do protocolo para compartilhar (WhatsApp, status, galeria).
 * A imagem é desenhada no próprio aparelho (canvas) e contém só o protocolo e a data:
 * nunca o texto da reclamação nem dados pessoais.
 */
const W = 1080;
const H = 1350;
const FONT = '"Plus Jakarta Sans", Inter, system-ui, sans-serif';

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });
}

function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

/** Diminui a fonte até o texto caber na largura */
function fitText(ctx, text, weight, size, maxWidth) {
    let s = size;
    do {
        ctx.font = `${weight} ${s}px ${FONT}`;
        s -= 4;
    } while (ctx.measureText(text).width > maxWidth && s > 20);
}

async function drawCard({ protocol, date, url, logo }) {
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');
    if (document.fonts?.ready) await document.fonts.ready;

    // Fundo azul da bandeira
    const bg = ctx.createLinearGradient(0, 0, W, H);
    bg.addColorStop(0, '#183474');
    bg.addColorStop(1, '#1D4FBA');
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, W, H);

    // Faixa azul/branco/dourado no topo e na base
    const stripe = (y) => {
        ctx.fillStyle = '#0EA5E9'; ctx.fillRect(0, y, W / 3, 18);
        ctx.fillStyle = '#FFFFFF'; ctx.fillRect(W / 3, y, W / 3, 18);
        ctx.fillStyle = '#FBCB1F'; ctx.fillRect((2 * W) / 3, y, W / 3, 18);
    };
    stripe(0);
    stripe(H - 18);

    // Brasão
    try {
        const img = await loadImage(logo);
        const h = 230;
        const w = (img.width / img.height) * h;
        ctx.drawImage(img, (W - w) / 2, 90, w, h);
    } catch {
        // sem o brasão o card continua válido
    }

    ctx.textAlign = 'center';
    ctx.fillStyle = '#FFD84D';
    ctx.font = `800 40px ${FONT}`;
    ctx.fillText('VOZ DO MARREQUEIRO', W / 2, 390);

    ctx.fillStyle = '#FFFFFF';
    ctx.font = `800 64px ${FONT}`;
    ctx.fillText('Reclamação registrada!', W / 2, 490);

    // Cartão branco com o protocolo
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,.25)';
    ctx.shadowBlur = 40;
    ctx.shadowOffsetY = 12;
    ctx.fillStyle = '#FFFFFF';
    roundRect(ctx, 90, 560, W - 180, 400, 40);
    ctx.fill();
    ctx.restore();

    ctx.fillStyle = '#5A6683';
    ctx.font = `700 34px ${FONT}`;
    ctx.fillText('PROTOCOLO', W / 2, 650);

    ctx.fillStyle = '#142A5C';
    fitText(ctx, protocol, 800, 150, W - 260);
    ctx.fillText(protocol, W / 2, 810);

    ctx.fillStyle = '#5A6683';
    ctx.font = `500 34px ${FONT}`;
    ctx.fillText(`Registrada em ${date}`, W / 2, 900);

    // Rodapé
    ctx.fillStyle = '#FFFFFF';
    ctx.font = `600 38px ${FONT}`;
    ctx.fillText('Acompanhe o andamento em', W / 2, 1070);
    ctx.fillStyle = '#FFD84D';
    fitText(ctx, url, 800, 44, W - 160);
    ctx.fillText(url, W / 2, 1130);

    ctx.fillStyle = 'rgba(255,255,255,.75)';
    ctx.font = `500 30px ${FONT}`;
    ctx.fillText('Sua voz, nossa comunidade, nossas soluções.', W / 2, 1250);

    return canvas;
}

export default function shareCard(config) {
    return {
        preview: '',
        blob: null,
        busy: true,
        message: '',
        canShareFiles: false,

        async init() {
            try {
                const canvas = await drawCard(config);
                this.preview = canvas.toDataURL('image/png');
                this.blob = await new Promise((r) => canvas.toBlob(r, 'image/png'));
                const file = this.file();
                this.canShareFiles = !!(file && navigator.canShare && navigator.canShare({ files: [file] }));
            } catch {
                this.message = 'Não foi possível gerar a imagem neste aparelho. Anote o número do protocolo.';
            } finally {
                this.busy = false;
            }
        },

        file() {
            return this.blob ? new File([this.blob], `protocolo-${config.protocol}.png`, { type: 'image/png' }) : null;
        },

        async share() {
            const file = this.file();
            if (!file) return;
            if (this.canShareFiles) {
                try {
                    await navigator.share({
                        files: [file],
                        title: `Protocolo ${config.protocol}`,
                        text: `Minha reclamação no Voz do Marrequeiro: protocolo ${config.protocol}. Acompanhe em ${config.url}`,
                    });
                } catch (e) {
                    if (e?.name !== 'AbortError') this.download();
                }
            } else {
                this.download();
            }
        },

        download() {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(this.blob);
            a.download = this.file().name;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
            this.message = 'Imagem salva no seu aparelho.';
        },
    };
}
