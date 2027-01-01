<?php

namespace App\Services\HouseDocument;

use App\Models\HouseDocument;

//登録済みの資料から、LLMに渡す部分を選ぶサービスクラス
//LLMが一度に読める量には上限があるため、資料が長いときは質問に関係しそうな段落だけを抜き出す
class DocumentExcerptService
{
    //資料を区切る長さの目安（文字数）
    private const CHUNK_LENGTH = 300;

    /**
     * 資料がない場合は空文字を返す
     * 合計が上限（config/llm.php の document_chars）に収まる場合は、すべての資料を全文渡す
     */
    public function toText(?int $houseId, string $question): string
    {
        $limit = config('llm.document_chars');
        $documents = HouseDocument::where('house_id', $houseId)->orderBy('id')->get(['id', 'original_name', 'content']);

        if ($documents->sum(fn ($document) => mb_strlen($document->content)) <= $limit) {
            return $documents->map(fn ($document) => "《{$document->original_name}》\n{$document->content}")->implode("\n\n");
        }

        $chunks = [];
        foreach ($documents as $document) {
            foreach ($this->split($document->content) as $text) {
                $chunks[] = ['name' => $document->original_name, 'text' => $text];
            }
        }

        //関係の深い順に、上限に収まるだけ選ぶ
        $scores = $this->scores(array_map(fn ($chunk) => $chunk['name'].$chunk['text'], $chunks), $question);
        arsort($scores);
        $selected = [];
        $length = 0;
        foreach ($scores as $index => $score) {
            $chunkLength = mb_strlen($chunks[$index]['text']);
            if ($score <= 0 || $length + $chunkLength > $limit) {
                continue;
            }
            $selected[] = $index;
            $length += $chunkLength;
        }

        //読みやすいように、元の資料の順番に戻して資料ごとにまとめる
        sort($selected);

        return collect($selected)
            ->map(fn ($index) => $chunks[$index])
            ->groupBy('name')
            ->map(fn ($group, $name) => "《{$name}》（抜粋）\n".$group->pluck('text')->implode("\n…\n"))
            ->implode("\n\n");
    }

    //行の途中で切れないように、行をまとめながら区切る（1行が長すぎる場合だけ文字数で切る）
    private function split(string $content): array
    {
        $chunks = [];
        $current = '';
        foreach (explode("\n", $content) as $line) {
            foreach (mb_str_split($line, self::CHUNK_LENGTH) ?: [''] as $part) {
                if ($current !== '' && mb_strlen($current) + mb_strlen($part) > self::CHUNK_LENGTH) {
                    $chunks[] = trim($current);
                    $current = '';
                }
                $current .= $part."\n";
            }
        }
        $chunks[] = trim($current);

        return array_values(array_filter($chunks, fn ($chunk) => $chunk !== ''));
    }

    /**
     * 質問と共通する「2文字の並び」が多い部分ほど高い点数にする
     * 日本語は単語の区切りがないため、単語の代わりに2文字ずつで比べる
     */
    private function scores(array $texts, string $question): array
    {
        $texts = array_map(fn ($text) => $this->normalize($text), $texts);
        $scores = array_fill_keys(array_keys($texts), 0.0);

        foreach ($this->pairs($question) as $pair) {
            $hits = array_keys(array_filter($texts, fn ($text) => str_contains($text, $pair)));
            if (! $hits) {
                continue;
            }
            //どこにでも出てくる並びは手がかりになりにくいので点数を低くする。「ます」などのひらがなだけの並びも同じ
            $weight = log(1 + count($texts) / count($hits)) * (preg_match('/^\p{Hiragana}+$/u', $pair) ? 0.2 : 1);
            foreach ($hits as $index) {
                $scores[$index] += $weight;
            }
        }

        return $scores;
    }

    private function pairs(string $question): array
    {
        $pairs = [];
        //句読点や記号をまたいだ並びは作らない
        foreach (preg_split('/[^\p{L}\p{N}ー]+/u', $this->normalize($question), -1, PREG_SPLIT_NO_EMPTY) as $part) {
            for ($i = 0; $i < mb_strlen($part) - 1; $i++) {
                $pairs[] = mb_substr($part, $i, 2);
            }
        }

        return array_unique($pairs);
    }

    //全角・半角、大文字・小文字、「ごみ」と「ゴミ」の違いをそろえ、PDFで文字の間に入りやすい空白を除く
    private function normalize(string $text): string
    {
        $text = mb_strtolower(mb_convert_kana($text, 'KVas'));

        return preg_replace('/\s+/u', '', str_replace('ごみ', 'ゴミ', $text));
    }
}
