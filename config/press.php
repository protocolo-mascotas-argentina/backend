<?php

return [

    /*
     * Appended to every outbound press link so outlets can attribute the
     * visit to us in their own analytics.
     */
    'utm' => [
        'utm_source' => 'misionmascota',
        'utm_medium' => 'referral',
        'utm_campaign' => 'prensa',
    ],

    /*
     * Featured articles get a landing pill only while they are younger than
     * this many days; older ones stay on /prensa.
     */
    'pill_max_age_days' => 20,

    /*
     * Press coverage, shown newest first on /prensa. The three newest
     * `featured` articles also get a pill on the landing hero. Thumbnails live in
     * public/img/press and are optional; `kind` is `article` (default),
     * `podcast`, `video` or `social`.
     */
    'articles' => [
        [
            'outlet' => 'Radio FM Total Curuzú',
            'title' => 'Misión Mascota: la plataforma argentina que ya permitió más de 400 reencuentros de animales perdidos con sus familias',
            'url' => 'https://radiofmtotalcuruzu.com.ar/articulo.php?art=9eed411b4c43c84ed2201de014a03494',
            'published_at' => '2026-11-20',
            'thumbnail' => 'img/press/radiofmtotalcuruzu-2026-11-20.jpg',
            'featured' => true,
        ],
        [
            'outlet' => 'Radio FM Total Curuzú',
            'title' => 'Entrevista a Misión Mascota en Hora Sie7e',
            'url' => 'https://www.youtube.com/live/aCMJmlGEscA',
            'published_at' => '2026-11-20',
            'thumbnail' => 'img/press/radiofmtotalcuruzu-hora-sie7e-2026-11-20.jpg',
            'kind' => 'video',
            'featured' => true,
        ],
        [
            'outlet' => 'Canal26',
            'title' => 'Un argentino creó una plataforma para que perros y gatos perdidos vuelvan con sus familias: ya registró 414 reencuentros',
            'url' => 'https://www.canal26.com/planeta/2026/11/10/un-argentino-creo-una-plataforma-para-que-perros-y-gatos-perdidos-vuelvan-con-sus-familias-ya-registro-414-reencuentros/',
            'published_at' => '2026-11-10',
            'thumbnail' => 'img/press/canal26-2026-11-10.jpg',
            'featured' => true,
        ],
        [
            'outlet' => 'Informate San Juan',
            'title' => 'Un argentino creó una plataforma para que perros y gatos perdidos vuelvan con sus familias: ya registró 414 reencuentros',
            'url' => 'https://informatesanjuan.com/contenido/19859/un-argentino-creo-una-plataforma-para-que-perros-y-gatos-perdidos-vuelvan-con-su',
            'published_at' => '2026-11-10',
            'thumbnail' => 'img/press/informatesanjuan-2026-11-10.webp',
            'featured' => false,
        ],
        [
            'outlet' => 'El Lado Animal',
            'title' => 'Programa Nro 17 de El Lado Animal',
            'url' => 'https://music.amazon.com/podcasts/503c3bae-3135-4a3a-b6b8-207625611644/episodes/bcedb5ad-a4ea-44a6-8891-74d6604b6a91/el-lado-animal-programa-nro-17-de-el-lado-animal',
            'published_at' => '2024-10-01',
            'thumbnail' => 'img/press/el-lado-animal-2024-09-30.jpg',
            'kind' => 'podcast',
        ],
        [
            'outlet' => 'El Lado Animal',
            'title' => 'El Lado Animal anuncia en Instagram su programa Nro 17, con Misión Mascota',
            'url' => 'https://www.instagram.com/p/DAjEQJzOeSW/',
            'published_at' => '2024-09-30',
            'thumbnail' => 'img/press/el-lado-animal-2024-09-30.jpg',
            'kind' => 'social',
        ],
    ],

];
