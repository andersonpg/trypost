<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\Post\Status as PostStatus;
use App\Events\PostCreated;
use App\Events\PostStatusChanged;
use App\Models\Post;
use Illuminate\Support\Facades\DB;

class PostObserver
{
    public function created(Post $post): void
    {
        DB::afterCommit(function () use ($post): void {
            try {
                PostCreated::dispatch($post);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    public function saving(Post $post): void
    {
        if ($post->isDirty('status') && $post->status === PostStatus::Draft) {
            $post->fill(Post::withoutRecurrence());
        }
    }

    public function saved(Post $post): void
    {
        if (! $post->wasChanged('status')) {
            return;
        }

        $previousStatus = $this->previousStatus($post);

        DB::afterCommit(function () use ($post, $previousStatus): void {
            try {
                PostStatusChanged::dispatch($post, $previousStatus);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    private function previousStatus(Post $post): ?PostStatus
    {
        $previous = $post->getRawOriginal('status');

        if ($previous instanceof PostStatus) {
            return $previous;
        }

        if (is_string($previous)) {
            return PostStatus::tryFrom($previous);
        }

        return null;
    }
}
