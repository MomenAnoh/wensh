<?php

return [
    'attributes' => [
        'code' => 'verification code',
        'email' => 'email address',
        'emergency_contact_phone' => 'emergency contact phone',
        'enabled' => 'notification status',
        'name' => 'full name',
        'phone' => 'phone number',
        'phone_code' => 'country calling code',
        'profile_photo' => 'profile photo',
    ],
    'auth' => [
        'account_deleted' => 'Your account has been deleted.',
        'invalid_otp' => 'The verification code is invalid or has expired.',
        'logged_out' => 'You have been logged out.',
        'otp_sent' => 'The verification code has been sent.',
        'rate_limited' => 'Please wait before requesting another verification code.',
        'refreshed' => 'The access token has been refreshed.',
        'unauthenticated' => 'You must be signed in to continue.',
        'user_loaded' => 'User data loaded successfully.',
        'verified' => 'The phone number was verified successfully.',
    ],
    'settings' => [
        'loaded' => 'Settings loaded successfully.',
    ],
    'content' => [
        'loaded' => 'Content loaded successfully.',
        'not_found' => 'The requested content was not found.',
    ],
    'complaints' => [
        'created' => 'Your complaint was submitted successfully.',
        'types_loaded' => 'Complaint types loaded successfully.',
    ],
    'driver' => [
        'attributes' => [
            'coverage_radius_km' => 'coverage radius in kilometers',
            'license_image' => 'driver license image',
            'registration_token' => 'registration token',
            'truck_image' => 'winch image',
            'truck_plate_number' => 'winch plate number',
        ],
        'not_approved' => 'Your account has not been approved yet.',
        'phone_not_verified' => 'Verify your phone number before submitting registration.',
        'registration_token_invalid' => 'The registration token is invalid or expired. Verify your phone number again.',
        'registered' => 'Your registration is submitted and waiting for admin approval.',
        'status_loaded' => 'Account status loaded successfully.',
    ],
    'countries' => [
        'loaded' => 'Countries loaded successfully.',
    ],
    'car_types' => [
        'loaded' => 'Car types loaded successfully.',
    ],
    'errors' => [
        'forbidden' => 'You are not authorized to perform this action.',
        'not_found' => 'The requested resource was not found.',
        'request_failed' => 'The request could not be completed.',
        'server_error' => 'An internal error occurred. Please try again later.',
    ],
    'notifications' => [
        'updated' => 'Notification preferences were updated.',
    ],
    'orders' => [
        'accepted' => 'Offer accepted and order prices updated successfully.',
        'accepted_pending_payment' => 'Offer accepted. Waiting for payment.',
        'counter_offer_sent' => 'Counter offer sent to the driver successfully.',
        'created' => 'Order created successfully.',
        'instant' => 'Instant',
        'loaded' => 'Order data loaded successfully.',
        'offer_loaded' => 'Offer details loaded successfully.',
        'offer_sent' => 'Offer sent to the customer successfully.',
        'offers_loaded' => 'Wensh offers loaded successfully.',
        'paid' => 'Offer paid successfully.',
        'price_calculated' => 'Suggested price calculated successfully.',
    ],
    'profile' => [
        'loaded' => 'Profile data loaded successfully.',
        'skipped' => 'You can complete your profile at any time.',
        'updated' => 'Your profile was saved successfully.',
    ],
    'validation_failed' => 'The request data is invalid.',
];
