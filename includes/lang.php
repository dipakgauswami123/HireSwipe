<?php
/**
 * HireSwipe — Centralized English Strings (PDF Section 11: easy to localize later)
 */

return [
    // Auth & Validation messages (PDF Section 10 — exact wording!)
    'err_email'            => 'Enter a valid email.',
    'err_phone'            => 'Enter a valid phone number.',
    'err_password'         => 'Enter a valid password.',
    'err_confirm_password' => 'Enter a valid confirm password.',
    'err_password_match'   => 'Confirm password must match the password.',
    'err_otp'              => 'Enter a valid OTP.',
    'err_exp_lt_age'       => 'Experience should be less than age.',
    'err_ticket_required'  => 'Please enter at least one ticket value.',
    'err_ticket_max'       => 'You can add up to 5 tickets.',
    'err_upload_picture'   => 'Upload your picture.',
    'err_upload_logo'      => 'Upload your logo.',
    'err_upload_cv'        => 'Upload your CV.',
    'err_char_limit'       => 'Character limit reached.',
    'err_invalid_login'    => 'Invalid email or password. Please try again.',
    'err_email_exists'     => 'An account with this email already exists.',
    'err_csrf'             => 'Your session expired. Please refresh and try again.',
    'err_generic'          => 'Something went wrong please try again later.',
    'err_image_type'       => 'Please upload a JPG or PNG image.',
    'err_image_size'       => 'Image must be at most 1 MB.',
    'err_pdf_type'         => 'Please upload a PDF file only.',
    'err_pdf_size'         => 'PDF file must be at most 5 MB.',
    'err_duplicate_invite' => 'This candidate has already been invited to this job.',
    'err_duplicate_apply'  => 'You have already applied to this job.',

    // Empty / Missing states
    'empty_no_data'        => 'No data found',
    'empty_user_not_found' => 'User not found',

    // Success & Action messages (exact wording from PDF!)
    'msg_job_created'      => 'Job created successfully!',
    'msg_job_updated'      => 'Job updated successfully!',
    'msg_job_deleted'      => 'Job deleted successfully.',
    'msg_job_delete_confirm' => 'Are you sure you want to delete this job?',
    'msg_invite_accepted'  => 'Congratulations! Job accepted!',
    'msg_invite_declined'  => 'Application rejected',
    'msg_pic_updated'      => 'Profile picture updated successfully',
    'msg_profile_updated'  => 'Profile updated successfully',
    'msg_cv_updated'       => 'CV updated successfully',
    'msg_create_employer'  => 'Please create employer profile first.',
    'msg_create_employee'  => 'Please create employee profile first.',
    'msg_trial_expired'    => 'Your free 14 days trial has expired. Please choose a paid plan to continue.',
    'msg_match_found'      => 'It\'s a Match! An interview with a video call link has been scheduled.',
];
