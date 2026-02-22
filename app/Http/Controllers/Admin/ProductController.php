<?php

namespace App\Http\Controllers\Admin;

use App\Rules\FileCheck;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Models\Product_images;
use App\Models\Product_units;
use App\Models\Products;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\Encryption\DecryptException;

class ProductController extends Controller
{
    public function index()
    {
        $total_item = Products::totalProducts(); // total records
        $products = Products::getProducts();

        foreach ($products as $product) {
            $product->enc_id = Crypt::encryptString((string) $product->id);
        }
        return view('admin.view_products', [
            'products'   => $products,
            'totalRows'  => $total_item
        ]);
    }


    public function create($enc_id = null)
    {
        $data['category'] = Categories::get();
        $data['units'] = Product_units::get();
        if ($enc_id) {
            $id = Crypt::decryptString($enc_id);
            $data['product'] = Products::where('id', $id)->first();
            $data['images'] = Product_images::where('product_id', $id)->orderBy('id', 'ASC')->get();
            $data['featuredimage'] = Product_images::where('product_id', $id)->where('is_featured', '0')->first();
            // die();
            $data['title'] = 'Updating Product';
        } else {
            // 🔹 Add mode: blank data
            $data['product'] = null;
            $data['images'] = null;
            $data['title'] = 'Adding Products';
        }
        return view('admin.add_products', $data);
    }


