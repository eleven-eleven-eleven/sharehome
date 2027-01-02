<?php

namespace App\Services\Demo;

use App\Models\House;
use App\Models\HouseRule;
use App\Models\Remind;
use App\Models\Resident;
use App\Models\Schedule;
use App\Models\User;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

//デモアカウントの作成と後片付けを切り分けたサービスクラス
//1つのアカウントを全員で共有すると他の人の操作の影響を受けるため、利用のたびに専用のハウスを作る
class DemoService
{
    //デモ用ハウスの有効時間
    public const VALID_HOURS = 24;

    //1回の作成で削除する期限切れハウスの上限（削除が溜まっていても、画面の表示を待たせない）
    private const PURGE_LIMIT = 20;

    public function __construct(
        private WorkspaceService $workspaceService
    ) {}

    /**
     * サンプルデータ入りのデモ用ハウスを作り、指定した種類のデモアカウントを返す
     * $role: user（一般ユーザー） / admin（管理ユーザー）
     */
    public function create(string $role): User
    {
        $this->purgeExpired();

        //transaction()：途中で失敗したときに、中途半端なデモ用ハウスを残さない
        return DB::transaction(function () use ($role) {
            $house = House::create([
                'name' => 'デモホーム',
                'demo_expires_at' => now()->addHours(self::VALID_HOURS),
            ]);

            $admin = $this->createUser($house, 'デモ管理者', 'admin');
            $residents = $this->createResidents($house);
            $this->createReminds($house);
            $this->createSchedules($house, $residents);
            $this->createRules($house);

            return $role === 'admin' ? $admin : $residents[0];
        });
    }

    /**
     * 期限が切れたデモ用ハウスを、アカウントやアップロードされた画像ごと削除する
     */
    public function purgeExpired(): void
    {
        House::whereNotNull('demo_expires_at')
            ->where('demo_expires_at', '<=', now())
            ->orderBy('demo_expires_at')
            ->limit(self::PURGE_LIMIT)
            ->get()
            ->each(fn (House $house) => $this->workspaceService->delete($house));
    }

    //ログインはデモ用のボタンからだけ行うため、パスワードは誰にも分からないランダムな値にする
    private function createUser(House $house, string $name, string $role = 'user'): User
    {
        return User::create([
            'name' => $name,
            'email' => 'demo-'.Str::lower(Str::random(16)).'@example.com',
            'password' => Hash::make(Str::random(40)),
            'role' => $role,
            'house_id' => $house->id,
        ]);
    }

    /**
     * 住民を作成する（先頭の1人が、一般ユーザーのデモアカウントになる）
     *
     * @return array<int, User>
     */
    private function createResidents(House $house): array
    {
        $profiles = [
            ['name' => 'デモユーザー', 'room_number' => 101, 'job' => 'エンジニア', 'birthplace' => '東京都', 'likes' => '映画、カフェ巡り', 'cant_eat' => 'なし', 'bio' => 'よろしくお願いします！週末はよく共用スペースにいます。'],
            ['name' => 'Emma', 'room_number' => 102, 'job' => '英会話講師', 'birthplace' => 'Canada', 'likes' => 'ヨガ、旅行', 'cant_eat' => 'えび、かに', 'bio' => "Hi! Let's talk in English and Japanese!"],
            ['name' => '佐藤 健太', 'room_number' => 201, 'job' => '料理人', 'birthplace' => '北海道', 'likes' => '料理、サッカー観戦', 'cant_eat' => 'なし', 'bio' => '作りすぎたときは、みんなにおすそ分けします。'],
            ['name' => 'Minh', 'room_number' => 202, 'job' => '大学院生', 'birthplace' => 'Vietnam', 'likes' => 'ギター、写真', 'cant_eat' => '納豆', 'bio' => '日本語を勉強中です。話しかけてください！'],
        ];

        return array_map(function (array $profile) use ($house) {
            $user = $this->createUser($house, $profile['name']);
            Resident::create([...$profile, 'image_path' => '', 'user_id' => $user->id, 'house_id' => $house->id]);

            return $user;
        }, $profiles);
    }

    private function createReminds(House $house): void
    {
        $reminds = [
            ['title' => '使った食器は早めに洗いましょう', 'category' => 'Kitchen', 'comment' => '朝、シンクに食器が残っていることがあります。ご協力をお願いします。', 'replies' => ['気をつけます！']],
            ['title' => 'シャワーの後は換気をお願いします', 'category' => 'Shower Room', 'comment' => 'カビを防ぐため、使い終わったら換気扇を回してください。', 'replies' => []],
            ['title' => 'ペットボトルはラベルを外してください', 'category' => 'Trash', 'comment' => 'ラベルとキャップは、プラスチックごみに分けてください。', 'replies' => ['キャップも分けるんですね。ありがとうございます。']],
        ];

        foreach ($reminds as $remind) {
            Remind::create([
                'title' => $remind['title'],
                'category' => $remind['category'],
                'comment' => $remind['comment'],
                'remind_date' => now()->toDateString(),
                'house_id' => $house->id,
            ])->replies()->createMany(array_map(fn ($body) => ['body' => $body], $remind['replies']));
        }
    }

    /**
     * @param  array<int, User>  $residents
     */
    private function createSchedules(House $house, array $residents): void
    {
        $schedules = [
            ['days' => 0, 'title' => '共用スペースの掃除', 'start_time' => '10:00', 'end_time' => '11:00', 'memo' => '1階のリビングに集合'],
            ['days' => 3, 'title' => '鍋パーティー', 'start_time' => '19:00', 'end_time' => '21:00', 'memo' => '食べられないものがある人は教えてください'],
            ['days' => 7, 'title' => '英会話カフェ', 'start_time' => '20:00', 'end_time' => null, 'memo' => null],
        ];

        foreach ($schedules as $i => $schedule) {
            Schedule::create([
                'title' => $schedule['title'],
                //月末でも今月のカレンダーとHomeに表示されるよう、月の最終日を超えないようにする
                'date' => now()->addDays($schedule['days'])->min(now()->endOfMonth())->toDateString(),
                'start_time' => $schedule['start_time'],
                'end_time' => $schedule['end_time'],
                'memo' => $schedule['memo'],
                'user_id' => $residents[$i]->id,
                'house_id' => $house->id,
            ])->reactions()->create(['user_id' => $residents[3]->id, 'reaction' => 'like']);
        }
    }

    private function createRules(House $house): void
    {
        $rules = [
            ['category' => 'Kitchen', 'content' => '冷蔵庫に入れる食品には、名前と日付を書いてください。'],
            ['category' => 'Shower Room', 'content' => 'シャワーの利用は1人30分以内、夜24時までです。'],
            ['category' => 'Trash', 'content' => '可燃ごみは火曜日と金曜日の朝8時までに出してください。'],
            ['category' => 'The other', 'content' => '友人を泊めるときは、前日までに管理者へ連絡してください。'],
        ];

        foreach ($rules as $rule) {
            HouseRule::create([...$rule, 'house_id' => $house->id]);
        }
    }
}
