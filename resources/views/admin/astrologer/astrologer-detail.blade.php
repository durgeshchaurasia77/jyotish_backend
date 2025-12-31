@extends('layouts.admin.master')
@section('content')
    <style>
        .form-check {
            padding-left: 50px !important;
        }

        .form-check .form-check-label {
            margin-left: 0.75rem !important;
        }

        span.select2.select2-container.select2-container--default {
            width: 100% !important;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            overflow: auto;
        }

        .flex-design {
            display: flex;
            justify-content: space-between;
        }

        .p1-p {
            color: #000000a8;
            font-weight: 600;
        }


        .nav button {
            color: grey;
            font-weight: 700;
        }

        button.active#nav-home-tab,
        .active#nav-profile-tab,
        .active#nav-contact-tab,
        .active#nav-call-tab,
        .active#nav-report-tab,
        .active#nav-follow-tab,
        .active#nav-notification-tab,
        .active#nav-gift-tab {
            border-bottom: 2px solid black;
        }

        button#nav-profile-tab,
        #nav-home-tab,
        #nav-contact-tab,
        #nav-call-tab,
        #nav-report-tab,
        #nav-follow-tab,
        #nav-notification-tab,
        #nav-gift-tab {
            border: none;
            background: transparent;
        }

        .bg-light.p-4.rounded {
            overflow-y: scroll;
            height: 31rem;
        }

        div#nav-tabContent {
            overflow-y: scroll;
            height: 25rem;
        }

        .tabi strong {
            color: #625c5c;
        }
    </style>
    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded  p-4">

                    <section class="container mt-5">
                        <div class="row">
                            <div class="card p-3 shadow">
                                <div class="row">
                                    <div class="col-md-4 py-5 border-end">
                                        <div class="profile text-center">
                                            @if ($user != null ? $user->avatar : '')
                                                <img class="mt-2" src="{{ $user->avatar }}" width="45%"
                                                    style="border-radius:10px;" alt="img">
                                                <!-- <img src="/assets/img/testimonial-1.jpg" style="border-radius:10px;" alt="Testimonial 1"> -->
                                            @endif
                                            <p class="align-content-center pt-3">
                                                <strong>{{ $user->display_name ?? ($user->name ?? '') }}</strong><br>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-4 py-5 border-end">
                                        <p><strong>Contact Details</strong></p>
                                        <div class="icon d-flex">
                                            <i class="fa-solid fa-phone pt-1"></i>
                                            <p class="ps-2">{{ $user->mobile ?? '' }}</p>
                                        </div>
                                        <div class="icon d-flex">
                                            <i class="fa-regular fa-message pt-1"></i>
                                            <p class="ps-2">{{ $user->email ?? '' }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-4 py-5">
                                        <p>Details</p>
                                        <p class="mb-0"><b>Total Balance :</b> &nbsp;<span
                                                style="color: #0b460bc9;"><strong>INR : {{ $t_price ?? 0 }}
                                                </strong></span></p>
                                        <p class="mb-0"><b>Available Balance (Without GST) :</b> &nbsp;<span
                                                style="color: #0b460bc9;"><strong>INR :
                                                    {{ $available_price ?? 0 }}
                                                </strong></span></p>
                                        <p class="mb-0">Total Order: &nbsp;<span
                                                style="color: #0b460bc9;"><strong>{{ $orderProduct != null ? $orderProduct : '0' }}</strong></span>
                                        </p>
                                        <!-- <p class="mb-0">Total Order: &nbsp;<span style="color: #0b460bc9;"><strong>{{ $user->astrologer != null ? $user->astrologer->order_count : '' }}</strong></span></p> -->
                                        <p class="mb-0">Follower: &nbsp;<span style=" color: #a42727;"><strong>-
                                                    {{ $total_follower ?? 0.0 }}</strong></span></p>
                                        <p class="mb-0">Total Chat Min: &nbsp;<span style=" color: #ffce17;"><strong>-
                                                    {{ $total_duration_chat ?? 0.0 }}</strong></span></p>
                                        <p class="mb-0">Total Call Min: &nbsp;<span style=" color: #ffce17;"><strong>-
                                                    {{ $total_duration_call ?? 0.0 }}</strong></span></p>

                                    </div>
                                </div>
                                <nav>
                                    <div class="nav nav-tabs mb-3  d-flex justify-content-between px-4" id="nav-tab"
                                        role="tablist">
                                        <button class="nav-link active" id="nav-home-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-home" type="button" role="tab"
                                            aria-controls="nav-home" aria-selected="true">Basic
                                            Details</button>
                                        <button class="nav-link" id="nav-profile-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-profile" type="button" role="tab"
                                            aria-controls="nav-profile" aria-selected="false">Wallet</button>
                                        <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-contact" type="button" role="tab"
                                            aria-controls="nav-contact" aria-selected="false">Chat
                                            History</button>
                                        <button class="nav-link" id="nav-call-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-call" type="button" role="tab"
                                            aria-controls="nav-call" aria-selected="false">Call
                                            History</button>

                                        <button class="nav-link" id="nav-report-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-report" type="button" role="tab"
                                            aria-controls="nav-follow" aria-selected="false">Report </button>
                                        <button class="nav-link" id="nav-follow-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-follow" type="button" role="tab"
                                            aria-controls="nav-follow" aria-selected="false">Follower
                                            List</button>
                                        <!-- <button class="nav-link" id="nav-notification-tab" data-bs-toggle="tab"
                                                    data-bs-target="#nav-notification" type="button" role="tab" aria-controls="nav-notification"
                                                    aria-selected="false">Notification List</button> -->
                                        <button class="nav-link" id="nav-gift-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-gift" type="button" role="tab"
                                            aria-controls="nav-gift" aria-selected="false">Gift List</button>
                                    </div>
                                </nav>
                                <div class="tab-content p-3 border bg-light" id="nav-tabContent">
                                    <div class="tab-pane fade active show" id="nav-home" role="tabpanel"
                                        aria-labelledby="nav-home-tab">
                                        <div class="row">
                                            <div class="col-md-6 py-2" style="border:1px solid;">
                                                <p class="pb-2 border-bottom" style="color: rgb(13 149 137);">
                                                    <strong>Skill
                                                        Details</strong>
                                                </p>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Gender</p>
                                                    <p>{{ $user->astrologer->gender }}</p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Date of Birth</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->dob : '' }}</p>
                                                </div>
                                                <!-- <div class="p1 d-flex justify-content-between">
                                                            <p>Astrologer Category</p>
                                                            <p>Career & Job,</p>
                                                        </div> -->
                                                @php
                                                    $values =
                                                        $user->astrologer != null
                                                            ? explode(',', $user->astrologer->primary_skill_id)
                                                            : [];
                                                    $primarySkills = $primaryskill1
                                                        ->filter(function ($ps) use ($values) {
                                                            return in_array($ps->id, $values);
                                                        })
                                                        ->pluck('skill')
                                                        ->implode(', ');
                                                @endphp

                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Primary Skill </p>
                                                    <p>{{ $primarySkills }}</p>
                                                </div>
                                                @php
                                                    $values =
                                                        $user->astrologer != null
                                                            ? explode(',', $user->astrologer->all_skill_id)
                                                            : [];
                                                    $allSkills = $skill1
                                                        ->filter(function ($ps) use ($values) {
                                                            return in_array($ps->id, $values);
                                                        })
                                                        ->pluck('skill')
                                                        ->implode(', ');
                                                @endphp
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">All Skill</p>
                                                    <p>{{ $allSkills }}</p>
                                                </div>

                                                @php
                                                    $values =
                                                        $user->astrologer != null
                                                            ? explode(',', $user->astrologer->language_id)
                                                            : [];
                                                    $languages = $language1
                                                        ->filter(function ($ps) use ($values) {
                                                            return in_array($ps->id, $values);
                                                        })
                                                        ->pluck('language')
                                                        ->implode(', ');
                                                @endphp
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Language</p>
                                                    <p>{{ $languages }}</p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Chat charges (per min)</p>

                                                    <p>Rs.
                                                        {{ $user->astrologer->chat_discount_price != 0 ? $user->astrologer->chat_discount_price : $user->astrologer->chat_price }}
                                                    </p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p"> Call charges (per min)</p>
                                                    <p>Rs.
                                                        {{ $user->astrologer->call_discount_price != 0 ? $user->astrologer->call_discount_price : $user->astrologer->call_price }}
                                                    </p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Video charges (per min)</p>
                                                    <p>Rs.
                                                        {{ $user->astrologer->video_discount_price != 0 ? $user->astrologer->video_discount_price : $user->astrologer->video_price }}
                                                    </p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Expirence in year
                                                    </p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->experience_year : '' }}
                                                    </p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">How many hours you can contribute daily</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->hours : '' }}</p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Where did you hear abouts Jyotish Rahsaya?</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->hear_astrotalk : '' }}
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="col-md-6 py-2" style="border:1px solid;">
                                                <p class="pb-2 border-bottom" style="color: rgb(13 149 137);">
                                                    <strong>Other
                                                        Details</strong>
                                                </p>
                                                <div class="p1">
                                                    <p class="mb-0 fw-bold  p1-p">Why do you think we should onboard you?
                                                    </p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->onboard : '' }}
                                                    </p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class=" p1-p">Suitable time for interview</p>
                                                    <p>{{ $user != null ? $user->interview_time : '' }}</p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Currently Live City</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->current_address : '' }}
                                                    </p>
                                                </div>

                                                @php
                                                    $values =
                                                        $user->astrologer != null
                                                            ? explode(',', $user->astrologer->source_income_id)
                                                            : [];
                                                    $income = $income1
                                                        ->filter(function ($ps) use ($values) {
                                                            return in_array($ps->id, $values);
                                                        })
                                                        ->pluck('source_income')
                                                        ->implode(', ');
                                                @endphp
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Main source of bussiness</p>
                                                    <p>{{ $income }}</p>
                                                </div>
                                                @php
                                                    $values =
                                                        $user->astrologer != null
                                                            ? explode(',', $user->astrologer->qualification_id)
                                                            : [];
                                                    $Highqualification = $qualification1
                                                        ->filter(function ($ps) use ($values) {
                                                            return in_array($ps->id, $values);
                                                        })
                                                        ->pluck('qualification')
                                                        ->implode(', ');
                                                @endphp
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Highest Qualification</p>
                                                    <p>{{ $Highqualification }}</p>
                                                </div>

                                                @php
                                                    $degree2 = $user->astrologer
                                                        ? $degree1
                                                            ->whereIn('id', explode(',', $user->astrologer->degree_id))
                                                            ->pluck('degree')
                                                            ->implode(', ')
                                                        : '';
                                                    $values =
                                                        $user->astrologer != null
                                                            ? explode(',', $user->astrologer->degree_id)
                                                            : [];
                                                    $degree3 = $degree1
                                                        ->filter(function ($ps) use ($values) {
                                                            return in_array($ps->id, $values);
                                                        })
                                                        ->pluck('degree')
                                                        ->implode(', ');
                                                @endphp
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Degree/Diploma</p>
                                                    <p>{{ $degree2 }}</p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Expected Minimum Earning</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->minimum_earning : '' }}
                                                    </p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Expected Maximum Earning</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->minimum_earning : '' }}
                                                    </p>
                                                </div>
                                                <div class="p1 ">
                                                    <p class="mb-0 p1-p">Long Bio
                                                    </p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->bio : '' }}</p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Number of Foreign Country you Lived
                                                    </p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->travel_countries : '' }}
                                                    </p>
                                                </div>
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Currently Working</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->currently_working_stauts : '' }}
                                                    </p>
                                                </div>
                                                <!-- <div class="p1 d-flex justify-content-between">
                                                            <p>Good Quality</p>
                                                            <p>gg</p>
                                                        </div> -->
                                                <div class="p1 d-flex justify-content-between">
                                                    <p class="p1-p">Biggest challenge you faced</p>
                                                    <p>{{ $user->astrologer != null ? $user->astrologer->challenges : '' }}
                                                    </p>
                                                </div>
                                                <!-- <div class="p1 d-flex justify-content-between">
                                                            <p>A customer asking same question repatedly: What will you do</p>
                                                            <p>gg</p>
                                                        </div> -->
                                            </div>
                                            <div class="tabi mt-4">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <p class="pb-2 border-bottom"
                                                            style="color: rgb(13 149 137); font-weight: 600;">Availability
                                                        </p>
                                                        @foreach ($filteredAvailabilities as $day => $dates)
                                                            <div class="p1 mb-2">
                                                                <p class="mb-0"><strong>{{ $day }}</strong></p>
                                                                @foreach ($dates as $dateInfo)
                                                                    @foreach ($dateInfo['intervals'] as $interval)
                                                                        <button class="border rounded">
                                                                            {{ $interval }}</button>
                                                                    @endforeach
                                                                @endforeach
                                                            </div>
                                                        @endforeach

                                                        <div class="p1 mb-2">
                                                            <p class="mb-0"><strong>Chat Availability:</strong>
                                                                {{ $user->astrologer != null ? ($user->astrologer->status_chat == 1 ? 'online' : 'offline') : '' }}
                                                            </p>
                                                        </div>
                                                        <div class="p1 mb-2">
                                                            <p class="mb-0"><strong>Call Availability:</strong>
                                                                {{ $user->astrologer != null ? ($user->astrologer->status_call == 1 ? 'online' : 'offline') : '' }}
                                                            </p>
                                                        </div>
                                                        <div class="p1 mb-2">
                                                            <p class="mb-0"><strong>Video Call Availability:</strong>
                                                                {{ $user->astrologer != null ? ($user->astrologer->status_video == 1 ? 'online' : 'offline') : '' }}
                                                            </p>
                                                        </div>
                                                        <div class="p1 mb-2">
                                                            <p class="mb-0"><strong>Wait Time:</strong>
                                                                {{ $com->wait_time ?? '' }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    <div class="tab-pane fade" id="nav-profile" role="tabpanel"
                                        aria-labelledby="nav-profile-tab">
                                        <!-- <div class="cnt d-flex justify-content-between shadow-sm p-2 bg-white">
                                                    <div class="dt ps-3 pt-2">
                                                        <p class="mb-0">Chat with for -30 minutes</p>
                                                        <p><small>3-July-2024 16:53 pm</small></p>
                                                    </div>
                                                    <p class="pt-3 pe-3" style="color: rgb(13 149 137);
                            font-weight: 700;
                        ">INR-31.8</p>
                                                </div>
                                                <div class="cnt d-flex justify-content-between shadow-sm p-2 bg-white mt-3">
                                                    <div class="dt ps-3 pt-2">
                                                        <p class="mb-0">Chat with for -30 minutes</p>
                                                        <p><small>3-July-2024 16:53 pm</small></p>
                                                    </div>
                                                    <p class="pt-3 pe-3" style="color: rgb(13 149 137);
                            font-weight: 700;
                        ">INR-31.8</p>
                                                </div> -->
                                        @if ($wallets && $wallets->isNotEmpty())
                                            @foreach ($wallets as $wallet)
                                                <div
                                                    class="cnt d-flex justify-content-between shadow-sm p-2 bg-white mt-3">
                                                    <div class="dt ps-3 pt-2">
                                                        <p class="mb-0">{{ $wallet->remark }}</p>
                                                        <p><small>{{ \Carbon\Carbon::parse($wallet->created_at)->format('j-F-Y H:i A') }}</small>
                                                        </p>
                                                    </div>
                                                    @if ($wallet->payment_type == 'credit')
                                                        <p class="pt-3 pe-3"
                                                            style="color: rgb(13 149 137); font-weight: 700;">
                                                            INR {{ number_format($wallet->value, 2) }}
                                                        </p>
                                                    @else
                                                        <p class="pt-3 pe-3" style="color: red; font-weight: 700;">
                                                            INR {{ number_format($wallet->value, 2) }}
                                                        </p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <p>No Data Found</p>
                                        @endif

                                    </div>
                                    <div class="tab-pane fade" id="nav-contact" role="tabpanel"
                                        aria-labelledby="nav-contact-tab">
                                        <div class="row ">
                                            @if ($chat && $chat->isNotEmpty())
                                                @foreach ($chat as $c)
                                                    <div class="col-md-3 text-center mb-4">
                                                        <div class="pro bg-white py-3 ps-3 pe-3">
                                                            @if ($c->avatar)
                                                                <img src="{{ asset('uploads/customer/' . $c->avatar) }}"
                                                                    width="50%" style="border-radius:50%;">
                                                            @else
                                                                <img src="{{ asset('uploads/customer/avatar.png') }}"
                                                                    width="50%" style="border-radius:50%;">
                                                            @endif

                                                            <p class="mb-0">
                                                            <div><strong>{{ ucfirst($c->name) }}</strong></div>
                                                            ({{ $c->duration_time }} minutes)
                                                            ,
                                                            {{ $c->total_price == 0 ? 'Free Chat' : 'Rs. ' . $c->total_price }}
                                                            <div>{{ $c->communication_created_at }}</div>
                                                            </p>

                                                            <div class="arr text-success pb-1">
                                                                <i class="fa-solid fa-message pb-3"></i>
                                                                <small
                                                                    class="ps-2">{{ $c->order_count ? 'Pending' : 'Chat Complete' }}</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @else
                                                <p>No Data Found</p>
                                            @endif
                                        </div>

                                    </div>
                                    <div class="tab-pane fade" id="nav-call" role="tabpanel"
                                        aria-labelledby="nav-call-tab">
                                        <div class="row ">
                                            @if ($call && $call->isNotEmpty())
                                                @foreach ($call as $c)
                                                    <div class="col-md-3 text-center mb-4">
                                                        <div class="pro bg-white py-3 ps-3 pe-3">
                                                            @if ($c->avatar)
                                                                <img src="{{ asset('uploads/customer/' . $c->avatar) }}"
                                                                    width="50%" style="border-radius:50%;">
                                                            @else
                                                                <img src="{{ asset('uploads/customer/avatar.png') }}"
                                                                    width="50%" style="border-radius:50%;">
                                                            @endif

                                                            <p class="mb-0">
                                                            <div><strong>{{ ucfirst($c->name) }}</strong></div>
                                                            ({{ $c->duration_time }} minutes)
                                                            ,
                                                            {{ $c->total_price == 0 ? 'Free Chat' : 'Rs. ' . $c->total_price }}
                                                            <div>{{ $c->communication_created_at }}</div>
                                                            </p>


                                                            <div class="arr text-success pb-1">
                                                                <i class="fa-solid fa-phone pb-3"></i>
                                                                <small
                                                                    class="ps-2">{{ $c->order_count ? 'Pending' : 'Complete' }}</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @else
                                                <p>No Data Found</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="nav-report" role="tabpanel"
                                        aria-labelledby="nav-report-tab">
                                        <div class="tab">
                                            <div class="row row  bg-white pt-3  rounded-1 px-1 mt-3">
                                                <div class="col-md-3">
                                                    <p class="text-success mb-0">Test Name</p>
                                                    <p class="mb-0">28-June-2024 19:05 pm</p>
                                                    <p>Business report</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="nav-follow" role="tabpanel"
                                        aria-labelledby="nav-follow-tab">
                                        @if (isset($followerDetails) && !empty($followerDetails))
                                            <div class="tab2 mb-2">
                                                <div class="row bg-white pt-3 rounded-1 px-1 mt-3">
                                                    <div class="col-md-1">
                                                        <p><strong>#</strong></p>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <p><strong>Avatar</strong></p>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <p><strong>Name</strong></p>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <p><strong>Number</strong></p>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <p><strong>Date</strong></p>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <p><strong>Action</strong></p>
                                                    </div>
                                                </div>
                                            </div>

                                            @foreach ($followerDetails as $index => $follower)
                                                <div class="tab2 mt-2">
                                                    <div class="row bg-white pt-3 rounded-1 px-1 mt-3">
                                                        <div class="col-md-1">
                                                            <p>{{ $index + 1 }}</p>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <img style="width: 20%; border-radius: 50%;"
                                                                src="{{ $follower['avatar'] }}" alt="Avatar">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <p>{{ $follower['name'] }}</p>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <p>{{ $follower['mobile'] }}</p>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <p>{{ isset($follower['created_at']) ? \Carbon\Carbon::parse($follower['created_at'])->format('d-m-Y') : 'N/A' }}
                                                            </p>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <p><a class="text-decoration-none text-success"
                                                                    href="{{ url('/admin/customer/details', ['id' => base64_encode($follower['id'])]) }}"><i
                                                                        class="fa-regular fa-eye"></i>&nbsp;View</a></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @else
                                            <p>No Data Found</p>
                                        @endif


                                    </div>

                                    <div class="tab-pane fade" id="nav-notification" role="tabpanel"
                                        aria-labelledby="nav-notification-tab">
                                        <div class="tbl d-flex justify-content-between bg-white pt-3 px-3">
                                            <p><strong> #</strong>
                                            </p>
                                            <p><strong>TITLE</strong></p>
                                            <p><strong>DESCRIPTION</strong></p>
                                        </div>
                                        <div class="tbl mt-3 d-flex justify-content-between bg-white pt-3 px-3">
                                            <p>1</p>
                                            <p>Hey ghg, you received a chat request from</p>
                                            <p></p>
                                        </div>
                                        <div class="tbl mt-3 d-flex justify-content-between bg-white pt-3 px-3">
                                            <p>2</p>
                                            <p>Hey ghg, you received a chat request from</p>
                                            <p></p>
                                        </div>
                                        <div class="tbl mt-3 d-flex justify-content-between bg-white pt-3 px-3">
                                            <p>3</p>
                                            <p>Hey ghg, you received a chat request from</p>
                                            <p></p>
                                        </div>
                                        <div class="tbl mt-3 d-flex justify-content-between bg-white pt-3 px-3">
                                            <p>4</p>
                                            <p>Hey ghg, you received a chat request from</p>
                                            <p></p>
                                        </div>
                                        <div class="tbl mt-3 d-flex justify-content-between bg-white pt-3 px-3">
                                            <p>5</p>
                                            <p>Hey ghg, you received a chat request from</p>
                                            <p></p>
                                        </div>
                                        <div class="tbl mt-3 d-flex justify-content-between bg-white pt-3 px-3">
                                            <p>6</p>
                                            <p>Hey ghg, you received a chat request from</p>
                                            <p></p>
                                        </div>
                                        <div class="tbl mt-3 d-flex justify-content-between bg-white pt-3 px-3">
                                            <p>7</p>
                                            <p>Hey ghg, you received a chat request from</p>
                                            <p></p>
                                        </div>

                                    </div>
                                    <div class="tab-pane fade" id="nav-gift" role="tabpanel"
                                        aria-labelledby="nav-gift-tab">
                                        @if ($walletGifts && $walletGifts->isNotEmpty())
                                            <div class="row row bg-white pt-3  rounded-1 px-1">
                                                <div class="col-md-1">
                                                    <p><strong># </strong></p>
                                                </div>
                                                <div class="col-md-3">
                                                    <p><strong>Name</strong></p>
                                                </div>
                                                <div class="col-md-3">
                                                    <p><strong>GIFT NAME</strong></p>

                                                </div>
                                                <div class="col-md-3">
                                                    <p><strong>AMOUNT</strong></p>
                                                </div>
                                                <div class="col-md-2">
                                                    <p><strong>DATE</strong></p>
                                                </div>
                                            </div>

                                            @foreach ($walletGifts as $index => $gift)
                                                @php
                                                    $user_info = DB::table('wallets')
                                                        ->join('users', 'wallets.customer_d_id', '=', 'users.id')
                                                        ->where('wallets.customer_d_id', $gift->customer_d_id)
                                                        ->select('users.name')
                                                        ->first();
                                                @endphp
                                                <div class="row bg-white pt-3 mt-2 rounded-1 px-1">
                                                    <div class="col-md-1">
                                                        <p>{{ $index + 1 }}</p>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <p>{{ $user_info->name ?? '' }}</p>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <p>{{ $gift->gift_name ?? '' }}</p>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <p>INR {{ $gift->value ?? '' }}</p>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <p>{{ $gift->created_at ? $gift->created_at->format('d-m-Y') : '' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @else
                                            <p>No Data Found</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                </div>
            </div>


        </div>
    </div>
@endsection
