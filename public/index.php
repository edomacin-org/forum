<?php

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Models\BoardModel;
use App\Core\Database;

$boards = (new BoardModel())->allOrdered();

foreach($boards as $board) {
    echo "Name: " . $board["name"] . ", Slug: " . $board["slug"] . "<br>";
}



?>
