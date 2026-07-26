@extends('layouts.app')
@section('title', __('ui.warranty_templates.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@php
    $fontOptions = [
        'dejavu_sans' => __('ui.warranty_templates.font_dejavu_sans'),
        'arial' => 'Arial',
        'inter' => 'Inter',
        'roboto' => 'Roboto',
        'noto_sans' => 'Noto Sans',
        'be_vietnam_pro' => 'Be Vietnam Pro',
        'open_sans' => 'Open Sans',
        'source_sans_3' => 'Source Sans 3',
        'google_sans_flex' => __('ui.warranty_templates.font_google_sans_flex'),
    ];
@endphp
@section('content')
<div class="graphite-module graphite-operations-v2 graphite-warranty-templates">
<div class="topbar">
    <div>
        <h1>{{ __('ui.warranty_templates.heading') }}</h1>
        <p class="muted">{{ __('ui.warranty_templates.subtitle') }}</p>
    </div>
    <div class="actions">
        <a class="button" href="{{ route('templates.edit') }}">{{ __('ui.warranty_templates.trade_templates') }}</a>
        <form method="POST" action="{{ route('warranty-templates.reset') }}" onsubmit="return confirm(@js(__('ui.warranty_templates.reset_confirm')))">
            @csrf @method('DELETE')
            <button>{{ __('ui.warranty_templates.restore_default') }}</button>
        </form>
    </div>
</div>

<form method="POST" action="{{ route('warranty-templates.update') }}" class="template-editor" id="warranty-template-form">
    @csrf @method('PUT')
    <section class="panel form-grid template-controls">
        <h2 class="full">{{ __('ui.warranty_templates.title_terms') }}</h2>
        <label>
            {{ __('ui.warranty_templates.preview_type') }}
            <select id="warranty-preview-type">
                <option value="intake">{{ __('ui.warranty_templates.preview_intake') }}</option>
                <option value="return">{{ __('ui.warranty_templates.preview_return') }}</option>
                <option value="rejection">{{ __('ui.warranty_templates.preview_rejection') }}</option>
                <option value="service_rejection">{{ __('ui.warranty_templates.preview_service_rejection') }}</option>
            </select>
        </label>
        <label>
            {{ __('ui.warranty_templates.font') }}
            <select name="warranty_print_font_family">
                @foreach($fontOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($settings['warranty_print_font_family'] ?? 'dejavu_sans') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.warranty_templates.title_intake') }}<input name="title_warranty_intake" value="{{ $settings['title_warranty_intake'] ?? __('ui.warranty_print.title_intake') }}" required></label>
        <label>{{ __('ui.warranty_templates.title_return') }}<input name="title_warranty_return" value="{{ $settings['title_warranty_return'] ?? __('ui.warranty_print.title_return') }}" required></label>
        <label class="full">{{ __('ui.warranty_templates.title_rejection') }}<input name="title_warranty_rejection" value="{{ $settings['title_warranty_rejection'] ?? __('ui.warranty_print.title_rejection') }}" required></label>
        <label class="full">{{ __('ui.warranty_templates.title_service_rejection') }}<input name="title_service_rejection" value="{{ $settings['title_service_rejection'] ?? __('ui.warranty_print.title_service_rejection') }}" required></label>
        <label class="full">{{ __('ui.warranty_templates.note_intake') }}<textarea name="warranty_intake_note" rows="4">{{ $settings['warranty_intake_note'] ?? __('ui.warranty_print.note_intake') }}</textarea></label>
        <label class="full">{{ __('ui.warranty_templates.note_return') }}<textarea name="warranty_return_note" rows="4">{{ $settings['warranty_return_note'] ?? __('ui.warranty_print.note_return') }}</textarea></label>
        <label class="full">{{ __('ui.warranty_templates.note_rejection') }}<textarea name="warranty_rejection_note" rows="4">{{ $settings['warranty_rejection_note'] ?? __('ui.warranty_print.note_rejection') }}</textarea></label>
        <label class="check full"><input type="checkbox" name="show_warranty_additional_content" value="1" @checked(($settings['show_warranty_additional_content'] ?? '0') === '1')> {{ __('ui.warranty_templates.show_additional_content') }}</label>
        <div class="full">
            <strong>{{ __('ui.warranty_templates.additional_content') }}</strong>
            <p class="muted">{{ __('ui.warranty_templates.additional_content_hint') }}</p>
            <div class="format-toolbar" data-editor="warranty-additional-content-editor">
                <button type="button" data-command="bold"><b>B</b></button>
                <button type="button" data-command="italic"><i>I</i></button>
                <button type="button" data-command="underline"><u>U</u></button>
                <button type="button" data-command="insertUnorderedList">• {{ __('ui.warranty_templates.list') }}</button>
                <button type="button" data-command="insertOrderedList">1. {{ __('ui.warranty_templates.list') }}</button>
            </div>
            <div id="warranty-additional-content-editor" class="rich-editor" contenteditable="true">{!! app(\App\Services\PrintRichTextSanitizer::class)->sanitize($settings['warranty_additional_content_html'] ?? '') !!}</div>
            <textarea name="warranty_additional_content_html" id="warranty-additional-content-html" hidden></textarea>
        </div>
        <div class="full"><button class="primary">{{ __('ui.warranty_templates.save') }}</button></div>
    </section>

    <section class="panel preview-panel">
        <h2>{{ __('ui.warranty_templates.preview_heading') }}</h2>
        <div class="warranty-preview-sheet" id="warranty-preview-sheet">
            <table class="print-preview-store">
                <tr>
                    <td class="logo"><img src="{{ asset($settings['store_logo'] ?? 'images/store-logo.png') }}" alt="Logo"></td>
                    <td>
                        <strong>{{ $settings['store_name'] ?? config('inventory.store_name') }}</strong><br>
                        {{ $settings['store_address'] ?? __('ui.warranty_templates.store_address_placeholder') }}<br>
                        {{ $settings['store_phone'] ?? __('ui.warranty_templates.store_phone_placeholder') }}
                    </td>
                </tr>
            </table>
            <h2 id="warranty-preview-title"></h2>
            <table class="warranty-preview-details">
                <tr><th>{{ __('ui.warranty_print.case_code') }}</th><td>BH-20260613-0001</td><th>{{ __('ui.warranty_print.received_date') }}</th><td>13/06/2026</td></tr>
                <tr><th>{{ __('ui.warranty_print.customer') }}</th><td>Nguyen Van A</td><th>{{ __('ui.warranty_print.phone') }}</th><td>0900000000</td></tr>
                <tr><th>{{ __('ui.warranty_print.product') }}</th><td>Demo laptop - Laptop</td><th>{{ __('ui.warranty_print.serial') }}</th><td>SN-DEMO-001</td></tr>
                <tr><th>{{ __('ui.warranty_print.service_type') }}</th><td>{{ __('ui.warranty_show.service_warranty') }}</td><th>{{ __('ui.warranty_print.expected_return') }}</th><td>20/06/2026</td></tr>
                <tr><th>{{ __('ui.warranty_print.symptoms') }}</th><td colspan="3">{{ __('ui.warranty_templates.preview_symptoms') }}</td></tr>
                <tr><th>{{ __('ui.warranty_print.physical_condition') }}</th><td colspan="3">{{ __('ui.warranty_templates.preview_condition') }}</td></tr>
                <tr><th>{{ __('ui.warranty_print.accessories') }}</th><td colspan="3">{{ __('ui.warranty_templates.preview_accessories') }}</td></tr>
                <tr class="warranty-result-row" hidden><th>{{ __('ui.warranty_print.diagnosis') }}</th><td colspan="3">{{ __('ui.warranty_templates.preview_diagnosis') }}</td></tr>
                <tr class="warranty-result-row" hidden><th>{{ __('ui.warranty_print.result_or_reason') }}</th><td colspan="3">{{ __('ui.warranty_templates.preview_result') }}</td></tr>
            </table>
            <p><strong>{{ __('ui.warranty_print.note') }}:</strong><br><span id="warranty-preview-note"></span></p>
            <div id="warranty-preview-additional-content" class="print-additional-content"></div>
            <table class="print-preview-signatures">
                <tr><td><strong>{{ __('ui.warranty_print.staff_signature') }}</strong></td><td><strong>{{ __('ui.warranty_print.customer_signature') }}</strong></td></tr>
                <tr><td>Administrator</td><td>Nguyen Van A</td></tr>
            </table>
            <div class="print-preview-footer">{{ $settings['store_footer'] ?? '' }}</div>
        </div>
    </section>
</form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('warranty-template-form');
    const type = document.getElementById('warranty-preview-type');
    const sheet = document.getElementById('warranty-preview-sheet');
    const title = document.getElementById('warranty-preview-title');
    const note = document.getElementById('warranty-preview-note');
    const additionalEditor = document.getElementById('warranty-additional-content-editor');
    const additionalInput = document.getElementById('warranty-additional-content-html');
    const additionalPreview = document.getElementById('warranty-preview-additional-content');
    const fontFamilies = {
        dejavu_sans: '"DejaVu Sans", Arial, sans-serif',
        arial: 'Arial, "DejaVu Sans", sans-serif',
        inter: 'Inter, "DejaVu Sans", Arial, sans-serif',
        roboto: 'Roboto, "DejaVu Sans", Arial, sans-serif',
        noto_sans: '"Noto Sans", "DejaVu Sans", Arial, sans-serif',
        be_vietnam_pro: '"Be Vietnam Pro", "DejaVu Sans", Arial, sans-serif',
        open_sans: '"Open Sans", "DejaVu Sans", Arial, sans-serif',
        source_sans_3: '"Source Sans 3", "DejaVu Sans", Arial, sans-serif',
        google_sans_flex: '"Google Sans Flex", "Google Sans", "Noto Sans", "DejaVu Sans", Arial, sans-serif',
    };
    const sanitizePreviewHtml = html => {
        const template = document.createElement('template');
        template.innerHTML = html;
        const allowed = new Set(['P','BR','STRONG','B','EM','I','U','UL','OL','LI','SPAN']);
        const dropWithContent = new Set(['SCRIPT','STYLE','IFRAME','OBJECT','EMBED','SVG','MATH']);
        [...template.content.querySelectorAll('*')].forEach(node => {
            if (dropWithContent.has(node.tagName)) {
                node.remove();
                return;
            }
            if (!allowed.has(node.tagName)) {
                node.replaceWith(document.createTextNode(node.textContent || ''));
                return;
            }
            [...node.attributes].forEach(attribute => node.removeAttribute(attribute.name));
        });
        return template.innerHTML;
    };

    function refresh() {
        const value = type.value;
        title.textContent = form[value === 'intake' ? 'title_warranty_intake' : value === 'return' ? 'title_warranty_return' : value === 'service_rejection' ? 'title_service_rejection' : 'title_warranty_rejection'].value;
        note.textContent = form[value === 'intake' ? 'warranty_intake_note' : value === 'return' ? 'warranty_return_note' : 'warranty_rejection_note'].value;
        additionalInput.value = additionalEditor.innerHTML;
        additionalPreview.hidden = !form.show_warranty_additional_content.checked;
        additionalPreview.innerHTML = sanitizePreviewHtml(additionalEditor.innerHTML);
        sheet.style.fontFamily = fontFamilies[form.warranty_print_font_family.value] || fontFamilies.dejavu_sans;
        document.querySelectorAll('.warranty-result-row').forEach(row => row.hidden = value === 'intake');
    }

    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    document.querySelectorAll('.format-toolbar button').forEach(button => button.onmousedown = event => {
        event.preventDefault();
        const editor = document.getElementById(button.closest('.format-toolbar').dataset.editor);
        editor.focus();
        document.execCommand(button.dataset.command, false);
        refresh();
    });
    refresh();
})();
</script>
@endpush
