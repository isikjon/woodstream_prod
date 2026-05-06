<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MobileAppBanner;
use Illuminate\Http\JsonResponse;

class MobileAppController extends Controller
{
    public function banners(): JsonResponse
    {
        $banners = MobileAppBanner::active()
            ->ordered()
            ->get()
            ->map(fn ($banner) => [
                'id'    => $banner->id,
                'title' => $banner->title,
                'type'  => $banner->type,
                'file'  => $banner->file_path ? asset('storage/' . $banner->file_path) : null,
                'link'  => $banner->link,
            ]);

        return response()->json([
            'success' => true,
            'data'    => $banners,
        ]);
    }
}
