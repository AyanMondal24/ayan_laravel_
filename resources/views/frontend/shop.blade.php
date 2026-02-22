@extends('frontend.layouts.app')

@section('title')
Shop
@endsection
@section('content')
<!-- Single Page Header start -->
<div class="container-fluid page-header py-5">
    <h1 class="text-center text-white display-6">Shop</h1>
</div>
<!-- Single Page Header End -->


<!-- Fruits Shop Start-->
<div class="container-fluid fruite py-5">
    <div class="container py-5">
        <h1 class="mb-4">Fresh fruits shop</h1>
        <div class="row g-4">
            <div class="col-lg-12">
                <div class="row g-4">
                    <div class="col-xl-3">
                        <div class="input-group w-100 mx-auto d-flex">
                            <input type="search" name="search" id="search-box" class="form-control p-3" placeholder="keywords" aria-describedby="search-icon-1" value="<?= (isset($search) ? $search : '') ?>">
                            <span id="search-icon-1" class="input-group-text p-3"><i class="fa fa-search"></i></span>
                        </div>
                    </div>
                    <div class="col-6"></div>
                </div>
                <div class="row g-4">
                    <div class="col-lg-3">
                        <div class="row g-4">
                            <div class="col-lg-12">
                                <div class="mb-3">
                                    <h4>Categories</h4>
                                    <ul class="list-unstyled fruite-categorie" id="categories">
                                        <li>
                                            <div class="d-flex justify-content-between fruite-name" id="categories">
                                                <a href="#" data-category_name="all" class="active-category">All</a>
                                                <span>({{ $total_product }})</span>
                                            </div>
                                        </li>

                                        @foreach ($category as $cat)

                                        <li>
                                            <div class="d-flex justify-content-between fruite-name">
                                                <a href="#" data-category_name="{{ $cat->name }}">{{ $cat->name }}</a>
                                                <span>({{ $cat->total_products }})</span>
                                            </div>
                                        </li>
                                        @endforeach

                                    </ul>
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="mb-3">
                                    <h4 class="mb-2">Price</h4>
                                    <input type="range" class="form-range w-100" id="rangeInput" name="rangeInput" min="0" max="{{ $max_price }}" value="0" oninput="amount.value=rangeInput.value">
                                    &#8377;<output id="amount" name="amount" min-velue="0" max-value="{{ $max_price }}" for="rangeInput">0</output>
                                </div>
                            </div>

                            <div class="col-lg-12">
                                <div class="position-relative">
                                    <img src="{{ asset('assets/') }}/img/banner-fruits.jpg" class="img-fluid w-100 rounded" alt="">
                                    <div class="position-absolute" style="top: 50%; right: 10px; transform: translateY(-50%);">
                                        <h3 class="text-secondary fw-bold">Fresh <br> Fruits <br> Banner</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-9">
                        <div class="row g-4 justify-content-center" id="show-shop-product">
                            @foreach ($products as $product)
                            <?php
                            $desc = strip_tags($product->description);
                            $desc = mb_convert_case($desc, MB_CASE_TITLE, "UTF-8"); // Only makes each word Title Case
                            $desc = mb_strtolower($desc, "UTF-8"); // Make all lowercase
                            $desc = mb_strtoupper(mb_substr($desc, 0, 1, "UTF-8"), "UTF-8") . mb_substr($desc, 1, null, "UTF-8");
                            $desc = mb_substr($desc, 0, 70) . "...";
                            ?>
                            <div class="col-md-6 col-lg-6 col-xl-4 product-shop">
                                <div class="rounded position-relative fruite-item">
                                    <div class="fruite-img border border-bottom border-secondary" style="border-bottom: 1px;">
                                        <img src="{{ asset('assets/uploads/products/medium/' . $product->image_name) }}" class="img-fluid w-100 rounded-top" alt="{{ $product->alt_text }}">
                                    </div>
                                    <div class="text-white bg-secondary px-3 py-1 rounded position-absolute" style="top: 10px; left: 10px;">{{ $product->category_name }}</div>
                                    <div class="p-4 border border-secondary rounded-bottom product-content" style="height:245px; max-height:245px;">
                                        <h4 class="product-title"><a href="{{ route('product.details',[
                                        'category_slug'=>$product->category_slug,
                                        'product_slug'=>$product->slug
                                        ]) }}>">
                                                {{ $product->product_name }}
                                            </a></h4>
                                        <p class="text-dark fs-5 fw-bold mb-0 text-start product-price">&#8377; {{ $product->price }} <span> / {{ $product->short_name }}</span></p>
                                        <p class="text-start product-desc">{{ $desc }}</p>

                                        <a href="#" class="btn border border-secondary rounded-pill px-3 text-primary add-to-cart mt-0" data-id="{{$product->product_id}}"><i class="fa fa-shopping-bag me-2 text-primary"></i> Add to cart</a>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div class="col-12">
                            <div class="pagination d-flex justify-content-center mt-5" id="pagination-container">

                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Fruits Shop End-->

