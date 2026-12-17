<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\PollService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([['admin', 'toor', 'admin', 'Администратор'], ['analyst', 'an@lyst-2026', 'analyst', 'Аналитик']] as [$login,$password,$role,$name]) {
            User::create(compact('login', 'password', 'role', 'name') + ['email' => $login.'@pollspace.local']);
        }
        $categories = json_decode(file_get_contents(database_path('seeders/media/categories.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($categories as $c) {
            Category::create(['title' => $c['title'], 'normalized_title' => mb_strtolower(trim($c['title']))]);
        }
        $polls = json_decode(file_get_contents(database_path('seeders/media/polls.json')), true, 512, JSON_THROW_ON_ERROR);
        $service = app(PollService::class);
        foreach ($polls as $i => $p) {
            $p['category_id'] = Category::where('title', $p['category'])->value('id');
            foreach ($p['questions'] as &$q) {
                $q['options'] = array_map(fn ($text) => ['text' => $text], $q['options'] ?? []);
            }
            unset($q);
            $poll = $service->save($p);
            $poll->update(['status' => $p['status']]);
            ShortLink::create(['poll_id' => $poll->id, 'name' => 'Демонстрационная ссылка', 'code' => 'DEMO-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT)]);
        }
    }
}
