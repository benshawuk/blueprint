<?php

/*
 * <console> - Debug in console  (Quick debug output in browser console)
 * Usage: console($array);
 */


function console($output, $with_script_tags = true) {

    $js = 'console.log(' . json_encode($output, JSON_HEX_TAG) . ');';
    
    if ($with_script_tags) {
        $js = '<script>' . $js . '</script>';
    }
    
    // Output to browser console
    echo $js;
}