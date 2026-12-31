<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    //ログイン画面のフォーム切替と、フォームを選び間違えたときのメッセージ
    'login_type_user' => 'Resident',
    'login_type_admin' => 'Admin',
    'wrong_form_user' => 'This is an admin account. Please log in from the Admin form.',
    'wrong_form_admin' => 'This is a resident account. Please log in from the Resident form.',

    //419（画面の情報が古い状態での送信）のときのメッセージ
    'page_expired' => 'The page was out of date and has been refreshed. Please log in again.',
    'page_expired_logged_in' => 'The page was out of date, so nothing was changed. This browser is currently logged in as ":name". To use another account, please log out first.',

];
