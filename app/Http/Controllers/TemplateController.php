<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\FileSecurity;
use App\Services\PrintRichTextSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TemplateController extends Controller
{
    private const BOOLEAN_KEYS = [
        'show_amount_words', 'show_notes', 'show_additional_content', 'show_signatures', 'title_bold', 'title_italic',
        'show_partner', 'show_payment', 'show_phone', 'show_due_date', 'show_address', 'show_reference', 'show_tax_code',
        'show_col_product', 'show_col_category', 'show_col_warranty', 'show_col_serial', 'show_col_unit', 'show_col_quantity', 'show_col_unit_price', 'show_col_total',
    ];

    public function edit(): View
    {
        return view('templates.edit', ['settings' => DB::table('settings')->pluck('value', 'key')]);
    }

    public function update(Request $request, FileSecurity $security, PrintRichTextSanitizer $richText): RedirectResponse
    {
        $data = $request->validate([
            'print_template' => ['required', 'in:1,2'], 'print_header_html' => ['nullable', 'string', 'max:5000'],
            'print_additional_content_html' => ['nullable', 'string', 'max:10000'],
            'store_footer' => ['nullable', 'string', 'max:1000'], 'logo_width' => ['required', 'integer', 'min:30', 'max:300'],
            'logo_height' => ['required', 'integer', 'min:20', 'max:200'], 'print_margin' => ['required', 'integer', 'min:5', 'max:20'],
            'print_font_size' => ['required', 'numeric', 'min:8', 'max:14'], 'creator_label' => ['required', 'string', 'max:100'],
            'print_font_family' => ['required', 'in:dejavu_sans,arial,inter,roboto,noto_sans,be_vietnam_pro,open_sans,source_sans_3,google_sans_flex'],
            'receiver_label' => ['required', 'string', 'max:100'], 'store_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'title_purchase' => ['required', 'string', 'max:100'], 'title_sale' => ['required', 'string', 'max:100'], 'title_quotation' => ['required', 'string', 'max:100'],
            'title_align' => ['required', 'in:left,center,right'], 'title_font_size' => ['required', 'integer', 'min:14', 'max:32'],
            'meta_left_width' => ['required', 'integer', 'min:25', 'max:75'], 'meta_right_width' => ['required', 'integer', 'min:25', 'max:75'],
            'col_width_product' => ['required', 'integer', 'min:5', 'max:50'], 'col_width_category' => ['required', 'integer', 'min:5', 'max:40'], 'col_width_warranty' => ['required', 'integer', 'min:5', 'max:40'],
            'col_width_serial' => ['required', 'integer', 'min:5', 'max:50'], 'col_width_unit' => ['required', 'integer', 'min:5', 'max:30'],
            'col_width_quantity' => ['required', 'integer', 'min:5', 'max:30'], 'col_width_unit_price' => ['required', 'integer', 'min:5', 'max:30'],
            'col_width_total' => ['required', 'integer', 'min:5', 'max:30'],
        ] + collect(self::BOOLEAN_KEYS)->mapWithKeys(fn ($key) => [$key => ['nullable', 'boolean']])->all());

        unset($data['store_logo']);
        if ($request->hasFile('store_logo')) {
            $file = $request->file('store_logo');
            $name = 'store-logo-custom.' . $security->image($file, 'store_logo');
            $file->move(public_path('images'), $name);
            $data['store_logo'] = 'images/' . $name;
        }

        foreach (self::BOOLEAN_KEYS as $key) {
            $data[$key] = (string) (int) $request->boolean($key);
        }

        if ((int) $data['meta_left_width'] + (int) $data['meta_right_width'] !== 100) {
            return back()->withInput()->withErrors(['meta_left_width' => __('ui.templates.meta_width_total')]);
        }
        if ($data['show_col_total'] !== '1' || $data['show_col_product'] !== '1') {
            return back()->withInput()->withErrors(['columns' => __('ui.templates.required_columns')]);
        }

        $data['print_header_html'] = $richText->sanitize($data['print_header_html'] ?? '');
        $data['print_additional_content_html'] = $richText->sanitize($data['print_additional_content_html'] ?? '');
        $before = DB::table('settings')->whereIn('key', array_keys($data))->pluck('value', 'key')->all();
        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now(), 'created_at' => now()]);
        }
        ActivityLogger::record('template.updated', 'document_template', $before, $data);

        return back()->with('success', __('ui.templates.saved'));
    }

    public function reset(): RedirectResponse
    {
        $keys = array_merge(self::BOOLEAN_KEYS, [
            'print_template', 'print_header_html', 'show_additional_content', 'print_additional_content_html', 'logo_width', 'logo_height', 'print_margin', 'print_font_size', 'print_font_family',
            'creator_label', 'receiver_label', 'store_logo', 'store_footer', 'title_purchase', 'title_sale', 'title_quotation',
            'title_align', 'title_font_size', 'meta_left_width', 'meta_right_width', 'col_width_product', 'col_width_category',
            'col_width_warranty', 'col_width_serial', 'col_width_unit', 'col_width_quantity', 'col_width_unit_price', 'col_width_total',
        ]);
        $before = DB::table('settings')->whereIn('key', $keys)->pluck('value', 'key')->all();
        DB::table('settings')->whereIn('key', $keys)->delete();
        ActivityLogger::record('template.reset', 'document_template', $before, null);

        return back()->with('success', __('ui.templates.reset'));
    }
}
