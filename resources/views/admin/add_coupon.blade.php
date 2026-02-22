@extends('admin.layouts.app')
@section('title')
Coupon Create
@endsection

@section('content')

<div class="container add-form">
    <h2 class="text-center"><?= $title ?></h2>

    <form action="{{route('admin.coupon.store')}}" method="post" enctype="multipart/form-data" class="p-2" id="coupon-form">
        @csrf
        <div class="row">
            <!-- Coupon Code -->

            @if (!empty($coupons))
            <input type="hidden" name="c_id" value="{{$coupons->id}}">
            <input type="hidden" name="old_img" value="{{$coupons->image}}">
            @endif
            <div class="form-group col-md-6 col-lg-6 col-sm-12">
                <label>Coupon Code <sup>*</sup></label>
                <input type="text" name="code" class="form-control" value="{{old('code', isset($coupons) ? $coupons->code : '')}}">
                <span style="color:#ff3030; font-size:16px;letter-spacing:0.7px;font-weight:lighter!important;" class="error-text"></span>
            </div>

            <!-- Discount Type -->
            <div class="form-group col-md-6 col-lg-6 col-sm-12">
                <label>Discount Type <sup>*</sup></label>
                <select name="discount_type" class="form-control">
                    <option value="">Select Type</option>
                    <option value="percentage" {{ old('discount_type', $coupons->discount_type ?? '') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                    <option value="fixed" {{old('discount_type',$coupons->discount_type ?? '') === 'fixed' ? 'selected' : ''}}>Flat</option>
                </select>
                <span style="color:#ff3030; font-size:16px;letter-spacing:0.7px;font-weight:lighter!important;" class="error-text"></span>
            </div>

            <!-- Discount Value -->
            <div class="form-group col-md-6 col-lg-6 col-sm-12">
                <label>Discount Value <sup>*</sup></label>
                <input type="number" name="discount_value" step="0.01" class="form-control" value="{{old('discount_value', isset($coupons) ? $coupons->discount_value : '')}}">
                <span style="color:#ff3030; font-size:16px;letter-spacing:0.7px;font-weight:lighter!important;" class="error-text"></span>
            </div>

            <!-- Minimum Purchase -->
            <div class="form-group col-md-6 col-lg-6 col-sm-12">
                <label>Minimum Purchase</label>
                <input type="number" name="min_purchase" step="0.01" class="form-control" value="{{old('min_purchase', isset($coupons) ? $coupons->min_purchase : '')}}">
            </div>

            <!-- Start Date -->
            <div class="form-group col-md-6 col-lg-6 col-sm-12">
                <label>Start Date <sup>*</sup></label>
                <input type="date" name="start_date" class="form-control" value="{{old('start_date', isset($coupons) ? $coupons->start_date : '')}}">
                <span style="color:#ff3030; font-size:16px;letter-spacing:0.7px;font-weight:lighter!important;" class="error-text"></span>
            </div>

            <!-- Expiry Date -->
            <div class="form-group col-md-6 col-lg-6 col-sm-12">
                <label>Expiry Date <sup>*</sup></label>
                <input type="date" name="expiry_date" class="form-control" value="{{old('expiry_date', isset($coupons) ? $coupons->expiry_date : '')}}">
                <span style="color:#ff3030; font-size:16px;letter-spacing:0.7px;font-weight:lighter!important;" class="error-text"></span>
            </div>

            <!-- Status -->
            <div class="form-group col-md-6 col-lg-6 col-sm-12">
                <label>Status <sup>*</sup></label>
                <select name="status" class="form-control">
                    <option value="1"
                        {{ (string) old('status', $coupons->status ?? '') === '1' ? 'selected' : '' }}>
                        Active
                    </option>

                    <option value="0"
                        {{ (string) old('status', $coupons->status ?? '') === '0' ? 'selected' : '' }}>
                        Inactive
                    </option>
                </select>

                <span style="color:#ff3030; font-size:16px;letter-spacing:0.7px;font-weight:lighter!important;" class="error-text"></span>
            </div>

            <div class="form-group col-md-6 col-lg-6 col-sm-12 d-flex flex-column">
                <label for="">Image </label>

                @if (!empty($coupons))
                <div class=" position-relative d-inline-block mt-2 me-2">
                    <div class="image-box">
                        <div>
                            <img id="previewImage" src="{{asset('assets/uploads/coupons/medium/' . $coupons->image)}}" class="img-thumbnail" style="width:100%;height:300px;object-fit:cover;">
                        </div>

                        <label class="change-btn translate-middle text-white bg-dark bg-opacity-75 px-2 py-1 rounded"
                            for="image"
                            style="position:absolute;top:50%; left:50%; font-size:12px;cursor:pointer;opacity:0;transition:opacity 0.3s;z-index:2;">
                            Change
                        </label>
                    </div>

                </div>
                @endif
                @if (empty($coupons))
                <label for="image" class="upload-box">
                    <div id="previewContainer" class="upload-box mt-4 border rounded d-flex align-items-center justify-content-center"
                        style="width:100%;height:300px;cursor:pointer; overflow:hidden; position:relative;">

                        <!-- Preview Image (initially hidden) -->
                        <img id="previewImage" src="" class="coupon-image ">
                        <button id="removeBtn" type="button" class="btn btn-danger" style="display:none; border-radius:50%; position: absolute; top:0px; right:0px;">X</button>
                        <!-- Plus Icon -->
                        <i id="uploadIcon" class="bi bi-plus-lg fs-3 text-primary"></i>
                    </div>
                </label>
                @endif

                <input type="file" name="image" class="form-control d-none" accept="image/*" id="image">
                <span style="color:#ff3030; font-size:16px;letter-spacing:0.7px;font-weight:lighter!important;" class="error-text"></span>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Save Coupon</button>
    </form>
    <a href="{{route('admin.coupon')}}" class="btn btn-outline-primary float-end mt-2 w-20">Coupon List</a>

    <div id="response-msg"></div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {

        $("#coupon-form").on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: $(this).attr('action'),
                type: "POST",
                dataType: "JSON",
                data: new FormData(this),
                processData: false,
                contentType: false,
                success: function(response) {
                    // if(response)
                    $('span.error-text').html('');
                    if (response.status === 'error') {
                        $.each(response.errors, function(field, message) {
                            $(`[name='${field}']`).closest('.form-group').find('span.error-text').html(message)
                        });
                        $("#response-msg")
                            .addClass('error-msg')
                            .removeClass('success-msg')
                            .html(response.message || "Validation failed.")
                            .fadeIn(200)
                            .delay(3000)
                            .fadeOut(200);
                    } else if (response.status === 'success') {
                        $("#coupon-form").trigger('reset');
                        $("#response-msg")
                            .addClass('success-msg')
                            .removeClass('error-msg')
                            .html(response.message)
                            .fadeIn(200)
                            .delay(3000)
                            .fadeOut(200);
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    }
                }
            })
        })
        // image preview
        $("#image").on("change", function(event) {
            let file = event.target.files[0];

            if (file) {
                let reader = new FileReader();

                reader.onload = function(e) {
                    $("#previewImage").attr("src", e.target.result).show();
                    $("#uploadIcon").hide(); // hide plus icon
                    $("#removeBtn").show();
                };

                reader.readAsDataURL(file);
            }
        });

        // remove image
        $("#removeBtn").on('click', function(e) {
            $("#previewImage").hide().attr("src", "");
            $("#uploadIcon").show();
            $("#removeBtn").hide();
            $("#image").val(""); // Reset file input
        })
    })
</script>
@endpush
