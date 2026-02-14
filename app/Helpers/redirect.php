<?php

/*
 * <redirect> - Simple redirect wrapper function
 * Usage:  redirect("home/index");
 */


function redirect($route) {
    header('location: ' . BASEURL . '/' . $route);
    die();
}
