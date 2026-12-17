<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created', [], $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $new = $model->getChanges();
        $old = array_intersect_key($model->getRawOriginal(), $new);
        $this->record($model, 'updated', $old, $new);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', $model->getAttributes(), []);
    }

    private function record(Model $model, string $action, array $old, array $new): void
    {
        if (! auth()->check() || ! request()->is('admin/*')) {
            return;
        }
        foreach (['updated_at', 'created_at', 'password', 'token_hash', 'remember_token', 'used', 'visits', 'completed', 'normalized_text', 'normalized_title'] as $key) {
            unset($old[$key],$new[$key]);
        }
        if ($action === 'updated' && ! $new) {
            return;
        }
        AuditLog::create(['user_id' => auth()->id(), 'ip' => request()->ip(), 'action' => $action, 'entity' => $model->getTable(),
            'entity_id' => $model->getKey(), 'old_values' => $old, 'new_values' => $new, 'created_at' => now()]);
    }
}
