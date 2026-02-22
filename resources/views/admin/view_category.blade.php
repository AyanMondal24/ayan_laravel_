@extends('admin.layouts.app')
@section('title')
Category View
@endsection

@section('content')


<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="card-title">Category Table</h3>
                </div>
                <!-- /.card-header -->
                <div class="card-body category-view">
                    <table class="table table-bordered table-responsive" id="category-table">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="6%">Image</th>
                                <th width="20%">Name</th>
                                <th width="15%">Action</th>
                            </tr>
                        </thead>
                        <tbody id="category-body">
                            @php
                            $serial_no = 1;
                            $output = "";
                            @endphp
                            @foreach ($category as $cat)
                            @php
                            $id = $cat->id;
                            $name = ucfirst($cat->name);
                            $image = $cat->image;
                            @endphp

                            <tr class='align-middle'>
                                <td class="text-center">{{$serial_no++}}</td>
                                <td>
                                    <div class='d-block category-view-image'>
                                        <img src='{{asset('assets/uploads/category/thumb/' . $image)}}' alt='{{$cat->image_alt}}' class='img-thumbnail rounded shadow-sm d-block'>
                                    </div>
                                </td>
                                <td>{{$name}}</td>

                                <td class='align-middle text-center'>
                                    <a href="{{route('admin.category.create',['enc_id'=>$cat->enc_id])}}" role='button' class='btn-sm btn btn-warning text-light me-1'><i class='fa-solid fa-edit'></i>
                                    </a>
                                    <a href="{{route('admin.category.delete',['enc_id'=>$cat->enc_id]) }}" role='button' class='btn-sm btn btn-danger text-light' data-file="{{$image}}" data-id="{{$cat->enc_id}}" id="deleteBtn"><i class='fa-solid fa-trash'></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>


                </div>
            </div>
            <a href="{{route('admin.category.create')}}" class="btn btn-outline-primary float-end mt-2 mb-2 w-20">Add New Category</a>

        </div>
        <div id="response-msg"> </div>


    </div>
</div>

@endsection

@push('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const totalRows = document.querySelectorAll('#category-table tbody tr').length;

        let lengthMenu = [5, 10, 25];

        if (totalRows <= 10) {
            lengthMenu = [5, totalRows];
        } else if (totalRows <= 25) {
            lengthMenu = [5, 10, totalRows];
        } else if (totalRows <= 50) {
            lengthMenu = [5, 10, 25, totalRows];
        } else {
            lengthMenu = [5, 10, 25, 50, totalRows];
        }

        let table = new DataTable('#category-table', {
            pageLength: 5,
            pageLength: lengthMenu[0],
            lengthMenu: lengthMenu,
            columnDefs: [{
                targets: [3], // Items & Action
                orderable: false
            }],
            ordering: true,
            searching: true,
            dom: "<'row mb-3 align-items-center'" +
                "<'col-md-4 d-flex align-items-center gap-2'l>" +
                "<'col-md-4 d-flex gap-2 product-filters'>" +
                "<'col-md-4 text-end'f>" +
                ">" +
                "<'row'<'col-12'tr>>" +
                "<'row mt-3'<'col-md-5'i><'col-md-7'p>>",

            initComplete: function() {
                document.getElementById('category-table').style.visibility = 'visible';
            }
        });

        $(document).on('click', '#deleteBtn', function(e) {
            e.preventDefault();
            let id = $(this).data('id');
            let file = $(this).data('file');

            $.ajax({
                url: "{{route('admin.category.delete')}}/" + id,
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    file: file
                },
                dataType: "JSON",
                success: function(response) {
                    // let res = JSON.parse(response);

                    if (response.status === "success") {
                        $("#response-msg")
                            .addClass("success-msg")
                            .removeClass("error-msg")
                            .html("Successfully Deleted.")
                            .fadeIn(200)
                            .delay(3000)
                            .fadeOut(200);
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    } else {
                        $("#response-msg")
                            .addClass("error-msg")
                            .removeClass("success-msg")
                            .html("Failed to delete image")
                            .fadeIn(200)
                            .delay(3000)
                            .fadeOut(200);
                    }
                }
            });
        })
    });
</script>

@endpush
