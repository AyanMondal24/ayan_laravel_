<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class FileCheck implements ValidationRule
{
    protected string $type;

    protected array $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];
    protected array $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];
    protected int $maxSize = 2097152; // 2MB

    public function __construct(string $type)
    {
        // is_featured | uploadedfeaturedimage | images
        $this->type = $type;
    }



    // public function validate(string $attribute, mixed $value, Closure $fail): void
    // {
    //     /* ----------------------------------------
    //      | SINGLE FEATURED IMAGE (INSERT / UPDATE)
    //      ----------------------------------------*/
    //     if (in_array($this->type, ['is_featured', 'uploadedfeaturedimage', 'image', 'changeImage'])) {
    //         // if ($value === null) {
    //         //     return;
    //         // }

    //         // if (!$value instanceof UploadedFile) {
    //         //     // $fail('Featured image is required.');
    //         //     $label = str_replace('_', ' ', $this->type);
    //         //     $fail(ucfirst($label) . ' is required.');

    //         //     return;
    //         // }

    //         $this->validateSingleFile($value, $fail);
    //         return;
    //     }

    //     /* ----------------------------------------
    //      | MULTIPLE IMAGES (images[])
    //      ----------------------------------------*/
    //     if (is_array($value)) {

    //         foreach ($value as $file) {

    //             if (!$file instanceof UploadedFile) {
    //                 continue; // skip empty inputs
    //             }

    //             $this->validateSingleFile($file, $fail);
    //         }
    //     }
    // }

    /* ----------------------------------------
     | Common file validation
     ----------------------------------------*/
    // protected function validateSingleFile(UploadedFile $file, Closure $fail): void
    // {
    //     $ext  = strtolower($file->getClientOriginalExtension());
    //     $mime = $file->getMimeType();
    //     $size = $file->getSize();

    //     if (!in_array($ext, $this->allowedExt)) {
    //         $fail('Only JPG, JPEG, PNG, GIF allowed.');
    //         return;
    //     }

    //     if ($size > $this->maxSize) {
    //         $fail('Image must be less than 2MB.');
    //         return;
    //     }

    //     if (!in_array($mime, $this->allowedMime)) {
    //         $fail('Invalid image file.');
    //     }
    // }
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        /* ----------------------------------------
     | SINGLE IMAGE
     ----------------------------------------*/
        if (in_array($this->type, ['is_featured', 'uploadedfeaturedimage', 'image', 'changeImage'])) {

            // 🔹 Let Laravel handle required/image/max
            if (!$value instanceof UploadedFile) {
                return;
            }

            $this->validateSingleFile($value, $fail);
            return;
        }

        /* ----------------------------------------
     | MULTIPLE IMAGES
     ----------------------------------------*/
        if (is_array($value)) {
            foreach ($value as $file) {
                if (!$file instanceof UploadedFile) {
                    continue;
                }

                $this->validateSingleFile($file, $fail);
            }
        }
    }

    protected function validateSingleFile(UploadedFile $file, Closure $fail): void
    {
        // 1️⃣ Server-level upload errors (MUST BE FIRST)
        if (in_array($file->getError(), [
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE
        ])) {
            $fail('Image size must be less than 2MB.');
            return;
        }

        // 2️⃣ Extension check (extra safety)
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $this->allowedExt)) {
            $fail('Only JPG, JPEG, PNG, GIF images are allowed.');
            return;
        }

        // 3️⃣ MIME type check (extra safety)
        if (!in_array($file->getMimeType(), $this->allowedMime)) {
            $fail('Invalid image file.');
        }
    }
}
