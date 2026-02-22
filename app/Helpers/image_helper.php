<?php


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image;
use App\Models\Product_images;


if (!function_exists('upload_multiple_product_images')) {

    function upload_multiple_product_images(Request $request,array $altTexts,string $permFolder,int $productId) {

        $errors = [];
        $insertStatus = false;

        if (!$request->hasFile('images')) {
            return [
                'status' => false,
                'errors' => ['No images uploaded']
            ];
        }

        $images = $request->file('images');

        foreach ($images as $index => $image) {

            if (!$image->isValid()) {
                $errors[] = "Invalid file at index [$index]";
                continue;
            }

            $altText = $altTexts[$index] ?? null;

            $prefix = 'product_';
            $unique = uniqid();
            $ext = $image->getClientOriginalExtension();

            $newFile = $prefix . $unique . '.' . $ext;

            /* ----------------------------------
             | Ensure folders exist
             ----------------------------------*/
            $original_folder=$permFolder. '/original';
            File::ensureDirectoryExists($permFolder . '/original');
            File::ensureDirectoryExists($permFolder . '/thumb');
            File::ensureDirectoryExists($permFolder . '/medium');


            $originalPath = $original_folder . '/' . $newFile;

            /* ----------------------------------
             | Save original
             ----------------------------------*/
            $image->move($original_folder, $newFile);

            /* ----------------------------------
             | Create thumb
             ----------------------------------*/
            \Intervention\Image\Laravel\Facades\Image::read($originalPath)
                ->resize(150, 150, function ($c) {
                    $c->aspectRatio();
                    $c->upsize();
                })
                ->save($permFolder . '/thumb/' . $newFile, 90);

            /* ----------------------------------
             | Create medium
             ----------------------------------*/
            \Intervention\Image\Laravel\Facades\Image::read($originalPath)
                ->resize(600, 600, function ($c) {
                    $c->aspectRatio();
                    $c->upsize();
                })
                ->save($permFolder . '/medium/' . $newFile, 90);

            /* ----------------------------------
             | DB insert
             ----------------------------------*/
            $imageData = [
                'product_id'  => $productId,
                'image_name'  => $newFile,
                'alt_text'    => $altText,
                'is_featured' => 1,
            ];

            if (Product_images::create($imageData)) {
                $insertStatus = true;
            } else {

                // rollback files
                File::delete([
                    $originalPath,
                    dirname($permFolder) . '/thumb/' . $newFile,
                    dirname($permFolder) . '/medium/' . $newFile,
                ]);

                $errors[] = "DB insert failed index[$index] file:$newFile";
            }
        }

        return [
            'status' => $insertStatus,
            'errors' => $errors
        ];
    }
}

if (!function_exists('create_image_copy')) {

    function create_image_copy($uploadPath, $fileName, $width, $height, $folder)
    {
        $sourcePath = $uploadPath . 'original/' . $fileName;
        $destPath   = $uploadPath . $folder . '/' . $fileName;

        // Ensure destination folder exists
        if (!File::exists($uploadPath . $folder)) {
            File::makeDirectory($uploadPath . $folder, 0755, true);
        }

        if (!File::exists($sourcePath)) {
            return false;
        }

        \Intervention\Image\Laravel\Facades\Image::read($sourcePath)
            ->resize($width, $height, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })
            ->save($destPath, 90);

        return true;
    }
}

// for thumb size image
if (!function_exists('resize_image_single')) {

    function resize_image_single(string $file_path, int $width, int $height): bool
    {
        try {
            Image::read($file_path)
                ->resize($width, $height, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                })
                ->save($file_path, 90); // overwrite same file with 90% quality

            return true;
        } catch (\Throwable $e) {

            Log::error('Image Resize Error', [
                'file' => $file_path,
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }
}
