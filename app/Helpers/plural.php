<?php

/*
 * <plural> - If number is 1, then there is no 's' on the end of a word
 * Usage: plural($number);
 */


function plural($number) {

    $s = "s";
    if ($number == 1)  { $s=""; }
    return $s;
}