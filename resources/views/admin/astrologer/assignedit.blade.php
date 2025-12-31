<div id="data-vl">
    <form method="POST" id="AssignForm1" action="{{ route('admin.interviewer.assign') }}">
        @csrf
        <input type="hidden" id="dataIdValue" name="user_id" value="{{ $a_id }}">
        <div class="row mb-3">
            <label for="name" class="col-md-4 col-form-label text-md-end">{{ __('Name') }}</label>
            @php
                $interview2 = DB::table('interviewers')->where('status', '<>', 2)->get();
            @endphp

            <div class="col-md-6">
                <select class="form-control" id="interview_name" name="interview_name">
                    <option value="">Select Name</option>
                    @if (count($interview2) > 0)
                        @foreach ($interview2 as $it)
                            @if ($it != null)
                                <option value="{{ $it->id }}" data-id="{{ $it->id }}"
                                    {{ $interviewer5 != null && $interviewer5->interview_name != null && $interviewer5->interview_name == $it->interview_name ? 'selected' : '' }}>
                                    {{ $it->interview_name }}
                                </option>
                            @endif
                        @endforeach
                    @endif
                </select>
                <p style="margin-bottom: 2px;" class="text-danger error_container" id="error-name"></p>
            </div>
        </div>
        @php
            $minDate = now()->format('Y-m-d\TH:i');
        @endphp
        <div class="row mb-3">
            <label for="interview_date" class="col-md-4 col-form-label text-md-end">{{ __('Interview Date') }}</label>

            <div class="col-md-6">
                <input id="interview_date" type="datetime-local" class="form-control" name="interview_date"
                    value="{{ $interviewer5->interview_time ?? '' }}" min="{{ $minDate }}">

                <p style="margin-bottom: 2px;" class="text-danger error_container" id="error-interview_date"></p>
            </div>
        </div>




        <div class="row mb-0">
            <div class="col-md-6 offset-md-4">
                <button type="submit" class="btn btn-primary submit">
                    {{ __('Assign') }}
                </button>
            </div>
        </div>
    </form>
</div>
