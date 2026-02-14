<?php

/*
 * <str_replace_first> - Replaces first instance of a pattern in a string
 * Usage: str_replace_first($str);
 * e.g. str_replace_first('0044', '0', "00447881004004") returns:  07881004004
 */


function str_replace_first($from, $to, $content) {
    $from = '/'.preg_quote($from, '/').'/';
    return preg_replace($from, $to, $content, 1);
}