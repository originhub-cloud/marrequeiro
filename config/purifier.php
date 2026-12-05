<?php

/*
| Configuração do HTMLPurifier (mews/purifier).
| O perfil "news" é usado no conteúdo das notícias (editor Trix): apenas formatação
| básica e links. Scripts, estilos inline, iframes e eventos são sempre removidos.
*/

return [
    'encoding' => 'UTF-8',
    'finalize' => true,
    'ignoreNonStrings' => false,
    'cachePath' => storage_path('app/purifier'),
    'cacheFileMode' => 0755,
    'settings' => [
        'default' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'HTML.Allowed' => 'div,b,strong,i,em,u,a[href|title],ul,ol,li,p,br,span',
            'CSS.AllowedProperties' => '',
            'AutoFormat.AutoParagraph' => false,
            'AutoFormat.RemoveEmpty' => true,
        ],
        'news' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'HTML.Allowed' => 'div,p,br,strong,b,em,i,u,del,s,a[href|title],ul,ol,li,h1,h2,h3,blockquote,pre,code',
            'CSS.AllowedProperties' => '',
            'Attr.AllowedFrameTargets' => [],
            'URI.AllowedSchemes' => ['http' => true, 'https' => true, 'mailto' => true],
            'HTML.Nofollow' => true,
            'AutoFormat.AutoParagraph' => false,
            'AutoFormat.RemoveEmpty' => false,
        ],
    ],
];