    public function store(Request $request)
    {
        $rules = [
            'name' => 'required',
            'price' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'unit' => 'required',
            'category' => 'required',
            'status' => 'required',
            'is_available' => 'required',
            'description' => 'required|min:10',
        ];

        // Featured image
        if (empty($request->id)) {
            $rules['is_featured_image'] = 'required|image|max:2048';
            $rules['alt_featured_text'] = 'required|string';
        } else {
            $rules['uploadedfeaturedimage'] = 'nullable|image|max:2048';
            $rules['uploaded_alt_featured_text'] = 'required|string';
        }

        // Other images
        $rules['images'] = ['nullable', 'array'];
        $rules['images.*'] = ['nullable', 'image', 'max:2048'];

        $rules['uploadchangeimage'] = ['nullable', 'array'];
        $rules['uploadchangeimage.*'] = ['nullable', 'image', 'max:2048'];

        if ($request->file('images')) {
            $rules['new_alt_text'] = ['required', 'array'];
            $rules['new_alt_text.*'] = ['required', 'string'];
        }


        $messages = [
            'images.*.max' => 'Each image must not be greater than 2MB.',
            'uploadchangeimage.*.max' => 'Each image must not be greater than 2MB.',
            'images.*.uploaded'=> 'Image upload failed. Please try again.',
            'uploadchangeimage.*.uploaded'=> 'Image upload failed. Please try again.'
        ];

        $validate = Validator::make($request->all(), $rules, $messages);

        if ($validate->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validate->errors()->toArray()
            ]);
        }

        // end validation

        $featured_product = ($request->input('is_featured') !== null) ? "0" : "1";
        $product_name = $request->input('name');

        // generate slug
        $slug = generate_unique_slug($product_name, 'products', 'slug');

        // 🔹 Prepare product data
        $data = [
            'name' => $request->input('name'),
            'price' => $request->input('price'),
            'quantity' => $request->input('quantity'),
            'unit_id' => $request->input('unit'),
            'category_id' => $request->input('category'),
            'status' => $request->input('status'),
            'is_available' => $request->input('is_available'),
            'description' => $request->input('description'),
            'is_featured' => $featured_product,
            'slug'         => $slug
        ];

        if (empty($request->input('id'))) {
            // ADD MODE
            $product_instant_id = Products::setProducts($data);

            if (!empty($product_instant_id)) {
                $insert_featured_image_status = false;
                $insert_others_image_status = false;
                $insert_product_status = false;

                $alt_texts = $request->input('new_alt_text');

                $perm_folder = public_path('assets/uploads/products/original/');

                if (!is_dir($perm_folder)) {
                    mkdir($perm_folder, 0755, true);
                }

                // insert other image

                $alt = $request->input('new_alt_text');

                $perm_folder = public_path('assets/uploads/products/original/');
                $alt_texts   = $request->input('new_alt_text');
                $product_id  = $product_instant_id;

                $original_folder = public_path('assets/uploads/products/');
                $result = upload_multiple_product_images(
                    $request,
                    $request->input('new_alt_text', []),
                    $original_folder,
                    $product_id
                );
                if ($result['status']) {
                    $insert_others_image_status = true;
                } else {
                    $insert_others_image_status = false;
                    foreach ($result['errors'] as $e) {
                        $errors[] = $e;
                    }
                }

                // add new featured image


                if ($insert_others_image_status) {
                    if ($request->hasFile('is_featured_image')) {
                        $is_featured_image = $request->file('is_featured_image');
                        $is_featured_image_name = time() . '_' . str_replace(' ', '_', $is_featured_image->getClientOriginalName());
                        $prefix = 'product_';
                        $unique_file = uniqid();
                        $ext = $is_featured_image->extension();

                        $new_file = $prefix . $unique_file . "." . $ext;
                        $directory = public_path('assets/uploads/products/original/');
                        // $tmp_name =$is_featured_image->getPathname() ;
                        if ($is_featured_image->move($directory, $new_file)) {

                            create_image_copy(
                                public_path('assets/uploads/products/'),
                                $new_file,
                                150,
                                150,
                                'thumb'
                            );

                            create_image_copy(
                                public_path('assets/uploads/products/'),
                                $new_file,
                                600,
                                600,
                                'medium'
                            );
                            $alt_featred_text = $request->input('alt_featured_text');

                            $featured_image = [
                                'product_id'  => $product_instant_id,
                                'image_name'  => $new_file,
                                'alt_text'    => $alt_featred_text,
                                'is_featured' => 0
                            ];

                            if (Product_images::create($featured_image)) {
                                $insert_featured_image_status = true;
                            } else {
                                $original = public_path('assets/uploads/products/original/' . $new_file);
                                $medium   = public_path('assets/uploads/products/medium/'   . $new_file);
                                $thumb    = public_path('assets/uploads/products/thumb/'    . $new_file);

                                if (file_exists($original)) unlink($original);
                                if (file_exists($medium)) unlink($medium);
                                if (file_exists($thumb)) unlink($thumb);
                                $errors[] = "DB Featured Image upload failed : {$new_file}";
                            }
                        } else {
                            $errors[] = "Featured Image upload failed : {$new_file}";
                        }
                    }
                }

                // add main product
                $insert_product_status = true;
            } else {
                $errors[] = "DB product insert failed  : $product_instant_id";
            }

            if (!$insert_product_status) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Product insert failed.'
                ]);
            }

            if (
                $insert_featured_image_status === false ||
                $insert_others_image_status === false ||
                !empty($errors)
            ) {
                return response()->json([
                    'status'   => 'success',
                    'message'  => 'Product saved successfully, but image upload had issues.',
                    'warnings' => $errors
                ]);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Product and images inserted successfully.'
            ]);
        } else {
            // UPDATE MODE ON
            $update_status = false;
            $insert_status = false;
            $product_status = false;
            $errors = [];
            $new_alt_text = $request->input('new_alt_text');

            $alt_texts = $request->input('alt_text');
            $product_id = $request->input('id');
            $image_ids = $request->input('image_id');


            $old_product = Products::where('id', $product_id)->first();

            if ($old_product && $old_product->name !== $product_name) {
                // name changed → regenerate slug
                $data['slug'] = generate_unique_slug($product_name, 'products', 'slug');
            } else {
                // name not changed → remove slug from update
                unset($data['slug']);
            }

            $perm_folder = public_path('assets/uploads/products/original/');
            $perm_folder_medium = public_path('assets/uploads/products/medium/');
            $perm_folder_thumb = public_path('assets/uploads/products/thumb/');

            if (!is_dir($perm_folder)) {
                mkdir($perm_folder, 0755, true);
            }

            $FeaturedImage = $request->file('uploadedfeaturedimage');


            $old_img = $request->input('oldfeaturedimage');

            $featured_img_id = $request->input('featured_image_id');
            // Update Featured Image
            if ($request->hasFile('uploadedfeaturedimage')) {

                $featured_file = $FeaturedImage;

                // Generate new filename
                $ext = $featured_file->extension();
                $new_file = 'product_' . uniqid() . '.' . $ext;
                $perm_path = $perm_folder . $new_file;

                // Move uploaded file
                // $destination = $perm_folder . $new_file;
                // $tmp_name = $FeaturedImage->getPathname();
                $directory = public_path('assets/uploads/products/original/');
                if ($FeaturedImage->move($directory, $new_file)) {

                    // Create resized versions using SAME filename
                    create_image_copy(
                        public_path('assets/uploads/products/'),
                        $new_file,
                        150,
                        150,
                        'thumb'
                    );

                    create_image_copy(
                        public_path('assets/uploads/products/'),
                        $new_file,
                        600,
                        600,
                        'medium'
                    );

                    $alt_featred_text = $request->input('uploaded_alt_featured_text');

                    // Prepare update data
                    $update_featured_image_data = [
                        'product_id' => $product_id,
                        'image_name' => $new_file,
                        'alt_text'   => $alt_featred_text,
                        'is_featured' => 0
                    ];

                    // Update DB
                    if (Product_images::where('id', $featured_img_id)->update($update_featured_image_data)) {

                        // Delete old image from original folder
                        if (file_exists($perm_folder . $old_img)) {
                            unlink($perm_folder . $old_img);
                        }

                        if (file_exists($perm_folder_medium . $old_img)) {
                            unlink($perm_folder_medium . $old_img);
                        }

                        if (file_exists($perm_folder_thumb . $old_img)) {
                            unlink($perm_folder_thumb . $old_img);
                        }

                        $update_status = true;
                    } else {
                        $original = public_path('assets/uploads/products/original/' . $new_file);
                        $medium   = public_path('assets/uploads/products/medium/'   . $new_file);
                        $thumb    = public_path('assets/uploads/products/thumb/'    . $new_file);

                        if (file_exists($original)) unlink($original);
                        if (file_exists($medium)) unlink($medium);
                        if (file_exists($thumb)) unlink($thumb);
                        $errors[] = "DB Update Featured Image upload failed: $new_file";
                    }
                } else {
                    $errors[] = "Update Featured Image upload local failed : {$new_file}";
                }
            } else {
                $alt_featred_text = $request->input('uploaded_alt_featured_text');
                $featured_img_id = $request->input('featured_image_id');
                $old_img = $request->input('oldfeaturedimage');

                // Prepare update data
                $update_featured_image_data = [
                    'product_id' => $product_id,
                    'image_name' => $old_img,
                    'alt_text'   => $alt_featred_text,
                    'is_featured' => 0
                ];

                // Update DB
                if (Product_images::where('id', $featured_img_id)->update($update_featured_image_data)) {
                    $update_status = true;
                } else {
                    $errors[] = "DB insert failed for featured alt text: $alt_featred_text";
                }
            }

            // update others images (newly inserted image only)

            if ($request->hasFile('images')) {
                $image = $request->file('images');
                $imageName = time() . '_' . str_replace('', '_', $image->getClientOriginalName());

                $perm_folder = public_path('assets/uploads/products/original/');
                $alt_textss   = $request->input('new_alt_text');
                $product_id  = $product_id;

                $result = upload_multiple_product_images(
                    $request,
                    $request->input('new_alt_text', []),
                    public_path('assets/uploads/products/'),
                    $product_id
                );

                if ($result['status']) {
                    $insert_others_image_status = true;
                } else {
                    $insert_others_image_status = false;
                    foreach ($result['errors'] as $e) {
                        $errors[] = $e;
                    }
                }
            }

            // end inserted image

            if (!empty($image_ids)) {
                foreach ($image_ids as $index => $img_id) {
                    $alt_text = isset($alt_texts[$index]) ? $alt_texts[$index] : '';

                    $image_data = [
                        'alt_text' => $alt_text,
                    ];

                    $insert_alt_type = Product_images::where('id', $img_id)->update($image_data);
                    if ($insert_alt_type) {
                        $update_status = true;
                    } else {
                        $errors[] = "Failed to update ALT TEXT $alt_text";
                    }
                }
            }

            // update page change ohters image and alt text
            // $update_images = isset($_FILES['uploadchangeimage']['name']) ?
            //     str_replace(' ', '_', $_FILES['uploadchangeimage']['name']) : []; //new update image

            $update_images = $request->file('uploadchangeimage', []);
            // $update_images=time().'_'. str_replace('','_',$update_images->getClientOriginalName());
            $alt_texts = $request->input('alt_text');

            if ($request->hasFile('uploadchangeimage')) {
                foreach ($update_images as $index => $image) {
                    if (!$image || !$image->isValid()) {
                        continue;
                    }

                    $image_id = isset($image_ids[$index]) ? $image_ids[$index] : null;
                    $alt_text =  $alt_texts[$index] ?? '';
                    // $current_filename = isset($uploaded_temps[$index]) ? $uploaded_temps[$index] : '';

                    $prefix = 'product_';
                    $unique_file = uniqid();
                    $ext =  $image->extension();
                    $new_file = $prefix . $unique_file . "." . $ext;



                    // $destination = $perm_folder . $new_file;
                    // $tmp_name = $image->getPathname();
                    if ($image->move($perm_folder, $new_file)) {

                        // Create resized versions using SAME filename
                        create_image_copy(
                            public_path('assets/uploads/products/'),
                            $new_file,
                            150,
                            150,
                            'thumb'
                        );

                        create_image_copy(
                            public_path('assets/uploads/products/'),
                            $new_file,
                            600,
                            600,
                            'medium'
                        );

                        // Prepare data for DB update
                        $image_data = [
                            'image_name' => $new_file, // New filename
                            'alt_text' => $alt_text,
                            'is_featured' => 1
                        ];
                        // Update the existing image record (assuming $image_id is valid)
                        if ($image_id) {
                            $old_image = Product_images::where('id', $image_id)->first();

                            if (Product_images::where('id', $image_id)->update($image_data)) {
                                $update_status = true;
                                if ($old_image && !empty($old_image->image_name)) {

                                    $old_file = $old_image->image_name;

                                    $original = public_path('assets/uploads/products/original/' . $old_file);
                                    $medium   = public_path('assets/uploads/products/medium/'   . $old_file);
                                    $thumb    = public_path('assets/uploads/products/thumb/'    . $old_file);

                                    if (file_exists($original)) unlink($original);
                                    if (file_exists($medium)) unlink($medium);
                                    if (file_exists($thumb)) unlink($thumb);
                                }
                            } else {
                                $original = public_path('assets/uploads/products/original/' . $new_file);
                                $medium   = public_path('assets/uploads/products/medium/'   . $new_file);
                                $thumb    = public_path('assets/uploads/products/thumb/'    . $new_file);

                                if (file_exists($original)) unlink($original);
                                if (file_exists($medium)) unlink($medium);
                                if (file_exists($thumb)) unlink($thumb);
                                // echo json_encode(['status' => 'error', 'message' => 'Failed to update product.']);
                                $errors[] = "Failed to update image for index {$index}.";
                            }
                        }
                    } else {
                        $errors[] = "Update Others Image upload failed for file: {$new_file}";
                    }
                }
            }

            // Update main product info
            if (Products::where('id', $product_id)->update($data)) {
                $product_status = true;
            } else {
                $errors[] = "Failed to update main product.";
            }

            $response = [];

            if (!empty($errors)) {
                $response = [
                    'status' => 'error',
                    'message' => 'Some operations failed.',
                    'errors' => $errors
                ];
            } elseif ($insert_status) {
                $response = [
                    'status' => 'success',
                    'message' => 'Images inserted successfully.'
                ];
            } elseif ($update_status || $product_status) {
                $response = [
                    'status' => 'update',
                    'message' => 'Product updated successfully.'
                ];
            } else {
                $response = [
                    'status' => 'error',
                    'message' => 'No operation performed.'
                ];
            }

            return response()->json($response);
        }
    }

    public function view($enc_id)
    {
        try {
            $id = Crypt::decryptString($enc_id);
        } catch (DecryptException $e) {
            return redirect()
                ->route('admin.product')
                ->with('error', 'Invalid product link');
        }
        // var_dump($data);
        // $data = $this->product_model->singleView($id);
        $product = Products::getProductById($id);
        $images = Product_images::getImagesById($id);
        return view('admin.product_single_view', compact('product', 'images'));
    }

    public function make_featured(Request $request)
    {
        $image_id = $request->input('image_id');
        $product_id = $request->input('product_id');

        if (!$image_id || !$product_id) {
            return response()->json(["status" => "error", "message" => "Invalid request"]);
        }

        if (Product_images::makeFeatured($product_id, $image_id)) {
            return response()->json(["status" => "success", "message" => "Featured Image Updated."]);
        } else {
            return response()->json(["status" => "error", "message" => "Cannot Update Featured Image."]);
        }
    }

    // delete product
    public function delete($enc_id)
    {
        $id = Crypt::decryptString($enc_id);
        $images = Product_images::where('product_id', $id)->get();

        $delete = Products::where('id', $id)->delete();
        if ($delete) {
            foreach ($images as $img) {
                $original = public_path('assets/uploads/products/original/' . $img->image_name);
                $medium   = public_path('assets/uploads/products/medium/'   . $img->image_name);
                $thumb    = public_path('assets/uploads/products/thumb/'    . $img->image_name);

                if (file_exists($original)) unlink($original);
                if (file_exists($medium)) unlink($medium);
                if (file_exists($thumb)) unlink($thumb);
            }
            return response()->json([
                'status' => 'success',
                'message' => 'Product deleted successfully'
            ]);
        } else {
            return response()->json([
                'status' => 'error'
            ]);
        }
    }

    // delete single image in edit page
    public function delete_image(Request $request)
    {
        $filename = $request->input('filename');
        // when user click cross btn the delete from database also
        $id = $request->input('id');
        if (!empty($id)) {

            if (Product_images::where('image_name', $filename)->where('id', $id)->delete()) {
                $targetDirProducts_original = public_path('assets/uploads/products/original/');
                $targetDirProducts_medium = public_path('assets/uploads/products/medium/');
                $targetDirProducts_thumb = public_path('assets/uploads/products/thumb/');
                $status = false;
                if ($filename && file_exists($targetDirProducts_original . $filename)) {
                    unlink($targetDirProducts_original . $filename);
                    $status = true;
                }
                if ($filename && file_exists($targetDirProducts_medium . $filename)) {
                    unlink($targetDirProducts_medium . $filename);
                    $status = true;
                }
                if ($filename && file_exists($targetDirProducts_thumb . $filename)) {
                    unlink($targetDirProducts_thumb . $filename);
                    $status = true;
                }
            }
        }

        if ($status == true) {
            return response()->json(['status' => 'success', 'message' => 'File found and deleted.']);
        }
    }
}
