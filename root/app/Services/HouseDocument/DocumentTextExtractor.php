<?php

namespace App\Services\HouseDocument;

use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;

//アップロードされたファイルから文字を取り出すサービスクラス
class DocumentTextExtractor
{
    /**
     * 文字を取り出せなかった場合（スキャンしただけのPDF・壊れたファイルなど）はnullを返す
     */
    public function extract(string $path, string $extension): ?string
    {
        $text = strtolower($extension) === 'pdf' ? $this->fromPdf($path) : $this->fromText($path);
        if ($text === null) {
            return null;
        }

        //改行の種類をそろえ、制御文字と余分な空行を取り除く
        $text = str_replace(["\r\n", "\r"], "\n", mb_scrub($text, 'UTF-8'));
        $text = preg_replace('/[^\P{C}\n\t]/u', '', $text);
        $text = trim(preg_replace('/\n\s*\n+/u', "\n\n", $text));

        return $text !== '' ? $text : null;
    }

    private function fromPdf(string $path): ?string
    {
        //ページ数の多いPDFはメモリを多く使うため、この処理の間だけ上限を引き上げる
        $limit = ini_set('memory_limit', '512M');

        try {
            $config = new Config();
            $config->setRetainImageContent(false); //文字だけが必要なので、画像は保持しない

            return (new Parser([], $config))->parseFile($path)->getText();
        } catch (\Throwable $e) {
            return null; //暗号化されたPDFや、PDFではないファイル
        } finally {
            if ($limit !== false) {
                ini_set('memory_limit', $limit);
            }
        }
    }

    private function fromText(string $path): ?string
    {
        $text = file_get_contents($path);
        //NUL文字を含むのは、拡張子だけを.txtに変えた画像など
        if ($text === false || str_contains($text, "\0")) {
            return null;
        }

        //Windowsのメモ帳などで作られたShift_JISのファイルも読めるようにする
        $encoding = mb_detect_encoding($text, ['UTF-8', 'SJIS-win', 'EUC-JP'], true);

        return $encoding ? preg_replace('/^\x{FEFF}/u', '', mb_convert_encoding($text, 'UTF-8', $encoding)) : null;
    }
}
