<?php

namespace App\Events;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;


class StartChat implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;
    // use Dispatchable, InteractsWithSockets, SerializesModels;
    private array $arr;
    private $cN;
    private $eN;
   
    public function __construct($message,$channelName, $eventName)
    {
    
        $this->arr = $message;
        $this->cN = $channelName;
        $this->eN = $eventName;
        //   dd($this->arr ,  $this->cN,$this->eN);
    }
    public function broadcastOn()
    {
      
        //   return new PrivateChannel('private-chatify.' . $this->message['to_id']);
        return $this->cN;
    }
    public function broadcastWith()
    {
        return $this->arr;
    }
    public function broadcastAs()
    {
        return $this->eN;
    }
}

