@extends('layouts.admin.master')
@section('content')
    <style>
        .container {
            max-width: 1170px;
            margin: auto;
        }

        .image1 img {
            background-position: center;
            /* object-fit: cover; */
            max-height: 200px;
            margin: 0px auto;
            display: table;
            width: 100%;
        }

        img {
            max-width: 100%;
        }

        .inbox_people {
            background: #f8f8f8 none repeat scroll 0 0;
            float: left;
            overflow: hidden;
            width: 40%;
            border-right: 1px solid #c4c4c4;
        }

        .inbox_msg {
            border: 1px solid #c4c4c4;
            clear: both;
            overflow: hidden;
        }

        .top_spac {
            margin: 20px 0 0;
        }


        .recent_heading {
            float: left;
            width: 40%;
        }

        .srch_bar {
            display: inline-block;
            text-align: right;
            width: 60%;
        }

        .headind_srch {
            padding: 10px 29px 10px 20px;
            overflow: hidden;
            border-bottom: 1px solid #c4c4c4;
        }

        .recent_heading h4 {
            color: #05728f;
            font-size: 21px;
            margin: auto;
        }

        .srch_bar input {
            border: 1px solid #cdcdcd;
            border-width: 0 0 1px 0;
            width: 80%;
            padding: 2px 0 4px 6px;
            background: none;
        }

        .srch_bar .input-group-addon button {
            background: rgba(0, 0, 0, 0) none repeat scroll 0 0;
            border: medium none;
            padding: 0;
            color: #707070;
            font-size: 18px;
        }

        .srch_bar .input-group-addon {
            margin: 0 0 0 -27px;
        }

        .chat_ib h5 {
            font-size: 15px;
            color: #464646;
            margin: 0 0 8px 0;
        }

        .chat_ib h5 span {
            font-size: 13px;
            float: right;
        }

        .chat_ib p {
            font-size: 14px;
            color: #989898;
            margin: auto
        }

        .chat_img {
            float: left;
            width: 11%;
        }

        .chat_ib {
            float: left;
            padding: 0 0 0 15px;
            width: 88%;
        }

        .chat_people {
            overflow: hidden;
            clear: both;
        }

        .chat_list {
            border-bottom: 1px solid #c4c4c4;
            margin: 0;
            padding: 18px 16px 10px;
        }

        .inbox_chat {
            height: 550px;
            overflow-y: scroll;
        }

        .active_chat {
            background: #ebebeb;
        }

        .incoming_msg_img {
            display: inline-block;
            width: 6%;
        }

        .received_msg {
            display: inline-block;
            padding: 0 0 0 10px;
            vertical-align: top;
            width: 100%;
        }

        .received_withd_msg p {
            background: #ebebeb none repeat scroll 0 0;
            border-radius: 3px;
            color: #646464;
            font-size: 14px;
            margin: 0;
            padding: 5px 10px 5px 12px;
            width: 100%;
        }

        .time_date {
            color: #747474;
            display: block;
            font-size: 12px;
            margin: 8px 0 0;
        }

        .received_withd_msg {
            width: 47%;
        }

        .mesgs {
            float: left;
            padding: 30px 15px 0 25px;
            width: 100%;
        }

        .sent_msg p {
            /* background: #05728f none repeat scroll 0 0; */
            border-radius: 3px;
            font-size: 14px;
            margin: 0;
            /* color: #fff; */
            padding: 5px 10px 5px 12px;
            width: 100%;
        }

        .outgoing_msg {
            overflow: hidden;
            margin: 26px 0 26px;
            display: flex;
            justify-content: end;
            overflow: hidden;
            margin: 26px 0 26px;
            padding: 0 0 0 10px;

        }

        .sent_msg {
            float: right;
            width: 46%;
        }

        .input_msg_write input {
            background: rgba(0, 0, 0, 0) none repeat scroll 0 0;
            border: medium none;
            color: #4c4c4c;
            font-size: 15px;
            min-height: 48px;
            width: 100%;
        }

        .type_msg {
            border-top: 1px solid #c4c4c4;
            position: relative;
        }

        .msg_send_btn {
            background: #05728f none repeat scroll 0 0;
            border: medium none;
            border-radius: 50%;
            color: #fff;
            cursor: pointer;
            font-size: 17px;
            height: 33px;
            position: absolute;
            right: 0;
            top: 11px;
            width: 33px;
        }

        .messaging {
            padding: 0 0 50px 0;
        }

        .msg_history {
            height: 516px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sent_msg.reply1 {
            float: left !important;
            width: 100% !important;


        }

        .reply {
            display: -webkit-inline-box;
            width: 100%;
        }

        .reply_img12 {
            width: 5%;
            margin-left: 10px;

        }

        .incoming_msg {
            display: flex;
        }

        .received_msg.reply-outgoing {
            display: flex !important;
            justify-content: right !important;
            /* align-items: center; */
            position: relative;
            left: -7%;
            margin-bottom: 9px;
        }

        .reply_img123 {
            width: 6%;
            margin-right: 10px;
        }

        .reply-incoming {
            display: flex;
        }

        .reply_img12 {
            width: 5%;
            /* height: 14px; */
            margin-left: 10px;
        }

        .reply_img12 img {
            border-radius: 50%;
            /* margin-top: -63px; */
            /* position: relative; */
            /* top: -10px; */
        }

        .revert-mdg p {
            background-color: #fee;
        }

        .rep2-img1 {
            background-color: #f8d8d8;
        }

        /* .rep2-img1 img {
        background-position: center;
        object-fit: contain;
        max-height: 92px;
         margin: 0;
        display: table;
        width: 100%;
    } */
        .text-rep p {
            background-color: #f8d8d8;
            border-radius: 0;
        }

        .rep2-img1 img {
            width: 100px !important;
            height: 80px !important;
        }

        .rep2-img2 img {
            width: 100px !important;
            height: 80px !important;
        }

        .rep2-img2 {
            background-color: #ddd6d6;
        }

        p.rep_sec {
            background-color: #ddd6d6;
        }

        .table-container {
            overflow-y: scroll;
            height: 100vh;
        }

        /* .table-striped{
        width: inherit !important;
        height: auto;
     } */
        table td {

            vertical-align: middle;
            /* Vertical alignment */
        }
    </style>

    <div class="modal-content">
        <div class="modal-header">
            Chat
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            @foreach ($messages as $message)
                @if ($message->to_id == $user->to_id)
                    <div class="incoming_msg mt-4">
                        <div class="received_msg reply-incoming">
                            <div class="incoming_msg_img reply_img123">
                                <img src="{{ $image_astrologer->avatar ?? "" }}" alt="abhi">
                            </div>
                            <div class="received_withd_msg">
                                <div class="sent_msg reply1 rep1">

                                    @if ($message->refMsg)
                                        <p class="rep_sec">
                                            <b>{{ $image_customer->display_name ?? $image_customer->name }}</b></p>
                                        <p class="rep_sec">{{ $message->refMsg->body ?? '' }}</p>
                                        @if ($message->ref_msg_attachment_url)
                                            <div class="rep2-img2">
                                                <img src="{{ $message->ref_msg_attachment_url }}" alt="attachment">
                                            </div>
                                        @endif
                                    @endif
                                    <p class="rep2 p1">
                                        <b>{{ $image_astrologer->display_name ?? $image_astrologer->name }}</b></p>
                                    @if ($message->body)
                                        <p class="">{{ $message->body }}</p>
                                    @elseif ($message->attachment_url)
                                        <div class="image1">
                                            <img src="{{ $message->attachment_url }}" alt="attachment">
                                        </div>
                                    @endif

                                    <span class="time_date">{{ $message->created_at->format('h:i A | M d Y') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="incoming_msg">
                        <div class="received_msg reply-outgoing">
                            <div class="received_withd_msg revert-mdg">

                                <div class="sent_msg reply1 text-rep">
                                    @if ($message->refMsg)
                                        <p><b>{{ $image_astrologer->display_name ?? $image_astrologer->name }}</b></p>
                                        <p>{{ $message->refMsg->body ?? '' }}</p>
                                        @if ($message->ref_msg_attachment_url)
                                            <div class="rep2-img1">
                                                <img src="{{ $message->ref_msg_attachment_url }}" alt="attachment">
                                            </div>
                                        @endif
                                    @endif

                                </div>


                                @if ($message->body)
                                    <p><b>{{ $image_customer->display_name ?? $image_customer->name }}</b></p>
                                    <p>{{ $message->body }}</p>
                                @elseif ($message->attachment_url)
                                    <p><b>{{ $image_customer->display_name ?? $image_customer->name }}</b></p>
                                    <div class="image1">
                                        <img src="{{ $message->attachment_url }}" alt="attachment">
                                    </div>
                                @endif
                                <span class="time_date">{{ $message->created_at->format('h:i A | M d Y') }}</span>
                            </div>
                            <div class="incoming_msg_img reply_img12">
                                <img src="{{ $image_customer->avatar ?? "" }}" alt="abhi">
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>


@endsection
