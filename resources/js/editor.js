import 'trix';
import 'trix/dist/trix.css';

// Upload de arquivos dentro do editor desabilitado (o conteúdo é sanitizado no servidor)
document.addEventListener('trix-file-accept', (event) => event.preventDefault());
