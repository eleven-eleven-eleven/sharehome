<?php

return [

    //使うLLM。openai か ollama を指定する
    'provider' => env('LLM_PROVIDER', 'openai'),

    //回答を待つ最大の秒数。OllamaをCPUで動かすと時間がかかるため長めにしている
    'timeout' => (int) env('LLM_TIMEOUT', 120),

    //LLMに渡す資料の最大文字数（全資料の合計）。資料がこれより長いと、質問に関係する部分だけを渡す
    //Ollamaが一度に読める量の初期値（4096トークン）に、ルールと回答を合わせて収まるようにしている
    'document_chars' => (int) env('LLM_DOCUMENT_CHARS', 2000),

    'providers' => [

        'openai' => [
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'api_key' => env('OPENAI_API_KEY'),
            'requires_api_key' => true,
        ],

        //Dockerのコンテナの中から見た localhost はコンテナ自身なので、
        //PC側で動いているOllamaには .env で host.docker.internal を指定して接続する
        'ollama' => [
            'base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434/v1'),
            'model' => env('OLLAMA_MODEL', 'qwen3:4b-instruct'),
            'requires_api_key' => false,
        ],

    ],

];
