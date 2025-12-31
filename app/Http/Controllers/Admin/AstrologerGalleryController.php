<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\City;
use App\Models\Skill;
use App\Models\State;
use App\Models\Language;
use App\Models\Qualification;
use App\Models\Income;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;
use App\Models\Astrologer;
use Illuminate\Support\Carbon;
use App\Models\Interviewer;
use App\Models\InterviewerAssign;
use App\Models\AstrologerGallery;
class AstrologerController extends Controller
{
    public function astrologerEdit(Request $request)
    {
        $astrologer_id = base64_decode($request->id);

        if ($request->isMethod('get')) {
            $astrologer = DB::table('astrologers')
                ->where('id', $astrologer_id)
                ->first();

            $astrologerGallery = DB::table('astrologer_gallery')
                ->where('astrologer_id', $astrologer_id)
                ->get();

            return view('admin.astrologer.astrologer_gallery', compact('astrologer', 'astrologerGallery'));
        }

        $rules = [
            // 'image' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ]);
        }
        $allowedextension = ['jpg', 'jpeg', 'png', 'svg', 'JPG', 'JPEG'];
        if ($request->hasFile('image') && $request->file('image') != "") {
            $filePath = public_path('/uploads/astrologer_gallery/');
            $files = $request->file('image');
            foreach ($files as $file) {
                $extension = $file->getClientOriginalExtension();

                $check = in_array($extension, $allowedextension);

                if (!$check) {
                    return response()->json([
                        'success' => false,
                        'errors' => ['image' => 'Only jpg,jpeg,png,svg are allowed !'],
                        'error_type' => 'validation',
                    ]);
                }
            }
            foreach ($files as $file) {
                $image = $file;
                $date = date('YmdHis');
                $no = str_shuffle('123456789023456789034567890456789905678906789078908909000987654321987654321876543217654321654321543214321321211');
                $random_no = substr($no, 0, 2);
                $final_image_name = $date . $random_no . '.' . $image->getClientOriginalExtension();
                $destination_path = public_path('/uploads/astrologer_gallery/');
                if (!File::exists($destination_path)) {
                    File::makeDirectory($destination_path, 0777, true, true);
                }
                //   $img = Image::make($image->getRealPath());
                //   $img->resize('500', '500', function ($constraint) {
                //       // $constraint->aspectRatio();
                //       // $constraint->upsize();
                //   })->save($destination_path . $final_image_name);
                $image->move($destination_path, $final_image_name);

                DB::table('astrologer_gallery')->insert([
                    'astrologer_id' => $astrologer_id,
                    'image' => $final_image_name,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                // $image->move($destination_path, $final_image_name);
            }

            DB::commit();
        }

        return response()->json([
            'success' => true,
            'custom' => 'yes',
            'errors' => [],
        ]);
    }

    public function astrologerRemove(Request $request)
    {
        $id = base64_decode($request->input('id'));
        DB::beginTransaction();
        try {
            $path = public_path('uploads/astrologer_gallery');

            $item = DB::table('astrologer_gallery')
                ->where('id', $id)
                ->first();

            if ($item != null) {
                if (File::exists($path . $item->image)) {
                    File::delete($path . $item->image);
                }
            }

            DB::table('astrologer_gallery')
                ->where('id', $id)
                ->delete();

            DB::commit();
            // Do something when it fails
            return response()->json([
                'fail' => false,
                'message' => 'File removed!',
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            // something went wrong
            return $e;
        }
    }
}
