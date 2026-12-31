<?php

namespace App\Services\HouseDocument;

use App\Models\HouseDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

//管理者が登録する資料のCRUD処理を切り分けたサービスクラス
class HouseDocumentService
{
    //URLを知っている人が直接開けないように、公開されないディスクへ保存する
    public const DISK = 'local';

    public function __construct(
        private DocumentTextExtractor $extractor
    ) {}

    //指定したハウスの資料を新しい順に取得する
    public function getList(int $houseId)
    {
        return HouseDocument::where('house_id', $houseId)->orderByDesc('id')->get();
    }

    //ファイルから文字を取り出して登録する
    public function create(int $houseId, UploadedFile $file): HouseDocument
    {
        $content = $this->extractor->extract($file->getRealPath(), $file->getClientOriginalExtension());
        if ($content === null) {
            throw ValidationException::withMessages(['file' => __('app.admin.rules.no_text')]);
        }

        return HouseDocument::create([
            'house_id' => $houseId,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'file_path' => $file->store('house_documents', self::DISK),
            'content' => $content,
        ]);
    }

    public function delete(HouseDocument $document): void
    {
        $document->delete();
        Storage::disk(self::DISK)->delete($document->file_path);
    }
}
