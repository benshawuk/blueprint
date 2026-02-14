<?php

/*
 * HTML Module snippet
 * Form Open
 * Opens a post form, takes in an action
 * Adds cross site protection
 */

function form_open($action="") {

    $form = '<form action="' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . '" method="post" accept-charset="utf-8">';
    $form .= '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') . '">';

    return $form;
}