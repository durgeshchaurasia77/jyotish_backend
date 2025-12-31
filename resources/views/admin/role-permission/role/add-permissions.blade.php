@extends('layouts.admin.master')

@section('content')
<div class="container-fluid pt-4 px-4">
    <div class="row g-4">
        <div class="col-12 col-6">
            <div class="bg-light rounded h-100 p-4">
                <h6 class="mb-4">Role {{ $role->name ?? '' }}</h6>
                <div class="card-body">
                    <div class="example">
                        <form action="{{ route('admin.role.give-permission', ['id' => base64_encode($role->id)]) }}"
                              method="POST" id="editFrm" enctype="multipart/form-data">
                            @csrf

                            <label for="">Permissions</label>
                            <div class="row">
                                <div class="col-md-12">
                                    {{-- Select All Checkbox --}}
                                    <div class="mb-3">
                                        <label>
                                            <input type="checkbox" id="select-all-permissions" />
                                            <strong>Select All</strong>
                                        </label>
                                    </div>

                                    {{-- Permission Checkboxes in 4 Columns with small font --}}
                                    <div class="row">
                                        @php
                                            $allPermissions = collect();
                                            foreach ($permissions as $group) {
                                                $allPermissions = $allPermissions->merge($group->sortBy('name'));
                                            }

                                            $chunks = $allPermissions->chunk(ceil($allPermissions->count() / 4));
                                        @endphp

                                        @foreach ($chunks as $chunk)
                                            <div class="col-md-3">
                                                @foreach ($chunk as $permission)
                                                    <div class="form-check mb-2" style="font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                        <input type="checkbox" class="form-check-input" name="permission[]" value="{{ $permission->name }}"
                                                               id="perm-{{ $permission->id }}"
                                                               {{ in_array($permission->id, $rolePermissions) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="perm-{{ $permission->id }}" title="{{ $permission->name }}">
                                                            {{ $permission->name }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>

                                    <p style="margin-bottom: 2px;" class="text-danger error_container" id="error-permission"></p>
                                </div>
                            </div>

                            <div class="col-lg-12 text-center mt-2">
                                <button type="submit" class="btn btn-success submit mr-2">Update</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    $(document).ready(function () {
        // Handle form submit
        $(document).on('submit', 'form#editFrm', function (event) {
            event.preventDefault();
            $('p.error_container').html("");

            var form = $(this);
            var data = new FormData(form[0]);
            var url = form.attr("action");
            var loadingText = '<i class="fa fa-circle-o-notch fa-spin"></i> loading...';

            $('.submit').attr('disabled', true);
            $('.form-control').attr('readonly', true).addClass('disabled-link');
            $('.error-control').addClass('disabled-link');
            if ($('.submit').html() !== loadingText) {
                $('.submit').html(loadingText);
            }

            $.ajax({
                type: form.attr('method'),
                url: url,
                data: data,
                cache: false,
                contentType: false,
                processData: false,
                success: function (response) {
                    window.setTimeout(function () {
                        $('.submit').attr('disabled', false).html('Update');
                        $('.form-control').attr('readonly', false).removeClass('disabled-link');
                        $('.error-control').removeClass('disabled-link');
                    }, 2000);

                    if (response.success === true) {
                        toastr.success("Permissions added to role");
                        // window.setTimeout(function () {
                        //     window.location.reload();
                        // }, 2000);
                        window.setTimeout(function() {
                                window.location = "{{ url('/') }}" + "/admin/role";
                            }, 2000);

                    }

                    if (response.success === false) {
                        for (control in response.errors) {
                            var error_text = control.replace('.', "_");

                            if (control.startsWith('permission')) {
                                $('#error-permission').html(response.errors[control][0]);
                            } else {
                                $('#error-' + error_text).html(response.errors[control][0]);
                            }
                        }
                    }
                },
                error: function (response) {
                    console.log(response);
                }
            });

            event.stopImmediatePropagation();
            return false;
        });

        // Select All Permissions
        $('#select-all-permissions').on('change', function () {
            const isChecked = $(this).is(':checked');
            $('input[name="permission[]"]').prop('checked', isChecked);
        });

        // Keep "Select All" in sync with individual checkboxes
        $(document).on('change', 'input[name="permission[]"]', function () {
            const total = $('input[name="permission[]"]').length;
            const checked = $('input[name="permission[]"]:checked').length;
            $('#select-all-permissions').prop('checked', total === checked);
        });

        // Set "Select All" initially if all permissions are already checked
        const totalPermissions = $('input[name="permission[]"]').length;
        const checkedPermissions = $('input[name="permission[]"]:checked').length;
        $('#select-all-permissions').prop('checked', totalPermissions === checkedPermissions);
    });
</script>
@endpush
