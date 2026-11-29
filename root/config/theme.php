<?php

//ユーザーが選べるテーマカラーの候補一覧
//main:ボタンや強調表示に使う基本色 / dark:ホバー時などの濃色 / light:背景アクセントに使う薄色
return [
    'default' => 'green',

    'colors' => [
        'green'  => ['label' => 'Green',  'main' => '#2e7d32', 'dark' => '#245f27', 'light' => '#e8f5e9'],
        'blue'   => ['label' => 'Blue',   'main' => '#1976d2', 'dark' => '#125a9c', 'light' => '#e3f2fd'],
        'red'    => ['label' => 'Red',    'main' => '#c62828', 'dark' => '#9a1f1f', 'light' => '#fdecea'],
        'orange' => ['label' => 'Orange', 'main' => '#ef6c00', 'dark' => '#b84f00', 'light' => '#fff3e0'],
        'amber'  => ['label' => 'Amber',  'main' => '#f9a825', 'dark' => '#c17900', 'light' => '#fff8e1'],
        'purple' => ['label' => 'Purple', 'main' => '#7b1fa2', 'dark' => '#5c1678', 'light' => '#f3e5f5'],
        'pink'   => ['label' => 'Pink',   'main' => '#d81b60', 'dark' => '#a51248', 'light' => '#fce4ec'],
        'teal'   => ['label' => 'Teal',   'main' => '#00796b', 'dark' => '#00564c', 'light' => '#e0f2f1'],
        'indigo' => ['label' => 'Indigo', 'main' => '#3949ab', 'dark' => '#283593', 'light' => '#e8eaf6'],
        'brown'  => ['label' => 'Brown',  'main' => '#5d4037', 'dark' => '#3e2723', 'light' => '#efebe9'],
    ],
];
