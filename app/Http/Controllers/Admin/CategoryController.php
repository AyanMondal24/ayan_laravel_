<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use App\Rules\FileCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

use function Illuminate\Foundation\publicPath;

class CategoryController extends Controller
{
    public function create($enc_id = null)
    {
        if (!empty($enc_id)) {
            $id = Crypt::decryptString($enc_id);
            // edit page
            $data['category'] = Categories::where('id', $id)->first();
            $data['title'] = 'Updating Categories';
        } else {
            // add page
            $data['category'] = null;
            $data['title'] = 'Adding Category';
        }
        return view('admin.add_category', $data);
    }

    public function store(Request $request)
    {
        // dd([
        //     'hasFile' => $request->hasFile('changeImage'),
        //     'file' => $request->file('changeImage'),
        //     'all' => $request->all(),
        // ]);

        $rules = [];
        $rules = [
            'name' => 'required',

        ];

        if (empty($request->input('id'))) {
            // add
            $rules['image'] = 'required|file|mimes:jpg,jpeg,png,webp|max:2048';
            $rules['alt_text'] = 'required';
        } else {
            // update
          
            $rules = [
                'changeImage' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
                'alt_text' => 'required'
            ];
        }

        $messages = [
            'image.max' => 'Image must not be greater than 2MB.',
            'image.mimes' => 'Only JPG, PNG or WEBP images are allowed.',
            'image.uploaded' => 'Image upload failed. Please try again.',

            'changeImage.max' => 'Image must not be greater than 2MB.',
            'changeImage.mimes' => 'Only JPG, PNG or WEBP images are allowed.',
            'changeImage.uploaded' => 'Image upload failed. Please try again.',

        ];

        $validate = Validator::make($request->all(), $rules, $messages);
        if ($validate->fails()) {
            $errors = [];
            foreach ($validate->errors()->toArray() as $field => $message) {
                $errors[$field] = $message[0];
            }
            return response()->json([
                'status' => 'error',
                'errors' => $errors
            ]);
        }

        $category_id = $request->input('id');

        if (empty($category_id)) {
            // $rowImage = isset($_FILES['image']['name']) ? str_replace(' ', '_', $_FILES['image']['name']) : '';
            if ($request->hasFile('image')) {
                $imageName = $request->file('image');
                $prefix = 'cat_';
                $unique_id = uniqid();
                $parm_folder = public_path('assets/uploads/category/original/');
                $ext = $imageName->extension();

                $new_file = $prefix . $unique_id . "." . $ext;
                $destination = $parm_folder . $new_file;


                if ($imageName->move($parm_folder, $new_file)) {

                    // Create resized versions using SAME filename
                    create_image_copy(
                        public_path('assets/uploads/category/'),
                        $new_file,
                        150,
                        150,
                        'thumb'
                    );

                    create_image_copy(
                        public_path('assets/uploads/category/'),
                        $new_file,
                        600,
                        600,
                        'medium'
                    );
                    $cat_name = $request->input('name');
                    $category_slug = generate_unique_slug($cat_name, 'categories', 'category_slug');
                    $data = [
                        'name' => $request->input('name'),
                        'image' => $new_file,
                        'image_alt' => $request->input('alt_text'),
                        'category_slug' => $category_slug
                    ];

                    if (Categories::create($data)) {
                        return response()->json(["status" => "success"]);
                    } else {
                        $original = public_path('assets/uploads/category/original/' . $new_file);
                        $medium   = public_path('assets/uploads/category/medium/'   . $new_file);
                        $thumb    = public_path('assets/uploads/category/thumb/'    . $new_file);

                        if (file_exists($original)) unlink($original);
                        if (file_exists($medium)) unlink($medium);
                        if (file_exists($thumb)) unlink($thumb);
                    }
                } else {
                    return response()->json(['status' => 'error', 'message' => "Faild to upload local folder : $destination "]);
                }
            }
        } else {
            // update page code
            // $changeImage = isset($_FILES['changeImage']['name']) ? str_replace(' ', '_', $_FILES['changeImage']['name']) : '';

            if ($request->hasFile('changeImage')) {
                $updateImage = $request->file('changeImage');
                $prefix = 'cat_';
                $unique_id = uniqid();
                $parm_folder = public_path('assets/uploads/category/original/');
                $ext = $updateImage->extension();

                $new_file = $prefix . $unique_id . "." . $ext;

                if ($updateImage->move($parm_folder, $new_file)) {

                    // Create resized versions using SAME filename
                    create_image_copy(
                        public_path('assets/uploads/category/'),
                        $new_file,
                        150,
                        150,
                        'thumb'
                    );

                    create_image_copy(
                        public_path('assets/uploads/category/'),
                        $new_file,
                        600,
                        600,
                        'medium'
                    );

                    $oldImageName = $request->input('old_img');
                    $category_id = $request->input('id');
                    $cat_name = $request->input('name');
                    $category_slug = generate_unique_slug($cat_name, 'categories', 'category_slug');

                    $data = [
                        'name' => $request->input('name'),
                        'image' => $new_file,
                        'image_alt' => $request->input('alt_text'),
                        'category_slug' => $category_slug
                    ];


                    // $this->category_model->getOldImage($category_id);
                    if (Categories::where('id', $category_id)->update($data)) {
                        $original = public_path('assets/uploads/category/original/' . $oldImageName);
                        $medium   = public_path('assets/uploads/category/medium/'   . $oldImageName);
                        $thumb    = public_path('assets/uploads/category/thumb/'    . $oldImageName);

                        if (file_exists($original)) unlink($original);
                        if (file_exists($medium)) unlink($medium);
                        if (file_exists($thumb)) unlink($thumb);
                        return response()->json(["status" => "update"]);
                    } else {
                        $original = public_path('assets/uploads/category/original/' . $new_file);
                        $medium   = public_path('assets/uploads/category/medium/'   . $new_file);
                        $thumb    = public_path('assets/uploads/category/thumb/'    . $new_file);

                        if (file_exists($original)) unlink($original);
                        if (file_exists($medium)) unlink($medium);
                        if (file_exists($thumb)) unlink($thumb);
                        return response()->json(["status" => "error", "message" => "Faild to upload database for image."]);
                    }
                } else {
                    return response()->json(['status' => 'error', 'message' => "Faild to upload local folder : $destination "]);
                }
            } else {
                $oldImageName = $request->input('old_img');
                $category_id = $request->input('id');
                $alt_text = $request->input('alt_text');
                $category_name = $request->input('name');
                $category_slug = generate_unique_slug($category_name, 'categories', 'category_slug');
                $data = [
                    'name' => $category_name,
                    'image' => $oldImageName,
                    'image_alt' => $alt_text,
                    'category_slug' => $category_slug
                ];
                if (Categories::where('id', $category_id)->update($data)) {
                    return response()->json(["status" => "update"]);
                } else {
                    return response()->json(["status" => "error", "message" => "Faild to upload database."]);
                }
            }
        }
    }

    public function index()
    {
        $category = Categories::get();
        foreach ($category as $cat) {
            $cat->enc_id = Crypt::encryptString((string)$cat->id);
        }
        return view('admin.view_category', compact('category'));
    }

    public function delete(Request $request, $enc_id)
    {
        $id = Crypt::decryptString($enc_id);

        $delete = Categories::where('id', $id)->delete();
        $file = $request->input('file');
        if ($delete) {
            $original = public_path('assets/uploads/category/original/' . $file);
            $medium   = public_path('assets/uploads/category/medium/'   . $file);
            $thumb    = public_path('assets/uploads/category/thumb/'    . $file);

            if (file_exists($original)) unlink($original);
            if (file_exists($medium)) unlink($medium);
            if (file_exists($thumb)) unlink($thumb);
            return response()->json([
                'status' => 'success'
            ]);
        } else {
            return response()->json([
                'status' => 'error'
            ]);
        }
        // load_admin_views('category_single_view', $data);
    }
}
