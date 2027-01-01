<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    //トップページ（/）を開くと、ログイン画面へ移動する
    public function test_top_page_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
