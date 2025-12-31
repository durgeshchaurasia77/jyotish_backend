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

        div#nav-call-tab,
        div#nav-tabContent,
        div#nav-call-tab,
        div#nav-report-tab,
        div#nav-notification-tab,
        div#nav-gift-tab,
        div#nav-profile-tab,
        div#nav-home-tab {
            overflow-y: scroll;
            height: 28rem;
        }

        button.active#nav-tab3-tab,
        .active#nav-tab2-tab {
            background-color: white;
            border: none;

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

        #nav-tabContent .fade:not(.show) {
            display: none;
        }

        .cardI img {
            width: 50%;
            border-radius: 50%;
            object-fit: cover;
        }

        .bg-light.p-4.rounded {
            overflow-y: scroll;
            height: 31rem;
        }

        p {
            margin-bottom: 0;
        }
    </style>
    <div class="container-fluid pt-4 h-100 px-4">
        <div class="row g-4">
            <div class="col-12 col-6">
                <div class="bg-light rounded  p-4">
                    <h6 class="mb-4">Customer Details</h6>
                    <section class="container mt-5">
                        <div class="row">
                            <div class="card p-3 shadow">
                                <div class="row">
                                    <div class="col-md-4 py-5 border-end">
                                        <div class="profile d-flex justify-content-center">
                                            @if ($user != null ? $user->avatar : '')
                                                <img class="mt-2" src="{{ $user->avatar }}" width="30%" alt="img">
                                            @endif
                                            <p class="align-content-center ps-3"><strong>
                                                    {{ ucfirst($user->name) ?? '' }}</strong><br>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-4 py-5 border-end">
                                        <p><strong>Contact Details</strong></p>
                                        <div class="icon d-flex">
                                            <i class="fa-regular fa-envelope pt-1"></i>
                                            <p class="ps-2">{{ $user->mobile ?? '' }}</p>
                                        </div>
                                        <div class="lo d-flex">
                                            <i class="fa-solid fa-location-dot pt-1"></i>
                                            <p class="ps-2">
                                                {{ $user->customer != null ? $user->customer->current_address ?? $user->customer->address : '' }}
                                                , {{ $user->customer->pincode ?? '' }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-4 py-5">
                                        <p>Details</p>
                                        <p class="mb-0"><b>Wallet Balance :</b> &nbsp;<span
                                                style="color: #0b460bc9;"><strong>INR : {{ $t_price ?? 0 }}
                                                </strong></span></p>
                                        <p class="mb-0"><b>Birth Date : </b>&nbsp;<span
                                                style="color: #0b460bc9;"><strong>{{ $user->customer != null ? $user->customer->dob : '' }}
                                                </strong></span></p>
                                        <p class="mb-0"><b>Birth Time :</b><span
                                                style=" color: #a42727;"><strong>{{ $user->customer != null ? $user->customer->dob_time : '' }}
                                                </strong></span></p>
                                        <p class="mb-0"><b>Birth Place :</b><span
                                                style=" color: #ffce17;"><strong>{{ $user->customer != null ? $user->customer->dob_place : '' }}
                                                    <!-- <p class="mb-0">Total Call Min: &nbsp;<span
                                            style=" color: #ffce17;"><strong>-Minutes</strong></span></p> -->

                                    </div>
                                </div>
                                <nav>
                                    <div class="nav nav-tabs mb-3   px-4 d-flex align-items-center justify-content-between"
                                        id="nav-tab" role="tablist">
                                        <button class="nav-link active" id="nav-home-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-home" type="button" role="tab"
                                            aria-controls="nav-home" aria-selected="false">Call
                                            History</button>
                                        <button class="nav-link" id="nav-profile-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-profile" type="button" role="tab"
                                            aria-controls="nav-profile" aria-selected="false">Wallet</button>


                                        <button class="nav-link" id="nav-contact-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-contact" type="button" role="tab"
                                            aria-controls="nav-contact" aria-selected="false">Chat
                                            History</button>
                                        <button class="nav-link " id="nav-call-tab" data-bs-toggle="tab"
                                            data-bs-target="#nav-call" type="button" role="tab"
                                            aria-controls="nav-call" aria-selected="true">Order
                                            Details</button>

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
                                            @if ($call && $call->isNotEmpty())
                                                @foreach ($call as $c)
                                                    <div class="col-md-3 text-center mb-4 ">
                                                        <div class="profile bg-white ">
                                                            @if ($c->avatar)
                                                                <img src="{{ asset('uploads/astrologer/' . $c->avatar) }}"
                                                                    width="65%">
                                                            @endif
                                                            <p class="pt-2">
                                                                <strong>{{ ucfirst($c->display_name ?? $c->name) }}</strong>
                                                            </p>
                                                            <p class="pb-2">{{ $c->communication_created_at }}</p>
                                                            <p class="pb-2">{{ $c->order_id }}</p>
                                                            @if ($c->order_count == '1')
                                                                <p class="pb-2">Call Rate:
                                                                    INR{{ $c->total_price / $c->duration_time }} /Min</p>
                                                                <p class="pb-2">Deduction: INR{{ $c->total_price }}</p>
                                                            @else
                                                                <p class="pb-2">Call Rate: INR{{ $c->total_price }} /Min
                                                                </p>
                                                            @endif
                                                            <p class="pb-2">Duration: {{ $c->duration_time }} Min</p>
                                                            <div
                                                                class="p d-flex text-danger justify-content-center pb-2 gap-2">
                                                                <i class="fa-regular fa-pen-to-square"></i>
                                                                <p>{{ $c->order_count ? 'Pending' : 'Complete' }}</p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @else
                                                <p>No Data Found</p>
                                            @endif

                                        </div>

                                    </div>


                                    <div class="tab-pane fade" id="nav-profile" role="tabpanel"
                                        aria-labelledby="nav-profile-tab">

                                        <div class="nav nav-tabs   " id="nav-tab" role="tablist">
                                            <button class="nav-link bt w-50 pt-3 pb-3 active" id="nav-tab2-tab"
                                                data-bs-toggle="tab" data-bs-target="#nav-tab2" type="button"
                                                role="tab" aria-controls="nav-tab2" aria-selected="false">Wallet
                                                Transaction
                                            </button>
                                            <button class="nav-link bt w-50 pt-3 pb-3" id="nav-tab3-tab"
                                                data-bs-toggle="tab" data-bs-target="#nav-tab3" type="button"
                                                role="tab" aria-controls="nav-tab3" aria-selected="false">Payments
                                                Logs</button>
                                        </div>
                                        <div class="tab-pane fade active show" id="nav-tab2" role="tabpanel"
                                            aria-labelledby="nav-tab2-tab">
                                            @if ($wallets && $wallets->isNotEmpty())
                                                @foreach ($wallets as $wallet)
                                                    <div
                                                        class="cnt d-flex justify-content-between shadow-sm p-2 bg-white mt-3">
                                                        <div class="dt ps-3 pt-2">
                                                            <p class="mb-0">{{ $wallet->remark }}</p>
                                                            <p><small>{{ $wallet->created_at->format('d-M-Y h:i a') }}</small>
                                                            </p>
                                                        </div>
                                                        <p class="pt-3 pe-3"
                                                            style="color: rgb(13 149 137); font-weight: 700;">INR
                                                            {{ $wallet->value }}</p>
                                                    </div>
                                                @endforeach
                                            @else
                                                <p>No Data Found</p>
                                            @endif
                                        </div>
                                        <div class="tab-pane fade" id="nav-tab3" role="tabpanel"
                                            aria-labelledby="nav-tab3-tab">
                                            @if (!empty($combinedData))
                                                <div class="table-responsive">
                                                    <table class="table border p-3 rounded">
                                                        <thead>
                                                            <tr>
                                                                <th>Order ID</th>
                                                                <th>Recharge</th>
                                                                <th>Status</th>
                                                                <th>Cashback</th>
                                                                <th>Date</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($combinedData as $recharge)
                                                                <tr>
                                                                    <td>{{ $recharge['payment_id'] }}</td>
                                                                    <td>INR {{ $recharge['recharge_value'] }}</td>
                                                                    <td>
                                                                        @if ($recharge['recharge_is_success'] === 1)
                                                                            <p class="text-success">
                                                                                <small>Complete</small>
                                                                            </p>
                                                                        @elseif ($recharge['recharge_is_success'] === 0)
                                                                            <p class="text-warning">
                                                                                <small>Pending</small>
                                                                            </p>
                                                                        @elseif ($recharge['recharge_is_success'] === 2)
                                                                            <p class="text-danger">
                                                                                <small>Failed</small>
                                                                            </p>
                                                                        @endif
                                                                    </td>

                                                                    <td>INR {{ $recharge['cashback_value'] }}</td>
                                                                    {{-- <td>
                                                                        <p class="{{ $recharge['cashback_is_success'] ? 'text-success' : 'text-danger' }}">
                                                                            <small>{{ $recharge['cashback_is_success'] ? 'Complete' : 'Pending' }}</small>
                                                                        </p>
                                                                    </td> --}}
                                                                    <td>
                                                                        <small>{{ \Carbon\Carbon::parse($recharge['cashback_created_at'])->format('d-M-Y h:i a') }}</small>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @else
                                                <p>No Data Found</p>
                                            @endif
                                        </div>

                                    </div>


                                    <div class="tab-pane fade" id="nav-contact" role="tabpanel"
                                        aria-labelledby="nav-contact-tab">
                                        <div class="row">
                                            @if ($chat && $chat->isNotEmpty())
                                                @foreach ($chat as $c)
                                                    <div class="col-md-3 mb-4  text-center">
                                                        <div class="profile bg-white ">
                                                            @if ($c->avatar)
                                                                <img src="{{ asset('uploads/astrologer/' . $c->avatar) }}"
                                                                    width="65%">
                                                            @endif
                                                            <p class="pt-2">
                                                                <strong>{{ $c->display_name ?? $c->name }}</strong>
                                                            </p>
                                                            <p class="pb-2">{{ $c->communication_created_at }}</p>
                                                            <p>{{ $c->order_id }}</p>
                                                            <!-- <p>{{ $c->type }}</p> -->
                                                            @if ($c->order_count == '1')
                                                                <p class="pb-2">Chat Rate:
                                                                    INR{{ $c->total_price / $c->duration_time }} /Min</p>
                                                                <p class="pb-2">Deduction: INR{{ $c->total_price }}</p>
                                                            @else
                                                                <p class="pb-2">Chat Rate: INR{{ $c->total_price }} /Min
                                                                </p>
                                                            @endif

                                                            <p class="pb-2">Duration: {{ $c->duration_time }} Min</p>
                                                            <div
                                                                class="p d-flex text-danger justify-content-center gap-2 pb-2">
                                                                <i class="fa-regular fa-pen-to-square"></i>
                                                                <p>{{ $c->order_count ? 'Pending' : 'Complete' }}</p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @else
                                                <p>No Data Found</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="tab-pane fade text-center" id="nav-call" role="tabpanel"
                                        aria-labelledby="nav-call-tab">
                                        <div class="row">
                                            @if ($orderProduct && $orderProduct->isNotEmpty())
                                                @foreach ($orderProduct as $order)
                                                    <div class="col-md-4 text-center ">
                                                        <div class="cardI bg-white shadow-lg rounded-3">
                                                            @if ($order->image)
                                                                @php
                                                                    $images = json_decode($order->image, true);
                                                                @endphp
                                                                @if (is_array($images))
                                                                    @foreach ($images as $image)
                                                                        <img class="mx-auto d-flex py-3"
                                                                            src="{{ asset('uploads/product/' . $image) }}"
                                                                            width="50%">
                                                                    @endforeach
                                                                @endif
                                                            @endif
                                                            <div class="py-2 px-3">
                                                                <h5 class="text-success ps-2">
                                                                    <strong>{{ $order->title }}</strong>
                                                                </h5>
                                                                <p class="px-2 mb-0 pb-2">{{ ucfirst($order->name) }} ,
                                                                    {{ $order->address ?? $order->current_address }} ,
                                                                    {{ $order->pincode ?? '' }}</p>
                                                                <p class="mb-0 pb-2"><span
                                                                        class="text-danger px-2">Product Price:</span>INR
                                                                    {{ $order->value ?? '' }}</p>
                                                                @if ($order->wallet_deducted)
                                                                    <p class="mb-0 pb-2"><span
                                                                            class="text-danger px-2">Wallet
                                                                            Deduction:</span>INR
                                                                        {{ $order->wallet_deducted ?? '' }}</p>
                                                                    <p class="mb-0 pb-2"><span
                                                                            class="text-danger px-2">Payable
                                                                            Amount:</span>INR
                                                                        {{ $order->value - $order->wallet_deducted }}
                                                                    </p>
                                                                    <p class="mb-0 pb-2"><span
                                                                            class="text-danger px-2">GST:</span> 18%</p>
                                                                    <p class=" mb-0 pb-2"><span
                                                                            class="text-danger px-2">Total
                                                                            Amount:&nbsp;</span>INR
                                                                        {{ $order->value - $order->wallet_deducted + $order->gst_amount ?? '' }}
                                                                    </p>
                                                                @else
                                                                    <p class="mb-0 pb-2"><span
                                                                            class="text-danger px-2">GST:</span> 18%</p>
                                                                    <p class="mb-0 "><span class="text-danger px-2">Total
                                                                            Amount:&nbsp;</span>INR
                                                                        {{ $order->value + $order->gst_amount }} </p>
                                                                @endif

                                                                <p class="px-2 "><span class="text-danger">Date
                                                                        :&nbsp;</span>{{ $order->created_at }}</p>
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
                                        <p class="text-center">No Report Found</p>
                                    </div>
                                    <div class="tab-pane fade text-center" id="nav-follow" role="tabpanel"
                                        aria-labelledby="nav-follow-tab">
                                        @if (isset($followerDetails) && !empty($followerDetails))
                                            <div class="row bg-white pt-3  rounded-1 px-1">

                                                <div class="col-md-1">
                                                    <p>#</p>
                                                </div>
                                                <div class="col-md-2">
                                                    <p>PROFILE</p>
                                                </div>
                                                <div class="col-md-3">
                                                    <p>NAME</p>
                                                </div>
                                                <div class="col-md-2">
                                                    <p>CONTACT NO</p>
                                                </div>
                                                <div class="col-md-2">
                                                    <p>DATE</p>
                                                </div>
                                                <div class="col-md-2">
                                                    <p>ACTION</p>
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
                                                                    href="{{ url('/admin/astrologer/details', ['id' => base64_encode($follower['id'])]) }}"><i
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
                                        <div class="row  bg-white pt-3  rounded-1 px-1">
                                            <div class="col-md-2">
                                                <p><strong>#</strong></p>
                                            </div>
                                            <div class="col-md-5">
                                                <p><strong>TITLE</strong></p>
                                            </div>
                                            <div class="col-md-5">
                                                <p><strong>DESCRIPTION</strong></p>
                                            </div>
                                        </div>
                                        <div class="tab1 mt-2">
                                            <div class="row bg-white pt-3  rounded-1 px-1"">
                                                <div class="col-md-2">
                                                    <p>1</p>
                                                </div>
                                                <div class="col-md-5">
                                                    <p>Guru Parmanand is Online!</p>
                                                </div>
                                                <div class="col-md-5">
                                                    <p>Join before their waitlist grows!</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab2 mt-2">
                                            <div class="row bg-white pt-3  rounded-1 px-1">
                                                <div class="col-md-2">
                                                    <p>2</p>
                                                </div>
                                                <div class="col-md-5">
                                                    <p>Guru Parmanand is Online!</p>
                                                </div>
                                                <div class="col-md-5">
                                                    <p>Join before their waitlist grows!</p>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                    <div class="tab-pane fade text-center" id="nav-gift" role="tabpanel"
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
                                                        ->join('users', 'wallets.user_id', '=', 'users.id')
                                                        ->where('wallets.user_id', $gift->user_id)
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
                                                        <p>{{ $gift->value ?? '' }}</p>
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
                    <div class="card-body">
                        <div class="example">

                        </div>
                    </div>
                </div>
            </div>


        </div>
    </div>
@endsection
