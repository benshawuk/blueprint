<?php

/*
 * <dd> - Debug Display  (Simple, quick debug output with pre formatting)
 * Usage: dd($array);
 */


function dd($data) {

    echo "<xmp>";
    print_r($data);
    echo "</xmp><hr><br>";      
}