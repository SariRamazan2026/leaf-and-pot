<?php
// =========================================================
// Image upload for products (US-A05)
//
// How to use it (see admin/product-form.php):
//   require_once __DIR__ . '/../components/upload.php';
//   $upload = upload_image($_FILES['image'] ?? null);
//
// The function gives back an array with two parts:
//   $upload['file']  = the new file name, e.g. "6750a1b2c3d4e.jpg"
//                      or "" if no image was chosen or something was wrong
//   $upload['error'] = an error message for the admin, or "" if all is okay
//
// Rules:
//   - only JPG, PNG and WEBP (we check the REAL type of the file,
//     not only the ending of the name)
//   - at most 2 MB
//   - every image gets a new unique name, so two images with the
//     same name (e.g. "plant.jpg") never overwrite each other
//   - the file is saved in images/products/
// =========================================================

// The biggest allowed file: 2 MB = 2 * 1024 * 1024 bytes
const MAX_IMAGE_SIZE = 2 * 1024 * 1024;

function upload_image($file)
{
    // 1. No image chosen: this is not an error.
    //    The page decides what to do (new product → default.jpg,
    //    edit → keep the old image).
    //    UPLOAD_ERR_NO_FILE = PHP's code for "the file field was empty".
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['file' => '', 'error' => ''];
    }

    // 2. The file is bigger than PHP allows (upload_max_filesize = 2M in php.ini).
    //    Then PHP does not even save the file and only gives us this code.
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['file' => '', 'error' => 'The image is too big. The maximum is 2 MB.'];
    }

    // 3. Any other upload problem (e.g. the upload stopped in the middle)
    //    UPLOAD_ERR_OK = 0 = everything worked
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['file' => '', 'error' => 'The image could not be uploaded. Please try again.'];
    }

    // 4. Check the size ourselves too (in case php.ini allows more than 2 MB)
    if ($file['size'] > MAX_IMAGE_SIZE) {
        return ['file' => '', 'error' => 'The image is too big. The maximum is 2 MB.'];
    }

    // 5. Check the REAL type of the file.
    //    getimagesize() opens the file and reads what it really is.
    //    It gives back false if the file is not an image at all
    //    (e.g. a PDF that was renamed to "photo.jpg").
    $info = getimagesize($file['tmp_name']);

    if ($info === false) {
        return ['file' => '', 'error' => 'Only JPG, PNG or WEBP images are allowed.'];
    }

    // The allowed types and the ending we give the new file.
    // The ending comes from the real type, not from the old file name.
    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    // $info['mime'] is the real type, e.g. "image/jpeg" or "image/gif"
    if (!isset($allowed_types[$info['mime']])) {
        // For example a GIF: it is an image, but not allowed
        return ['file' => '', 'error' => 'Only JPG, PNG or WEBP images are allowed.'];
    }

    $ext = $allowed_types[$info['mime']];

    // 6. A new unique name.
    //    uniqid() makes a text from the current time in microseconds,
    //    e.g. "6750a1b2c3d4e". So every upload gets a different name.
    $new_name = uniqid() . '.' . $ext;

    // The folder images/products/ (one folder up from components/)
    $target = __DIR__ . '/../images/products/' . $new_name;

    // 7. Move the file from PHP's temporary folder into our folder.
    //    move_uploaded_file() only works with real uploaded files,
    //    so nobody can move other files of the server with it.
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['file' => '', 'error' => 'The image could not be saved. Please try again.'];
    }

    // Everything worked: give back the new name (only the name, no folder,
    // like in seed.sql)
    return ['file' => $new_name, 'error' => ''];
}
