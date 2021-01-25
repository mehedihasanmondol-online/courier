<?php
    require_once "define.php";

    use \Gumlet\ImageResize;

    $image = new ImageResize('img1.png');
    $output = $image->resize(100, 100);
    $image->save("img2.png");
?>

