<?php

namespace App\Events;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use Chatify\Facades\ChatifyMessenger as Chatify;
// use App\Models\ChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent2 implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;
    public $message;
    /**
     * Create a new event instance.
     */
    public function __construct(array $message)
    {
        $this->message = $message;
    }



    public function broadcastOn()
    {
        return new PrivateChannel('chat.' . $this->message['to_id']);
    }

    // public function broadcastWith()
    // {
    //     return [
    //         'from_id' => $this->message['from_id'],
    //         'to_id' => $this->message['to_id'],
    //         'message' => $this->message['message'],
    //         'attachment' => $this->message['attachment'],
    //         'reference_id' => $this->message['reference_id'],
    //         'chat_info_id' => $this->message['chat_info_id'],
    //         'created_at' => $this->message['created_at'],
    //     ];
    // }
}
