<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\Time;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class LinkService
{
    public function generateCode(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, 35)];
        }

        return substr($code, 0, 4).'-'.substr($code, 4);
    }

    public function create(Poll $poll, array $data): ShortLink
    {
        for ($i = 0; $i < 5; $i++) {
            try {
                return ShortLink::create(['poll_id' => $poll->id, 'name' => $data['name'], 'limit' => $data['limit'] ?? null, 'expires_at' => Time::utc($data['expires_at'] ?? null), 'code' => $this->generateCode()]);
            } catch (UniqueConstraintViolationException $e) {
                if ($i === 4) {
                    throw ValidationException::withMessages(['name' => 'Не удалось создать уникальную ссылку за 5 попыток. Повторите.']);
                }
            }
        }
        throw new \LogicException('Unreachable');
    }
}
