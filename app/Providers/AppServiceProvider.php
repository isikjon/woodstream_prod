<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\SocialNetwork;
use App\Models\Contact;
use App\Models\DutyManagerSchedule;
use App\Models\Category;
use App\Models\OldProduct;
use App\Observers\SocialNetworkObserver;
use App\Observers\ContactObserver;
use App\Observers\DutyManagerScheduleObserver;
use App\Observers\CategoryObserver;
use App\Observers\ProductImageObserver;
use App\Observers\ProductPriorityObserver;
use App\Observers\ManagerObserver;
use App\Models\Manager;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (!function_exists('mb_split')) {
            function mb_split($pattern, $string, $limit = -1) {
                return preg_split('/' . $pattern . '/u', $string, $limit);
            }
        }
        if (!function_exists('mb_str_split')) {
            function mb_str_split($string, $length = 1) {
                return preg_split('/(?<!^)(?!$)/u', $string);
            }
        }
    }

    public function boot(): void
    {
        SocialNetwork::observe(SocialNetworkObserver::class);
        Contact::observe(ContactObserver::class);
        DutyManagerSchedule::observe(DutyManagerScheduleObserver::class);
        Category::observe(CategoryObserver::class);
        OldProduct::observe([ProductImageObserver::class, ProductPriorityObserver::class]);
        Manager::observe(ManagerObserver::class);
    }
}
