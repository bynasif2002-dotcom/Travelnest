<?php

namespace App\Observers;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AdminActivityObserver
{
    private const EXCLUDED_ATTRIBUTES = [
        'id',
        'created_at',
        'updated_at',
        'password',
        'remember_token',
        'gateway_response',
        'business_document',
        'trade_license_number',
    ];

    public function created(Model $model): void
    {
        $this->record('created', $model, [], $this->safeAttributes($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $after = $this->safeAttributes($model->getChanges());
        if ($after === []) {
            return;
        }

        $before = [];
        foreach (array_keys($after) as $attribute) {
            $before[$attribute] = $model->getRawOriginal($attribute);
        }

        $this->record('updated', $model, $before, $after);
    }

    public function deleted(Model $model): void
    {
        $this->record('deleted', $model, $this->safeAttributes($model->getAttributes()), []);
    }

    private function record(string $action, Model $model, array $before, array $after): void
    {
        $actor = auth()->user();
        if (!$actor instanceof User || !$actor->isAdminPanelUser()) {
            return;
        }

        AdminAuditLog::query()->create([
            'actor_id' => $actor->getKey(),
            'action' => $action,
            'subject_type' => $model->getMorphClass(),
            'subject_id' => (string) $model->getKey(),
            'before_values' => $before ?: null,
            'after_values' => $after ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    private function safeAttributes(array $attributes): array
    {
        return array_diff_key($attributes, array_flip(self::EXCLUDED_ATTRIBUTES));
    }
}
