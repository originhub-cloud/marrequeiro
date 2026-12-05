<?php

return [
    'name' => 'Voz do Marrequeiro',
    'slogan' => 'Sua voz, nossa comunidade, nossas soluções.',

    'admin' => [
        'name' => env('VOZ_ADMIN_NAME', 'Administrador'),
        'email' => env('VOZ_ADMIN_EMAIL'),
        'password' => env('VOZ_ADMIN_PASSWORD'),
    ],

    // Endereço secreto da tela de login (não há link público para ela).
    // Defina VOZ_AUTH_PATH no .env; sem ele, deriva-se um caminho imprevisível da APP_KEY.
    'auth_path' => trim((string) env('VOZ_AUTH_PATH'), '/') ?: 'acesso-'.substr(hash('sha256', env('APP_KEY').'|voz-auth'), 0, 16),

    // Disco privado onde ficam as evidências (nunca acessível diretamente pela web)
    'private_disk' => env('VOZ_PRIVATE_DISK', 'local'),
    // Disco público para imagens já revisadas/autorizadas (mural, notícias, resultados)
    'public_disk' => env('VOZ_PUBLIC_DISK', 'public'),

    'uploads' => [
        'max_files' => (int) env('VOZ_UPLOAD_MAX_FILES', 10),
        'types' => [
            'image' => [
                'label' => 'Fotografia',
                'max_kb' => (int) env('VOZ_UPLOAD_MAX_IMAGE_KB', 10240),
                'mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', 'image/heif' => 'heif'],
            ],
            'video' => [
                'label' => 'Vídeo',
                'max_kb' => (int) env('VOZ_UPLOAD_MAX_VIDEO_KB', 102400),
                'mimes' => ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm', 'video/3gpp' => '3gp'],
            ],
            'audio' => [
                'label' => 'Áudio',
                'max_kb' => (int) env('VOZ_UPLOAD_MAX_AUDIO_KB', 20480),
                'mimes' => ['audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/ogg' => 'ogg', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/webm' => 'webm', 'audio/aac' => 'aac', 'audio/amr' => 'amr', 'video/ogg' => 'ogg'],
            ],
            'document' => [
                'label' => 'Documento PDF',
                'max_kb' => (int) env('VOZ_UPLOAD_MAX_DOCUMENT_KB', 10240),
                'mimes' => ['application/pdf' => 'pdf'],
            ],
        ],
    ],

    'notifications' => [
        // E-mail só é usado se habilitado E houver um servidor de e-mail real configurado (MAIL_*)
        'mail' => (bool) env('VOZ_MAIL_NOTIFICATIONS', false),
    ],

    'map' => [
        'lat' => (float) env('VOZ_MAP_LAT', -3.7319),
        'lng' => (float) env('VOZ_MAP_LNG', -38.5267),
        'zoom' => (int) env('VOZ_MAP_ZOOM', 15),
        // Casas decimais das coordenadas públicas (3 ≈ 110 m), evita expor residências
        'public_precision' => 3,
    ],
];
