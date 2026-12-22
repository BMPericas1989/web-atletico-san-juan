<?php
declare(strict_types=1);

// Textos de las categorías y de cada equipo.
// Los datos de competición (grupo, clasificación, partidos) NO van aquí: se
// descargan solos de la FTF. Aquí solo va lo que la FTF no sabe.
//
// Campos opcionales que solo se muestran si tienen valor:
//   'cuerpo_tecnico' => ['Entrenador' => 'Nombre', 'Ayudante' => 'Nombre'],
//   'entrenos'       => 'Martes y jueves - 17:30 a 19:00',
//   'contacto'       => 'correo@ejemplo.com' (si no, se usa el correo del club)
return [
    // Tarjetas del carrusel de la portada, en este orden.
    'portada' => [
        [
            'nombre' => 'Prebenjamín',
            'etapa' => 'iniciación',
            'imagen' => 'images/categorias/prebenjamin.webp',
            'descripcion' => 'Primer contacto con el fútbol base, trabajo lúdico y aprendizaje de fundamentos.',
            'clase_tarjeta' => 'tarjeta-categoria--prebenjamin',
            'equipos' => ['prebenjamin-a'],
        ],
        [
            'nombre' => 'Benjamín',
            'etapa' => 'fútbol base',
            'imagen' => 'images/categorias/benjamin.webp',
            'descripcion' => 'Categoría centrada en técnica individual, valores de equipo y primeros conceptos de juego.',
            'clase_tarjeta' => 'tarjeta-categoria--benjamin',
            'equipos' => ['benjamin-a', 'benjamin-b', 'benjamin-c'],
        ],
        [
            'nombre' => 'Alevín',
            'etapa' => 'desarrollo',
            'imagen' => 'images/categorias/alevin.webp',
            'descripcion' => 'Etapa de crecimiento técnico, toma de decisiones y comprensión del juego colectivo.',
            'clase_tarjeta' => 'tarjeta-categoria--alevin',
            'equipos' => ['alevin-a', 'alevin-b'],
        ],
        [
            'nombre' => 'Infantil',
            'etapa' => 'competición',
            'imagen' => 'images/categorias/infantil.webp',
            'descripcion' => 'Trabajo táctico, disciplina competitiva, mentalidad colectiva y consolidación del juego por líneas.',
            'clase_tarjeta' => 'tarjeta-categoria--infantil',
            'equipos' => ['infantil-a'],
        ],
        [
            'nombre' => 'Cadete',
            'etapa' => 'competición',
            'imagen' => 'images/categorias/cadete.webp',
            'descripcion' => 'Etapa de consolidación competitiva, con más exigencia física y táctica cada semana.',
            'clase_tarjeta' => 'tarjeta-categoria--cadete',
            'equipos' => ['cadete-a'],
        ],
        [
            'nombre' => 'Juvenil',
            'etapa' => 'rendimiento',
            'imagen' => 'images/categorias/juvenil.webp',
            'descripcion' => 'Última etapa formativa antes del sénior, con prioridad para competir y preparar el salto.',
            'clase_tarjeta' => 'tarjeta-categoria--juvenil',
            'equipos' => ['juvenil-a'],
        ],
        [
            'nombre' => 'Regional',
            'etapa' => 'sénior',
            'imagen' => 'images/categorias/regional.webp',
            'descripcion' => 'Equipo sénior del club, con seguimiento de liga, resultados y vida competitiva del fin de semana.',
            'clase_tarjeta' => 'tarjeta-categoria--cadete',
            'equipos' => ['regional'],
        ],
    ],

    // Textos de la página de cada equipo (la clave es el slug de datos/competiciones.json).
    'equipos' => [
        'prebenjamin-a' => [
            'descripcion' => 'Grupo de iniciación centrado en el aprendizaje, la coordinación y el disfrute del juego en un entorno cercano y formativo.',
        ],
        'benjamin-a' => [
            'descripcion' => 'Equipo con una base técnica consolidada y enfoque competitivo sin perder el componente formativo.',
        ],
        'benjamin-b' => [
            'descripcion' => 'Equipo de formación con foco en la técnica individual, el juego compartido y la confianza con balón.',
            'cuerpo_tecnico' => ['Entrenador' => 'Alberto Cabrera', 'Ayudante' => 'Alfredo Castrillo'],
        ],
        'benjamin-c' => [
            'descripcion' => 'Equipo de iniciación a la competición, con prioridad para aprender, participar y disfrutar del juego.',
        ],
        'alevin-a' => [
            'descripcion' => 'Etapa centrada en lectura del juego, perfil técnico y consolidación del trabajo por líneas.',
        ],
        'alevin-b' => [
            'descripcion' => 'Equipo con foco en continuidad, competitividad y mejora del juego sin balón.',
        ],
        'infantil-a' => [
            'descripcion' => 'Grupo con una base competitiva marcada y trabajo semanal enfocado a ritmo, escalonamiento y juego interior.',
        ],
        'cadete-a' => [
            'descripcion' => 'Plantilla con aspiración competitiva, buen ritmo de trabajo y foco semanal en las fases del juego.',
        ],
        'juvenil-a' => [
            'descripcion' => 'Última etapa de cantera con exigencia alta, trabajo competitivo y preparación para el salto a sénior.',
        ],
        'regional' => [
            'descripcion' => 'Equipo sénior del club para seguir de cerca la competición, el estado del grupo y el siguiente fin de semana de liga.',
        ],
    ],
];
