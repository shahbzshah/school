<?php

namespace App\Http\Controllers\api\v2\Language;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\SmLanguage;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function allList(Request $request)
    {
        $smLanguages = SmLanguage::orderBy('id', 'ASC')->get();
        $rtlMap = Language::whereIn('id', $smLanguages->pluck('lang_id')->filter()->unique()->all())
            ->pluck('rtl', 'id')->all();

        $languages = $smLanguages->map(function ($language) use ($request, $rtlMap): array {
                $active = $request->user() ? ($request->user()->language === $language->language_universal) : (bool) ($language->active_status);
                $rtl = false;
                if ($active) {
                    $rtl = (bool) ($rtlMap[$language->lang_id] ?? false);
                }

                return [
                    'id' => $language->id,
                    'locale' => $active ? 'active' : $language->language_universal,
                    'default_locale' => $language->language_universal,
                    'lang_name' => $language->native,
                    'rtl' => $rtl,
                    'active_status' => $active,
                ];
            });

        $data = [];
        $activeLanguage = $languages->where('active_status', 1)->first();

        $langName = $activeLanguage ? $activeLanguage['default_locale'] : 'en';
        $en = __('mobile_app', [], 'en');
        $active = $en;
        if ($langName !== 'en') {
            $active = __('mobile_app', [], $langName);

            if (count($en) !== count($active)) {
                $active = array_merge($en, $active);
            }
        }

        $data['lang_list'] = $languages;
        $data['lang'] = $active;

        return response()->json($data);
    }

    public function myLanguages(Request $request)
    {
        $this->validate($request, [
            'lang_id' => 'required',
        ]);

        $languageId = SmLanguage::where('school_id', auth()->user()->school_id)->find($request->lang_id);
        $user = auth()->user();
        if ($languageId) {
            $user->language = $languageId->language_universal;
            $user->save();
        }

        $smLanguages = SmLanguage::where('school_id', auth()->user()->school_id)->get();
        $rtlMap = Language::whereIn('id', $smLanguages->pluck('lang_id')->filter()->unique()->all())
            ->pluck('rtl', 'id')->all();

        $languages = $smLanguages->map(function ($language) use ($user, $rtlMap): array {
                $active = $user->language === $language->language_universal;
                $rtl = false;
                if ($active) {
                    $rtl = (bool) ($rtlMap[$language->lang_id] ?? false);
                }

                return [
                    'id' => $language->id,
                    'locale' => $active ? 'active' : $language->language_universal,
                    'default_locale' => $language->language_universal,
                    'lang_name' => $language->native,
                    'rtl' => $rtl,
                    'active_status' => $active,
                ];
            });

        $data = [];
        $activeLanguage = $languages->where('active_status', 1)->first();

        $langName = $activeLanguage ? $activeLanguage['default_locale'] : 'en';
        $en = __('mobile_app', [], 'en');
        $active = $en;
        if ($langName !== 'en') {
            $active = __('mobile_app', [], $langName);

            if (count($en) !== count($active)) {
                $active = array_merge($en, $active);
            }
        }

        $data['lang_list'] = $languages;
        $data['lang'] = $active;

        return response()->json($data);
    }
}
