@extends('layouts.admin.master')
<link rel="stylesheet" href="{{ asset('agora-vendor/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('agora/index.css') }}">
<style>
    .banner {
        padding: 10px;
        background-color: #1A0374;
        color: white;
    }

    .banner-text {
        padding: 8px 20px;
        margin: 0;
        font-size: 18px;
    }


    #join-form {
        margin-top: 10px;
    }

    .join-info-text {
        margin-bottom: 2px;
    }

    input {
        width: 100%;
        margin-bottom: 2px;
    }

    .player {
        width: 480px;
        height: 320px;
    }

    .player-name {
        margin: 8px 0;
    }

    @media (max-width: 640px) {
        .player {
            width: 320px;
            height: 240px;
        }
    }



    #join,
    #mic-btn,
    #video-btn {
        background-color: #0C9DFD;
        color: white;
        border-radius: 5px;
    }

    #join:hover,
    #mic-btn:hover,
    #video-btn:hover {
        background-color: rgba(2, 133, 221, 0.911);
    }

    .all-users-text {
        background: rgba(12, 157, 253, 0.897);
        padding: 30px;
        color: white;
        border-radius: 15px;
        max-height: 500px;
        overflow: scroll;
    }

    .btn-control {
        outline: none;
        border: 1px solid white;
        box-shadow: none;
    }

    .btn-control:hover,
    .btn-control:focus {
        outline: none;
        box-shadow: none;
        border: 1px solid white;
        background: rgb(12, 157, 253);
    }

    .remoteMicrophone,
    .remoteCamera {
        cursor: pointer;
    }


    #leave,
    {
    background-color: red;
    color: white;
    border-radius: 5px;
    }

    #leave:hover,
    {
    background-color: red;
    }
</style>
@section('content')
    {{-- <div class="container-fluid banner">
    <p class="banner-text">Basic Video Call</p>
    <a style="color: rgb(255, 255, 255);fill: rgb(255, 255, 255);fill-rule: evenodd; position: absolute; right: 10px; top: 4px;"
      class="Header-link " href="https://github.com/AgoraIO-Community/AgoraWebSDK-NG/tree/master/Demo">
      <svg class="octicon octicon-mark-github v-align-middle" height="32" viewBox="0 0 16 16" version="1.1" width="32" aria-hidden="true"><path fill-rule="evenodd" d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"></path></svg>
    </a>
  </div> --}}
    {{-- <script>
    // Trigger a Toastr success message on page load
    toastr.success("Your success message goes here");
</script> --}}
    <input type="hidden" name="custom_hidden_field" value="{{ base64_encode($user->id) }}" id="remove">
    {{-- <div id="success-alert" class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Congratulations!</strong><span> You can invite others join this channel by click </span><a href="" target="_blank">here</a>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
      <span aria-hidden="true">&times;</span>
    </button>
  </div>
  <div id="success-alert-with-token" class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Congratulations!</strong><span> Joined room successfully. </span>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
      <span aria-hidden="true">&times;</span>
    </button>
  </div>
  <div id="success-alert-with-token" class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Congratulations!</strong><span> Joined room successfully. </span>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
      <span aria-hidden="true">&times;</span>
    </button>
  </div> --}}

    <div class="container">
        <form id="join-form">
            <div class="row join-info-group d-none">
                <div class="col-sm">
                    <p class="join-info-text">AppID</p>
                    <input id="appid" type="text" placeholder="enter appid" value="{{ env('AGORA_APP_ID') }}"
                        required>
                    <p class="tips">If you don`t know what is your appid, checkout <a
                            href="https://docs.agora.io/en/Agora%20Platform/terms?platform=All%20Platforms#a-nameappidaapp-id">this</a>
                    </p>
                </div>
                <div class="col-sm">
                    <p class="join-info-text">Token(optional)</p>
                    <input id="token" type="text" placeholder="enter token" value="{{ $data->token }}">
                    <p class="tips">If you don`t know what is your token, checkout <a
                            href="https://docs.agora.io/en/Agora%20Platform/terms?platform=All%20Platforms#a-namekeyadynamic-key">this</a>
                    </p>
                </div>
                <div class="col-sm">
                    <p class="join-info-text">Channel</p>
                    <input id="channel" type="text" placeholder="enter channel name" value="{{ $data->channelName }}"
                        required>
                    <p class="tips">If you don`t know what is your channel, checkout <a
                            href="https://docs.agora.io/en/Agora%20Platform/terms?platform=All%20Platforms#channel">this</a>
                    </p>
                </div>
            </div>

            <div class="button-group mt-2">
                <button id="join" type="submit" class="btn btn-sm">Join</button>
                <button id="mic-btn" type="button" class="btn btn-sm" disabled>
                    <i id="mic-icon" class="fa fa-microphone"></i>
                </button>
                <button id="video-btn" type="button" class="btn btn-sm" disabled>
                    <i id="video-icon" class="fa fa-video"></i>
                </button>
                <button id="leave" type="button" class="btn btn-sm btn-danger" disabled>Disconnect</button>
            </div>
        </form>

        <div class="row video-group">
            <div class="col">
                <p id="local-player-name" class="player-name"></p>
                <div id="local-player" class="player"></div>
            </div>
            <div class="w-100"></div>
            <div class="col">
                <div id="remote-playerlist"></div>
            </div>
        </div>
    </div>
@endsection
@push('script')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"
        integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
    <script src="{{ asset('agora-vendor/jquery-3.4.1.min.js') }}"></script>
    <script src="{{ asset('agora-vendor/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('agora/AgoraRTC_N-4.20.0.js') }}"></script>
    <script src="{{ asset('agora/index.js') }}"></script>
    <script>
        $(window).on("load", function() {
            $('#join').click();
        });

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        function removeToken() {
            var id = $('#remove').val();
            // alert(id);
            $.ajax({
                url: "{{ route('admin.token-remove') }}", // Replace with your backend endpoint URL
                type: 'POST',
                data: {
                    id: id
                },
                success: function(response) {
                    if (response.success) {
                        // Handle success
                        toastr.success(response.message);

                        // window.setTimeout(() => {
                        //     window.location.reload();
                        // }, 2000);
                    } else {
                        // Handle unsuccessful response
                        toastr.error(response.message);
                    } // Log success message or handle accordingly
                },
                error: function(xhr, status, error) {
                    console.error(error); // Handle error
                }
            });
        }

        $(document).on('click', '#leave', function() {
            removeToken();
            window.setTimeout(() => {
                window.location = "{{ url('/') }}" +
                    "/admin/astrologer";
            }, 2000);
        });
    </script>
    @if ('success')
        <script>
            toastr.success("Joined room successfully");
        </script>
    @endif
@endpush
