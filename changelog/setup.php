<?php
/**
 * Plugin Changelog para GLPI
 * @version 1.0.0
 */
define('PLUGIN_CHANGELOG_VERSION', '1.0.0');

function plugin_init_changelog() {
    global $PLUGIN_HOOKS;
    $PLUGIN_HOOKS['csrf_compliant']['changelog'] = true;
    $PLUGIN_HOOKS['redefine_menus']['changelog'] = 'plugin_changelog_redefine_menus';
}

function plugin_changelog_redefine_menus($menu) {
    // Definir perfis autorizados (se necessário)
    $allowed_profiles = [4, 172, 24, 30, 31];
    if (!isset($_SESSION['glpiactiveprofile']['id']) || 
        !in_array($_SESSION['glpiactiveprofile']['id'], $allowed_profiles)) {
        return $menu;
    }
    
    // Verificar se o menu 'custosdeslocamento' (Gestão) já existe
    if (!isset($menu['custosdeslocamento'])) {
        // Se não existir, criar a estrutura básica do menu Gestão
        $menu['custosdeslocamento'] = [
            'title' => 'Gestão',
            'icon'  => 'fa-fw ti ti-chart-bar',
            'types' => [],
            'content' => []
        ];
    }
    
    // Adicionar o submenu do changelog dentro do menu Gestão
    $menu['custosdeslocamento']['content']['changelog'] = [
        'title' => 'Atualizações',
        'icon'  => 'fa-fw fas fa-history',
        'page'  => '/plugins/changelog/front/changelog.php',
    ];
    
    return $menu;
}

function plugin_version_changelog() {
    return [
        'name'           => 'Changelog',
        'version'        => PLUGIN_CHANGELOG_VERSION,
        'author'         => 'Grupo SSIT',
        'license'        => 'GPLv2+',
        'homepage'       => 'https://grupossit.com.br',
        'requirements'   => [
            'glpi' => [
                'min' => '9.5',
                'max' => '10.0.99',
                'dev' => false
            ],
            'php' => [
                'min' => '7.4',
                'max' => '8.2.99',
                'dev' => false
            ]
        ]
    ];
}

function plugin_changelog_check_prerequisites() {
    return version_compare(GLPI_VERSION, '9.5', '>=');
}

function plugin_changelog_check_config() {
    return true;
}