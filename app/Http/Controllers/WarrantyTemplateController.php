<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\PrintRichTextSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WarrantyTemplateController extends Controller
{
    private const KEYS = [
        'title_warranty_intake',
        'title_warranty_return',
        'title_warranty_rejection',
        'title_service_rejection',
        'warranty_intake_note',
        'warranty_return_note',
        'warranty_rejection_note',
        'show_warranty_additional_content',
        'warranty_additional_content_html',
        'warranty_print_font_family',
    ];

    public function edit(): View
    {
        return view('warranty-templates.edit', ['settings' => DB::table('settings')->pluck('value', 'key')]);
    }

    public function update(Request $request, PrintRichTextSanitizer $richText): RedirectResponse
    {
        $data = $request->validate([
            'title_warranty_intake' => ['required', 'string', 'max:150'],
            'title_warranty_return' => ['required', 'string', 'max:150'],
            'title_warranty_rejection' => ['required', 'string', 'max:150'],
            'title_service_rejection' => ['required', 'string', 'max:150'],
            'warranty_intake_note' => ['nullable', 'string', 'max:2000'],
            'warranty_return_note' => ['nullable', 'string', 'max:2000'],
            'warranty_rejection_note' => ['nullable', 'string', 'max:2000'],
            'show_warranty_additional_content' => ['nullable', 'boolean'],
            'warranty_additional_content_html' => ['nullable', 'string', 'max:10000'],
            'warranty_print_font_family' => ['required', 'in:dejavu_sans,arial,inter,roboto,noto_sans,be_vietnam_pro,open_sans,source_sans_3,google_sans_flex'],
        ]);
        $data['show_warranty_additional_content'] = (string) (int) $request->boolean('show_warranty_additional_content');
        $data['warranty_additional_content_html'] = $richText->sanitize($data['warranty_additional_content_html'] ?? '');
        $before = DB::table('settings')->whereIn('key', array_keys($data))->pluck('value', 'key')->all();
        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now(), 'created_at' => now()]);
        }
        ActivityLogger::record('warranty_template.updated', 'warranty_template', $before, $data);

        return back()->with('success', __('ui.warranty_cases.template_saved'));
    }

    public function reset(): RedirectResponse
    {
        $before = DB::table('settings')->whereIn('key', self::KEYS)->pluck('value', 'key')->all();
        DB::table('settings')->whereIn('key', self::KEYS)->delete();
        ActivityLogger::record('warranty_template.reset', 'warranty_template', $before, null);

        return back()->with('success', __('ui.warranty_cases.template_reset'));
    }
}
