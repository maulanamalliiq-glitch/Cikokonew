<?php
declare(strict_types=1);

function cikoko_design_role(string $role): string
{
    return match ($role) {
        'pjlp', 'ppsu' => 'pjlp',
        'pppk' => 'pppk',
        'rt', 'rw', 'lmk', 'bendahara_rt', 'bendahara_rw' => 'wilayah',
        'admin', 'admin_kelurahan', 'lurah' => 'admin',
        default => 'warga',
    };
}

function cikoko_design_styles(string $prefix): string
{
    $prefix = rtrim($prefix, '/') . '/';
    return '<link rel="stylesheet" href="' . esc($prefix . 'assets/cikoko-design-tokens.css?v=2632') . '">'
        . '<link rel="stylesheet" href="' . esc($prefix . 'assets/cikoko-design.css?v=2632') . '">';
}
