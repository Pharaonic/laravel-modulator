<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('shop', 'Modules\Shop\Http\Controllers\ShopController@index')->name('shop.index');
