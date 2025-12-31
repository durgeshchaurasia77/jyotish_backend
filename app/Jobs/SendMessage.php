<?php

namespace App\Jobs;
use App\Events\MessageSent2;
use App\Models\ChMessage as Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

use Log;
class SendMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $message;
    /**
     * Create a new job instance.
     */
    public function __construct(array $message)
    {
        $this->message = $message;
    }


    public function handle(): void {
       MessageSent2::dispatch([
            'from_id' => $this->message['from_id'],
            'to_id' => $this->message['to_id'],
            'message' => $this->message['message'],
            'attachment' => $this->message['attachment']->file,
            'reference_id' => $this->message['reference_id'],
            'chat_info_id' => $this->message['chat_info_id'],
            'chat_id' => $this->message['chat_id'],
            'created_at' => $this->message['created_at'],
        ]);
        // Log::info([
        //     'from_id' => $this->message['from_id'],
        //     'to_id' => $this->message['to_id'],
        //     'message' => $this->message['message'],
        //     'attachment' => $this->message['attachment'],
        //     'reference_id' => $this->message['reference_id'],
        //     'chat_info_id' => $this->message['chat_info_id'],
        //     'chat_id' => $this->message['chat_id'],
        //     'created_at' => $this->message['created_at'],
        // ]);
    }

}
