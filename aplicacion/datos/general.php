<?php
declare(strict_types=1);

// Información general del club. Todo lo que aparece en varias páginas está aquí.
return [
    'club' => [
        'nombre' => 'Atlético San Juan',
        'lema' => 'Desde 1973. María Jiménez - Santa Cruz de Tenerife',
        'descripcion' => 'Club de fútbol del barrio de María Jiménez (Santa Cruz de Tenerife) desde 1973: equipo regional y fútbol base de prebenjamín a juvenil.',
        'ubicacion' => 'Santa Cruz de Tenerife',
        'fundacion' => 1973,
        'campo' => 'María Jiménez',
        'correo' => 'atleticosanjuan2019@gmail.com',
        'patrocinador_principal' => [
            'nombre' => 'Shipyards',
            'imagen' => 'images/club/shipyardslogo.png',
        ],
    ],

    // Dirección pública de la web (sin barra final). Se usa para las etiquetas
    // de buscadores y redes sociales. Cámbiala cuando se publique con su dominio.
    'url_publica' => '',

    // Redes sociales del club. Las que estén vacías no se muestran.
    'redes' => [
        'Facebook' => '',
        'Instagram' => '',
        'X' => '',
        'YouTube' => '',
    ],

    // Créditos del pie de página.
    'creditos' => [
        'texto' => 'Web realizada por Bernat Moya',
        'correo' => 'bernat_mp3@hotmail.com',
    ],
];
