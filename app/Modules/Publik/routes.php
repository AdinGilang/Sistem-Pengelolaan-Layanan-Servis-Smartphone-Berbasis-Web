<?php

use App\Modules\Publik\Controllers\HomeController;
use App\Modules\Publik\Controllers\LegalController;
use App\Modules\Publik\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/kebijakan-privasi', [LegalController::class, 'privasi'])->name('legal.privasi');
Route::get('/syarat-ketentuan', [LegalController::class, 'syarat'])->name('legal.syarat');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
