<div class="modal-body" id="rep_data" id="staticBackdrop">
    <div class="messaging">
        <div class="inbox_msg">
            <div class="mesgs">
                <div class="msg_history">
                    @foreach ($messages as $message)
                        @if ($message->to_id == $user->to_id)
                            <div class="incoming_msg mt-4">
                                <div class="received_msg reply-incoming">
                                    <div class="incoming_msg_img reply_img123">
                                        <img src="{{ $image_astrologer->avatar }}" alt="abhi">
                                    </div>
                                    <div class="received_withd_msg">
                                        <div class="sent_msg reply1 rep1">

                                            @if ($message->refMsg)
                                                <p class="rep_sec"><b>{{ $image_customer->name ?? '' }}</b></p>
                                                <p class="rep_sec">{{ $message->refMsg->body ?? '' }}</p>
                                                @if ($message->ref_msg_attachment_url)
                                                    <div class="rep2-img2">
                                                        <img src="{{ $message->ref_msg_attachment_url }}"
                                                            alt="attachment">
                                                    </div>
                                                @endif
                                            @endif
                                            <h6 class="rep2 p1">
                                                {{ $image_astrologer->display_name ?? $image_astrologer->name }}</h6>
                                            @if ($message->body)
                                                <p class="">{{ $message->body }}</p>
                                            @elseif ($message->attachment_url)
                                                <div class="image1">
                                                    <img src="{{ $message->attachment_url }}" alt="attachment">
                                                </div>
                                            @endif
                                            <div class="text-end">
                                                <span
                                                    class="time_date">{{ $message->created_at->format('h:i A | M d Y') }}</span>
                                            </div>


                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="incoming_msg mt-4">
                                <div class="received_msg reply-outgoing">
                                    <div class="received_withd_msg revert-mdg">

                                        <div class="sent_msg reply1 text-rep">
                                            @if ($message->refMsg)
                                                <p>{{ $image_astrologer->display_name ?? $image_astrologer->name }}</p>
                                                <p>{{ $message->refMsg->body ?? '' }}</p>
                                                @if ($message->ref_msg_attachment_url)
                                                    <div class="rep2-img1">
                                                        <img src="{{ $message->ref_msg_attachment_url }}"
                                                            alt="attachment">
                                                    </div>
                                                @endif
                                            @endif

                                        </div>


                                        @if ($message->body)
                                            <h6 class="chat-Name2">{{ $image_customer->name ?? '' }}</h6>
                                            <p>{{ $message->body }}</p>
                                        @elseif ($message->attachment_url)
                                            <p><b>{{ $image_customer->name ?? '' }}</b></p>
                                            <div class="image1">
                                                <img src="{{ $message->attachment_url }}" alt="attachment">
                                            </div>
                                        @endif
                                        <div class="text-end">
                                            <span
                                                class="time_date">{{ $message->created_at->format('h:i A | M d Y') }}</span>
                                        </div>
                                    </div>
                                    <div class="incoming_msg_img reply_img12">
                                        <img src="{{ $image_customer->avatar }}" alt="abhi">
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
