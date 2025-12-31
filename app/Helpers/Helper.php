<?php
namespace App\Helpers;
use CountryFlag;
use Request;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Auth;
use Stevebauman\Location\Facades\Location;

class Helper
{
    public static function get_user_permission()
    {
        $role = Auth::user()->role_id;
        $action = DB::table('role_permissions')
            ->where('role_id', $role)
            ->first();
        $childs = explode(',', $action->permission_id ?? '');

        $permissions = DB::table('action_masters')
            ->whereIn('id', $childs)
            ->where('parent_id', 0)
            ->orderBy('display_order', 'desc')
            ->get();

        return $permissions;
    }
    public static function parentCategoryData($category_id)
    {
        $data = DB::table('categories')
            ->where('id', $category_id)
            ->first();
        return $data;
    }
    public static function mapRelationshipStatus($statuses)
    {
        $statusMapping = [
            'Single' => 'Single',
            'Married' => 'Married',
            'Divorced' => 'Divorced',
            'Separated' => 'Separated',
            'Widowed' => 'Widowed',
        ];

        return array_map(function ($status) use ($statusMapping) {
            return $statusMapping[$status] ?? '';
        }, $statuses);
    }

    public static function mapTopicConcern($topic)
    {
        $concernMapping = [
            'Career and Business' => 'Career and Business',
            'Marriage' => 'Marriage',
            'Love and Relationship' => 'Love and Relationship',
            'Wealth and Property' => 'Wealth and Property',
            'Education' => 'Education',
            'Legal Matters' => 'Legal Matters',
            'Child Name Consultation' => 'Child Name Consultation',
            'Business Name Consultation' => 'Business Name Consultation',
            'Gem Stone Consultation' => 'Gem Stone Consultation',
            'Commodity Trading Consultation' => 'Commodity Trading Consultation',
            'Match Making' => 'Match Making',
            'Birth Time Rectification' => 'Birth Time Rectification',
            'Name Correction Consultation' => 'Name Correction Consultation',
            'Travel Abroad Consultation' => 'Travel Abroad Consultation',
            'Remedy Consultation' => 'Remedy Consultation',
            'Health Consultation' => 'Health Consultation',
            'Others' => 'Others',
        ];

        return array_map(function ($topic) use ($concernMapping) {
            return $concernMapping[$topic] ?? '';
        }, $topic);
    }

    public static function count_digit($number)
    {
        return strlen($number);
    }

    public static function divider($number_of_digits)
    {
        $tens = "1";

        if ($number_of_digits > 8) {
            return 10000000;
        }

        while ($number_of_digits - 1 > 0) {
            $tens .= "0";
            $number_of_digits--;
        }
        return $tens;
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->expectsJson()) {
            return response()->json(
                [
                    'status' => false,
                    'message' => 'Unauthenticated',
                ],
                401
            );
        }

        return redirect()->guest(route('admin.login'));
    }
}
?>
