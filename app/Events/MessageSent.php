<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message)
    {
        $this->message->load(['sender', 'reads', 'attachments', 'sharedPost.user', 'sharedPost.attachments']);
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('conversation.' . $this->message->conversation_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'id'              => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_id'       => $this->message->sender_id,
            'body'            => $this->message->body,
            'type'            => $this->message->type,
            'metadata'        => $this->message->metadata,
            'created_at'      => $this->message->created_at->toIso8601String(),
            'sender'          => [
                'id'         => $this->message->sender->id,
                'name'       => $this->message->sender->name,
                'username'   => $this->message->sender->username,
                'avatar_url' => $this->message->sender->avatar_url,
            ],
            'attachments'     => $this->message->attachments->map(fn ($a) => [
                'id'            => $a->id,
                'kind'          => $a->kind,
                'url'           => $a->url,
                'original_name' => $a->original_name,
                'mime_type'     => $a->mime_type,
                'size'          => $a->size,
                'width'         => $a->width,
                'height'        => $a->height,
                'created_at'    => $a->created_at->toIso8601String(),
            ])->values(),
            'shared_post' => $this->sharedPostPayload(),
            'read_by' => $this->message->reads->pluck('user_id'),
        ];
    }

    /** Minimal shared-post preview for the broadcast payload (null if absent/deleted). */
    private function sharedPostPayload(): ?array
    {
        $post = $this->message->sharedPost;
        if (!$post) {
            return null;
        }

        return [
            'id'             => $post->id,
            'content'        => $post->content,
            'created_at'     => $post->created_at->toIso8601String(),
            'comments_count' => $post->comments_count ?? 0,
            'user'           => $post->user ? [
                'id'         => $post->user->id,
                'name'       => $post->user->name,
                'username'   => $post->user->username,
                'avatar_url' => $post->user->avatar_url,
            ] : null,
            'attachments'    => $post->attachments->map(fn ($a) => [
                'id'        => $a->id,
                'kind'      => $a->kind,
                'url'       => $a->url,
                'file_name' => $a->file_name,
                'file_size' => $a->file_size,
            ])->values(),
        ];
    }
}
