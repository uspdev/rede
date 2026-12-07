<?php


$menu = [
    [
        'text' => '<i class="fas fa-home"></i> Home',
        'url' => config('app.url') . '/',
        'can' => 'user',
    ],
    [
        'text' => '<i class="fas fa-desktop"></i> Equipamentos',
        'can' => 'equipamentos',
        'submenu' => [
            ['text' => 'Ativos', 'url' => config('app.url') . '/equipamentos', 'can' => 'equipamentos'],
            ['text' => 'Desativados', 'url' => config('app.url') . '/equipamentos?desativados=1', 'can' => 'admin'],
            ['text' => 'Cadastrar', 'url' => config('app.url') . '/equipamentos/create', 'can' => 'equipamentos'],
            ['text' => 'Tipos de equipamento', 'url' => config('app.url') . '/tipos-equipamento', 'can' => 'admin'],
        ],
    ],
    [
        'text' => '<i class="fas fa-sitemap"></i> Redes',
        'can' => 'admin',
        'submenu' => [
            ['text' => 'Listar', 'url' => config('app.url') . '/redes', 'can' => 'admin'],
            ['text' => 'Cadastrar', 'url' => config('app.url') . '/redes/create', 'can' => 'admin'],
            ['text' => 'Migrar equipamentos entre redes', 'url' => config('app.url') . '/redes/migrar', 'can' => 'admin'],
            ['text' => 'Configurações do DHCP', 'url' => config('app.url') . '/config', 'can' => 'admin'],
        ],
    ],
    [
        'text' => '<i class="fas fa-building"></i> Prédios',
        'url' => config('app.url') . '/predios',
        'can' => 'admin',
    ],
    [
        'text' => '<i class="fas fa-tools"></i> Administração',
        'can' => 'admin',
        'submenu' => [
            [
                'text' => '<i class="fas fa-tags"></i> Tipos de Equipamento',
                'url' => config('app.url') . '/tipos-equipamento',
                'can' => 'admin',
            ],
            [
                'text' => '<i class="fas fa-plug"></i> Tipos de Porta de Patch Panel',
                'url' => config('app.url') . '/tipo-portas',
                'can' => 'admin',
            ],
            [
                'text' => '<i class="fas fa-ethernet"></i> Tipos de Porta de Switch',
                'url' => config('app.url') . '/tipo-portas-switch',
                'can' => 'admin',
            ],
            [
                'text' => '<i class="fas fa-microchip"></i> Modelos de Switches',
                'url' => config('app.url') . '/modelo-switches',
                'can' => 'admin',
            ],
            [
                'text' => '<i class="fas fa-wifi"></i> Tipos de AP',
                'url' => config('app.url') . '/tipos-ap',
                'can' => 'admin',
            ],
            [
                'text' => '<i class="fas fa-history"></i> Log',
                'url' => config('app.url') . '/log',
                'can' => 'admin',
            ],
        ],
    ],
];

$right_menu = [
    [
        // menu utilizado para views da biblioteca senhaunica-socialite.
        'key' => 'senhaunica-socialite',
    ],
];


return [
    # valor default para a tag title, dentro da section title.
    # valor pode ser substituido pela aplicação.
    'title' => config('app.name'),

    # USP_THEME_SKIN deve ser colocado no .env da aplicação 
    'skin' => env('USP_THEME_SKIN', 'uspdev'),

    # chave da sessão. Troque em caso de colisão com outra variável de sessão.
    'session_key' => 'laravel-usp-theme',

    # usado na tag base, permite usar caminhos relativos nos menus e demais elementos html
    # na versão 1 era dashboard_url
    'app_url' => config('app.url'),

    # login e logout
    'logout_method' => 'POST',
    'logout_url' => 'logout',
    'login_url' => 'login',

    # menus
    'menu' => $menu,
    'right_menu' => $right_menu,
];
