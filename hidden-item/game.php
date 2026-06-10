<?php

// Simple Grid as array
$rawGrid = [
    "########",
    "#......#",
    "#.###..#",
    "#...#.##",
    "#X#....#",
    "########"
];

// Visualisasi dari Simple Grid
// y = 0 ########
// y = 1 #......#
// y = 2 #.###..#
// y = 3 #...#.##
// y = 4 #X#....#
// y = 5 ########
// x =   01234567

// Inisialisasi array grid
$grid = [];
$startX = -1;
$startY = -1;

// Looping untuk mengisi array grid dan menemukan posisi 'X', konversi rawGrid ke dalam array 2D
foreach($rawGrid as $rowIndex => $row){
    $grid[] = str_split($row);

    if(($columnIndex = strpos($row, 'X')) !== false){
        $startX = $columnIndex;
        $startY = $rowIndex;
    }
}

// str_split memecah string jadi array karakter misalkan:
// #X#....# menjadi ['#', 'X', '#', '.', '.', '.', '.', '#']
// Maka dari itu untuk menemukan posisi X dari array Grid bernilai $grid[4][1] berarti y = 4 dan x = 1
// Dari situ didapatkan nilai startX = 1 dan startY = 4

// Validasi jika posisi 'X' tidak ditemukan
if($startX === -1 || $startY === -1){
    echo "Starting position 'X' not found in the grid.";
    exit();
}

// Array untuk menyimpan kemungkinan lokasi item tersembunyi
$probableLocations = [];

// Fungsi untuk memeriksa posisi dapat dilalui atau tidak (asalkan koordinat x,y & y,x bukanlah #)
function isWalkable($grid, $x, $y){
    return isset($grid[$y][$x]) && $grid[$y][$x] !== '#';
}

// Misalkan isWalkable($grid, 1, 4) akan mengembalikan false karena $grid[4][1] adalah 'X' bukan '#'
// Jika isWalkable($grid, 1, 3) akan mengembalikan true karena $grid[3][1] adalah '.' bukan '#'
 
// Fungsi untuk menambahkan lokasi ke dalam array probableLocations dengan koordinat x,y
function addLocation(&$locations, $x, $y){
    $locations["$x,$y"] = [
        'x' => $x,
        'y' => $y
    ];
}

// Array untuk menyimpan posisi yang dapat dilalui ke utara
// Karena nilai startX = 1 dan startY = 4, maka cek ke arah utara (y berkurang) selama masih bisa dilalui
// Jadi start di posisi (1,4) lalu cek (1,3), (1,2), (1,1) dan berhenti di (1,0) karena ada '#'
$northPositions = [];
for($step = 1;; $step++){
    $newY = $startY - $step;
    if(!isWalkable($grid, $startX, $newY)){
        break;
    }
    $northPositions[] = [
        'x' => $startX,
        'y' => $newY
    ];
}

// Array untuk menyimpan posisi yang dapat dilalui ke timur
// Dimulai dari (1,3) lalu cek ke arah timur (x bertambah) selama masih bisa dilalui
// Jadi cek (2,3), (3,3) dan berhenti di (4,3) karena ada '#'
// Dari (1,2) langsung stop karena (2,2) adalah '#'
// Dari (1,1) cek (2,1), (3,1), (4,1), (5,1) dan berhenti di (6,1) karena ada '#' di (7,1)
$eastPositions = [];
foreach($northPositions as $position){
    for($step = 1;; $step++){
        $newX = $position['x'] + $step;
        $newY = $position['y'];
        if(!isWalkable($grid, $newX, $newY)){
            break;
        }
        $eastPositions[] = [
            'x' => $newX,
            'y' => $newY
        ];
    }
}

// Fungsi untuk menambahkan lokasi ke arah selatan
// Dari (5,1) cek ke arah selatan (y bertambah) selama masih bisa dilalui
foreach($eastPositions as $position){
    for($step = 1;; $step++){
        $newX = $position['x'];
        $newY = $position['y'] + $step;
        if(!isWalkable($grid, $newX, $newY)){
            break;
        }
        addLocation($probableLocations, $newX, $newY);
    }
}

echo "Probable Item Locations:\n\n";
foreach($probableLocations as $location){
    echo "(" . $location['x'] . ", " . $location['y'] . ")\n";
}

// Fungsi untuk soal bonus: cari kemungkinan posisi item dengan logo $
foreach($probableLocations as $location){
    $x = $location['x'];
    $y = $location['y'];
    if($grid[$y][$x] === '.'){
        $grid[$y][$x] = '$';
    }
}

echo "\nGrid:\n\n";
foreach($grid as $row){
    echo implode('', $row) . PHP_EOL;
}