@endsection
@push('scripts')


<script>
    document.addEventListener('DOMContentLoaded', function() {
        window.addEventListener("pageshow", function(event) {
            // If page loaded from browser back/forward cache
            if (event.persisted) {
                location.reload();
            }
        });

        let category_name = 'all';
        let url = "{{route('shop.filter')}}";
        let price = null;
        // add to cart
        $(document).on("click", ".add-to-cart", function(e) {
            e.preventDefault();
            let product_id = $(this).data('id');
            let quantity = 1;
            let button = $(this);
            $.ajax({
                url: "{{route('cart.add_to_cart')}}",
                type: "POST",
                data: {
                    product_id: product_id,
                    quantity: quantity,
                    update_mode: "add"
                },
                dataType: "JSON",
                success: function(response) {
                    // console.log(response)
                    if (response.status === 'success') {
                        button.prop('disabled', true);
                        button.addClass('btn-disabled').text('Added To Cart');

                        // Update cart count in header
                        $('.cart-count').text(response.cart_items);
                    }
                }
            });
        });
        // pagination
        $(document).on('click', '.pagination a', function(e) {
            e.preventDefault();
            let pageno = $(this).data('pageno');
            let category_name = $("#current_category").val();
            let search = $("#search-box").val();
            let price = $("#rangeInput").val();
            loadTable(url, pageno, category_name, search, price)
        });

        // fetch data based on category
        $('#categories a').on('click', function(e) {
            e.preventDefault();
            $('#categories a').removeClass('active-category');
            $(this).addClass('active-category');

            let category_name = $(this).data('category_name');
            let url = "{{route('shop.filter')}}";
            let search = $("#search-box").val();
            let price = $("#rangeInput").val();

            loadTable(url, 1, category_name, search, price);
        });

        const searchDebounced = debounce(function() {

            let search = $('#search-box').val();
            let url = "{{route('shop.filter')}}";
            let current_category = $("#current_category").val();
            let price = $("#rangeInput").val();

            loadTable(url, 1, current_category, search, price);

        }, 300);
        $('#search-box').on('keyup', function() {
            searchDebounced();
        });
        let search = $('#search-box').val();
        if (search && search.length > 0) {
            searchDebounced();
        }

        $('#rangeInput').on('input', function() {
            let price = $(this).val();
            $("#amount").text(price);
            let url = "{{route('shop.filter')}}";
            let current_category = $("#current_category").val();
            let search = $("#search-box").val();

            loadTable(url, 1, current_category, search, price)
            // console.log(price)
        });
        loadTable(url, 1, category_name, search, price);

        function loadTable(url, pageno, category_name, search, price = null) {
            $.ajax({
                url: url,
                type: "POST",
                data: {
                    category_name: category_name,
                    pageno: pageno,
                    search: search,
                    price: price,
                },
                dataType: "JSON",
                success: function(response) {
                    set_page(response);

                }
            });
        }

    });

    function set_page(response) {

        let html = '';
        const products = response.products;
        const imageBase = "{{ asset('assets/uploads/products/medium') }}";
        const categoryBase = "{{ url('category') }}";
        products.forEach(product => {

            html += `
        <div class="col-md-6 col-lg-4 col-xl-4 organic-products">
            <div class="rounded position-relative fruite-item">
                <div class="fruite-img border border-secondary border-bottom-0" style="width: 100%; height:260px;">
                    <img  src="${imageBase}/${product.image_name}" class="img-fluid w-100 rounded-top" alt="${product.alt_text}" style="width:100%; height:100%; object-fit:cover;">
                </div>
                <div class="text-white bg-secondary px-3 py-1 rounded position-absolute" style="top: 10px; left: 10px;">${product.category_name}</div>
                <div class="p-4 border border-secondary  rounded-bottom product-content" style="height:245px; max-height:245px;">
                    <h4 class="product-title"><a href="${categoryBase}/${product.category_slug}/product/${product.slug}">
                        ${product.product_name}
                    </a></h4>
                    <p class="text-dark fs-5 fw-bold mb-0 text-start product-price">&#8377; ${product.price} <span> / ${product.short_name}</span></p>
                    <p class="text-start product-desc"> ${formatDescription(product.description)}</p>

                    <a href="#" class="btn border border-secondary rounded-pill px-3 text-primary add-to-cart mt-0" data-id=" ${product.product_id}"><i class="fa fa-shopping-bag me-2 text-primary"></i> Add to cart</a>
                </div>
            </div>
        </div>
            `;
        });
        $("#show-shop-product").html(html);
        $("#pagination-container").html(response.pagination);

    }

    function formatDescription(text) {
        if (!text) return '';
        text = text.replace(/<\/?[^>]+(>|$)/g, "");

        text = text.toLowerCase();

        text = text.charAt(0).toUpperCase() + text.slice(1);

        if (text.length > 70) {
            text = text.substring(0, 70) + "...";
        }

        return text;
    }
</script>
@endpush
