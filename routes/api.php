<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Member\MemberAuthController;
use App\Http\Controllers\Member\MemberForgotPasswordController;
use App\Http\Controllers\Member\MemberProfileController;
use App\Http\Controllers\Member\OfferController;
use App\Http\Controllers\Member\OfferStatController;
use App\Http\Controllers\Member\NotificationController;
use App\Http\Controllers\Member\ContactController;

Route::prefix('member')->group(function () {

    Route::post('/login', [MemberAuthController::class, 'login']);

    // for sso login
    Route::get('/sso-login', [MemberAuthController::class, 'ssoLogin']);

    Route::middleware('auth:member')->group(function () {
        Route::get('/profile', [MemberAuthController::class, 'profile']);
        Route::post('/logout', [MemberAuthController::class, 'logout']);
        Route::post('/update-profile-photo', [MemberProfileController::class, 'updateProfilePhoto']);
        Route::post('/update-cover-photo', [MemberProfileController::class, 'updateCoverPhoto']);
        Route::post('/update-business-logo', [MemberProfileController::class, 'updateBusinessLogo']);
        // Offer routes 
        Route::get('/offers', [OfferController::class, 'index']);
        Route::post('/offers', [OfferController::class, 'store']);
        Route::put('/offers/{id}', [OfferController::class, 'update']);
        Route::delete('/offers/{id}', [OfferController::class, 'destroy']);
        Route::get('/offer-categories', [OfferController::class, 'categories']);
        // For all offers (active) for members to view
        Route::get('/all-offers', [OfferController::class, 'allActive']);
         // for notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
         // saved offers 
         Route::get('/saved-offers', [OfferStatController::class, 'savedOffers']);

        
        Route::get('/member-stats', [MemberAuthController::class, 'memberStats']);
       
        Route::post('/offers/{id}/view', [OfferStatController::class, 'recordView']);
        Route::post('/offers/{id}/redeem', [OfferStatController::class, 'recordRedemption']);
        Route::post('/offers/{id}/save', [OfferStatController::class, 'toggleSave']);
        Route::get('/offers/{id}/stats', [OfferStatController::class, 'getOfferStats']);
        Route::get('/offers/{id}/saved', [OfferStatController::class, 'checkSaved']);

        Route::get('/recent-leads', [OfferStatController::class, 'recentLeads']);

        Route::post('/contact', [ContactController::class, 'store']); 
    });
    Route::post('/forgot-password', [MemberForgotPasswordController::class, 'forgotPassword']);
    Route::post('/verify-otp', [MemberForgotPasswordController::class, 'verifyOtp']);
    Route::post('/reset-password', [MemberForgotPasswordController::class, 'resetPassword']);
});
