<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;

class AstrologerWentLive
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $followers;
    public $astrologer;

    public function __construct($followers, $astrologer)
    {
        //  \Log::info("event access");
        $this->followers = $followers;
        $this->astrologer = $astrologer;
    }
}
