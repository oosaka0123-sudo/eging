<?php
require __DIR__.'/../../public/partials/egi-functions.php';

function check_photo(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
}

$models = egl_egis();
check_photo(count($models) === 6, 'Expected six comparison models');
foreach ($models as $slug => $model) {
    $licensed = ($model['photo_status'] ?? '') === 'licensed';
    check_photo((egl_photo($model, $slug) !== '') === $licensed, $slug);
    // Metadata only. No placeholder asset or actual product endorsement.
    $sample = [
        'photo_status'=>'licensed', 'photo_permission'=>true, 'photo_license_type'=>'direct',
        'photo_rights_source'=>'test', 'photo_size'=>'3.5号', 'photo_type'=>$model['type'],
        'photo_color'=>'test', 'photo_sku'=>'test', 'photo_valid_until'=>'2099-12-31',
        'photo_url'=>"/assets/img/products/$slug.webp",
    ] + $model;
    check_photo(egl_photo_approved($sample, $slug), 'valid metadata '.$slug);
    foreach ([
        'photo_permission'=>false, 'photo_type'=>'other', 'photo_size'=>'3号',
        'photo_rights_source'=>' ', 'photo_sku'=>'', 'photo_color'=>'',
        'photo_url'=>'https://example.invalid/image.jpg', 'photo_license_type'=>'unknown',
    ] as $field => $bad) {
        check_photo(!egl_photo_approved([$field=>$bad] + $sample, $slug), $field);
    }
    foreach (['', '2000-01-01', '2099-02-29'] as $date) {
        check_photo(!egl_photo_approved(['photo_valid_until'=>$date] + $sample, $slug), 'expiry');
    }
    check_photo(!egl_photo_approved($sample, 'other'), 'wrong model');
    check_photo(!egl_photo_approved(['photo_license_type'=>'yahoo-affiliate','affiliate_verified'=>false] + $sample, $slug), 'unverified partner');
}
echo "Photo checks passed for six models.\n";
