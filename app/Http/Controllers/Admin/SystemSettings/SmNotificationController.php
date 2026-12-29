<?php

namespace App\Http\Controllers\Admin\SystemSettings;

use App\Http\Controllers\Controller;
use App\Models\SmNotification;
use App\Models\SmNotificationSetting;
use Brian2694\Toastr\Facades\Toastr;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class SmNotificationController extends Controller
{
    public function index()
    {
        /*
        try {
        */
        $notificationSettings = SmNotificationSetting::where('school_id', auth()->user()->school_id)->get();
        if (count($notificationSettings) === 0) {
            $olds = SmNotificationSetting::where('school_id', 1)->get();
            foreach ($olds as $old) {
                $new = new SmNotificationSetting();
                $new->event = $old->event;
                $new->destination = $old->destination;
                $new->recipient = $old->recipient;
                $new->subject = $old->subject;
                $new->template = $old->template;
                $new->school_id = auth()->user()->school_id;
                $new->shortcode = $old->shortcode;
                $new->save();
            }
        }

        return view('backEnd.notification_setting.notification_setting', ['notificationSettings' => $notificationSettings]);
        /*
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function notificationEventModal($id, $key)
    {
        /*
        try {
        */
        $eventModal = SmNotificationSetting::find($id);
        $data = [];
        $data['id'] = $id;
        $data['key'] = $key;
        $data['shortcode'] = $eventModal->shortcode[$key];
        $data['subject'] = $eventModal->subject[$key];
        $data['emailBody'] = $eventModal->template[$key]['Email'];
        $data['smsBody'] = $eventModal->template[$key]['SMS'];
        $data['appBody'] = $eventModal->template[$key]['App'];
        $data['webBody'] = $eventModal->template[$key]['Web'];

        return view('backEnd.notification_setting.notification_setting_modal', $data);
        /*
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function notificationSettingsUpdate(Request $request)
    {
        /*
        try {
        */
        $id = $request->id;
        $settings = SmNotificationSetting::where('id', $id)
            ->where('school_id', auth()->user()->school_id)
            ->firstOrFail();

        if ($request->type === 'destination') {
            $destinations = $settings->destination;
            if (array_key_exists($request->destination, $destinations)) {
                $destinations[$request->destination] = (int) $request->status;
            }
            $settings->destination = $destinations;
            $settings->save();
        }

        if ($request->type === 'recipient-status') {
            $recipients = $settings->recipient;
            if (array_key_exists($request->recipient, $recipients)) {
                $recipients[$request->recipient] = (int) $request->status;
            }
            $settings->recipient = $recipients;
            $settings->save();
        }

        if ($request->type === 'recipient') {
            $subjects = $settings->subject;
            if (array_key_exists($request->key, $subjects)) {
                $subjects[$request->key] = $request->subject;
            }

            $templates = $settings->template;
            if (array_key_exists($request->key, $templates)) {
                $templates[$request->key]['Email'] = $request->email_body;
                $templates[$request->key]['SMS'] = $request->sms_body;
                $templates[$request->key]['Web'] = $request->web_body;
                $templates[$request->key]['App'] = $request->app_body;
            }
            $settings->subject = $subjects;
            $settings->template = $templates;
            $settings->save();
        }

        return response()->json();
        /*
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function insertdata(): void
    {
        $datas = SmNotificationSetting::all();
        foreach ($datas as $data) {
            $data->delete();
        }

    }

    public function viewSingleNotification($id)
    {
        try {

            $notification = SmNotification::find($id);
            $notification->is_read = 1;
            $notification->save();

            return redirect()->back();
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }

    public function viewAllNotification($id)
    {
        try {
            $user = Auth()->user();
            if (Auth()->user()->role_id !== 1) {

                if ($user->role_id === 2) {
                    SmNotification::where('user_id', Auth::user()->id)->where('role_id', 2)->update(['is_read' => 1]);
                    Toastr::success('Operation successful', 'Success');
                } elseif ($user->role_id === 3) {
                    SmNotification::where('user_id', Auth::user()->id)->where('role_id', '!=', 2)->update(['is_read' => 1]);
                    Toastr::success('Operation successful', 'Success');
                } else {
                    SmNotification::where('user_id', $user->id)->where('role_id', '!=', 2)->where('role_id', '!=', 3)->update(['is_read' => 1]);
                    Toastr::success('Operation successful', 'Success');
                }
            } else {
                SmNotification::where('user_id', $user->id)->where('role_id', 1)->update(['is_read' => 1]);
                Toastr::success('Operation successful', 'Success');
            }

            SmNotification::clearUnreadCache($user->id, $user->role_id);

            return redirect()->back();
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }

    public function udpateNotification($id)
    {
        try {
            $notification = SmNotification::find($id);
            $notification->is_read = 1;
            $notification->save();
            $url = @$notification->url ? url($notification->url) : url('view/single/notification/'.$notification->id);

            return redirect(url($url));
        } catch (Throwable $throwable) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }

    public function viewNotice($id)
    {
        Toastr::error('Operation Failed', 'Failed');

        return redirect()->back();
    }

    public function allNotification()
    {
        try {
            $notifications = SmNotification::where('role_id', auth()->user()->role_id)
                ->where('user_id', auth()->user()->id)
                ->where('is_read', 0)
                ->where('active_status', 1)
                ->paginate(10);

            return view('backEnd.notification_list.notification_list', ['notifications' => $notifications]);
        } catch (Throwable $throwable) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }
}
