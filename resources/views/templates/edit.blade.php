@extends('layouts.app')
@section('title', __('ui.trade_templates.title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@php
    $fontOptions = [
        'dejavu_sans' => __('ui.trade_templates.font_dejavu_sans'),
        'arial' => 'Arial',
        'inter' => 'Inter',
        'roboto' => 'Roboto',
        'noto_sans' => 'Noto Sans',
        'be_vietnam_pro' => 'Be Vietnam Pro',
        'open_sans' => 'Open Sans',
        'source_sans_3' => 'Source Sans 3',
        'google_sans_flex' => __('ui.trade_templates.font_google_sans_flex'),
    ];
    $defaultWidths = ['product'=>18,'category'=>12,'warranty'=>10,'serial'=>18,'unit'=>8,'quantity'=>7,'unit_price'=>12,'total'=>15];
    $infoRows = [
        'show_partner' => __('ui.trade_templates.info_partner'),
        'show_payment' => __('ui.trade_templates.info_payment'),
        'show_phone' => __('ui.trade_templates.info_phone'),
        'show_due_date' => __('ui.trade_templates.info_due_date'),
        'show_address' => __('ui.trade_templates.info_address'),
        'show_reference' => __('ui.trade_templates.info_reference'),
        'show_tax_code' => __('ui.trade_templates.info_tax_code'),
    ];
    $productColumns = [
        'product' => __('ui.trade_templates.col_product'),
        'category' => __('ui.trade_templates.col_category'),
        'warranty' => __('ui.trade_templates.col_warranty'),
        'serial' => __('ui.trade_templates.col_serial'),
        'unit' => __('ui.trade_templates.col_unit'),
        'quantity' => __('ui.trade_templates.col_quantity'),
        'unit_price' => __('ui.trade_templates.col_unit_price'),
        'total' => __('ui.trade_templates.col_total'),
    ];
@endphp
@section('content')
<x-v2.page :title="__('ui.trade_templates.heading')" :description="__('ui.trade_templates.subtitle')" class="graphite-templates">
    <x-slot:actions>
    <x-v2.action-group class="actions">
        <a class="button" href="{{ route('warranty-templates.edit') }}">{{ __('ui.trade_templates.warranty_templates') }}</a>
        <form method="POST" action="{{ route('templates.reset') }}" onsubmit="return confirm(@js(__('ui.trade_templates.reset_confirm')))">
            @csrf @method('DELETE')
            <button type="submit">{{ __('ui.trade_templates.restore_default') }}</button>
        </form>
    </x-v2.action-group>
    </x-slot:actions>

<form method="POST" enctype="multipart/form-data" action="{{ route('templates.update') }}" class="template-editor" id="template-form">
    @csrf @method('PUT')
    <section class="panel form-grid template-controls">
        <h2 class="full">{{ __('ui.trade_templates.layout') }}</h2>
        <label>{{ __('ui.trade_templates.template_style') }}
            <select name="print_template">
                <option value="1" @selected(($settings['print_template']??'2')==='1')>{{ __('ui.trade_templates.style_minimal') }}</option>
                <option value="2" @selected(($settings['print_template']??'2')==='2')>{{ __('ui.trade_templates.style_a4_frame') }}</option>
            </select>
        </label>
        <label>{{ __('ui.trade_templates.preview_type') }}
            <select id="preview-type">
                <option value="sale">{{ __('ui.trade_templates.preview_sale') }}</option>
                <option value="purchase">{{ __('ui.trade_templates.preview_purchase') }}</option>
                <option value="quotation">{{ __('ui.trade_templates.preview_quotation') }}</option>
            </select>
        </label>
        <label>{{ __('ui.trade_templates.logo_width') }}<input type="number" name="logo_width" min="30" max="300" value="{{ $settings['logo_width']??100 }}"></label>
        <label>{{ __('ui.trade_templates.logo_height') }}<input type="number" name="logo_height" min="20" max="200" value="{{ $settings['logo_height']??80 }}"></label>
        <label class="full">{{ __('ui.trade_templates.change_logo') }}<input type="file" name="store_logo" accept="image/png,image/jpeg,image/webp"></label>
        <label>{{ __('ui.trade_templates.page_margin') }}<input type="number" name="print_margin" min="5" max="20" value="{{ $settings['print_margin']??8 }}"></label>
        <label>{{ __('ui.trade_templates.body_font_size') }}<input type="number" step="0.5" name="print_font_size" min="8" max="14" value="{{ $settings['print_font_size']??10.5 }}"></label>
        <label>{{ __('ui.trade_templates.font') }}
            <select name="print_font_family">
                @foreach($fontOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($settings['print_font_family']??'dejavu_sans')===$value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <h2 class="full">{{ __('ui.trade_templates.title_header') }}</h2>
        <label>{{ __('ui.trade_templates.title_purchase') }}<input name="title_purchase" value="{{ $settings['title_purchase']??__('ui.trade_templates.default_title_purchase') }}"></label>
        <label>{{ __('ui.trade_templates.title_sale') }}<input name="title_sale" value="{{ $settings['title_sale']??__('ui.trade_templates.default_title_sale') }}"></label>
        <label>{{ __('ui.trade_templates.title_quotation') }}<input name="title_quotation" value="{{ $settings['title_quotation']??__('ui.trade_templates.default_title_quotation') }}"></label>
        <label>{{ __('ui.trade_templates.title_align') }}
            <select name="title_align">
                <option value="left" @selected(($settings['title_align']??'center')==='left')>{{ __('ui.trade_templates.align_left') }}</option>
                <option value="center" @selected(($settings['title_align']??'center')==='center')>{{ __('ui.trade_templates.align_center') }}</option>
                <option value="right" @selected(($settings['title_align']??'center')==='right')>{{ __('ui.trade_templates.align_right') }}</option>
            </select>
        </label>
        <label>{{ __('ui.trade_templates.title_font_size') }}<input type="number" name="title_font_size" min="14" max="32" value="{{ $settings['title_font_size']??20 }}"></label>
        <label class="check"><input type="checkbox" name="title_bold" value="1" @checked(($settings['title_bold']??'1')==='1')> {{ __('ui.trade_templates.bold') }}</label>
        <label class="check"><input type="checkbox" name="title_italic" value="1" @checked(($settings['title_italic']??'0')==='1')> {{ __('ui.trade_templates.italic') }}</label>
        <div class="full">
            <strong>{{ __('ui.trade_templates.header') }}</strong>
            <div class="format-toolbar" data-editor="header-editor">
                <button type="button" data-command="bold"><b>B</b></button>
                <button type="button" data-command="italic"><i>I</i></button>
                <button type="button" data-size="2">{{ __('ui.trade_templates.size_small') }}</button>
                <button type="button" data-size="3">{{ __('ui.trade_templates.size_medium') }}</button>
                <button type="button" data-size="5">{{ __('ui.trade_templates.size_large') }}</button>
            </div>
            <div id="header-editor" class="rich-editor" contenteditable="true">{!! app(\App\Services\PrintRichTextSanitizer::class)->sanitize($settings['print_header_html'] ?? __('ui.trade_templates.default_header_html')) !!}</div>
            <textarea name="print_header_html" id="header-html" hidden></textarea>
        </div>

        <h2 class="full">{{ __('ui.trade_templates.info_rows') }}</h2>
        @foreach($infoRows as $key=>$label)
            <label class="check"><input type="checkbox" name="{{ $key }}" value="1" @checked(($settings[$key]??($key==='show_reference'||$key==='show_tax_code'?'0':'1'))==='1')> {{ $label }}</label>
        @endforeach
        <label>{{ __('ui.trade_templates.meta_left_width') }}<input type="number" name="meta_left_width" min="25" max="75" value="{{ $settings['meta_left_width']??50 }}"></label>
        <label>{{ __('ui.trade_templates.meta_right_width') }}<input type="number" name="meta_right_width" min="25" max="75" value="{{ $settings['meta_right_width']??50 }}"></label>

        <h2 class="full">{{ __('ui.trade_templates.product_columns') }}</h2>
        @foreach($productColumns as $key=>$label)
            <div class="column-option full">
                <label class="check"><input type="checkbox" name="show_col_{{ $key }}" value="1" @checked(($settings['show_col_'.$key]??'1')==='1') @disabled(in_array($key,['product','category','total']))> {{ $label }}</label>
                @if(in_array($key,['product','category','total']))<input type="hidden" name="show_col_{{ $key }}" value="1">@endif
                <input type="number" name="col_width_{{ $key }}" min="5" max="50" value="{{ $settings['col_width_'.$key]??$defaultWidths[$key] }}">
            </div>
        @endforeach

        <h2 class="full">{{ __('ui.trade_templates.footer_section') }}</h2>
        <label class="check"><input type="checkbox" name="show_amount_words" value="1" @checked(($settings['show_amount_words']??'1')==='1')> {{ __('ui.trade_templates.show_amount_words') }}</label>
        <label class="check"><input type="checkbox" name="show_notes" value="1" @checked(($settings['show_notes']??'1')==='1')> {{ __('ui.trade_templates.show_notes') }}</label>
        <label class="check"><input type="checkbox" name="show_additional_content" value="1" @checked(($settings['show_additional_content']??'0')==='1')> {{ __('ui.trade_templates.show_additional_content') }}</label>
        <label class="check"><input type="checkbox" name="show_signatures" value="1" @checked(($settings['show_signatures']??'1')==='1')> {{ __('ui.trade_templates.show_signatures') }}</label>
        <div class="full">
            <strong>{{ __('ui.trade_templates.additional_content') }}</strong>
            <p class="muted">{{ __('ui.trade_templates.additional_content_hint') }}</p>
            <div class="format-toolbar" data-editor="additional-content-editor">
                <button type="button" data-command="bold"><b>B</b></button>
                <button type="button" data-command="italic"><i>I</i></button>
                <button type="button" data-command="underline"><u>U</u></button>
                <button type="button" data-command="insertUnorderedList">• {{ __('ui.trade_templates.list') }}</button>
                <button type="button" data-command="insertOrderedList">1. {{ __('ui.trade_templates.list') }}</button>
            </div>
            <div id="additional-content-editor" class="rich-editor" contenteditable="true">{!! app(\App\Services\PrintRichTextSanitizer::class)->sanitize($settings['print_additional_content_html'] ?? '') !!}</div>
            <textarea name="print_additional_content_html" id="additional-content-html" hidden></textarea>
        </div>
        <label>{{ __('ui.trade_templates.creator_label') }}<input name="creator_label" value="{{ $settings['creator_label']??__('ui.trade_templates.default_creator_label') }}"></label>
        <label>{{ __('ui.trade_templates.receiver_label') }}<input name="receiver_label" value="{{ $settings['receiver_label']??__('ui.trade_templates.default_receiver_label') }}"></label>
        <label class="full">{{ __('ui.trade_templates.footer') }}<textarea name="store_footer" rows="3">{{ $settings['store_footer']??'' }}</textarea></label>
        <div class="full"><button type="submit" class="primary">{{ __('ui.trade_templates.save') }}</button></div>
    </section>

    <section class="panel preview-panel">
        <h2>{{ __('ui.trade_templates.preview_heading') }}</h2>
        <div id="template-preview" class="print-preview-sheet">
            <table class="print-preview-store"><tr><td class="logo"><img id="preview-logo" src="{{ asset($settings['store_logo']??'images/store-logo.png') }}" alt="Logo"></td><td id="header-preview"></td></tr></table>
            <h2 id="preview-title"></h2>
            <div class="print-preview-code">{!! __('ui.trade_templates.preview_code_html') !!}</div>
            <table class="print-preview-meta"><tr><td>{!! __('ui.trade_templates.preview_meta_left_html') !!}</td><td>{!! __('ui.trade_templates.preview_meta_right_html') !!}</td></tr></table>
            <table class="print-preview-items"><colgroup id="preview-colgroup"></colgroup><thead><tr id="preview-columns"></tr></thead><tbody><tr id="preview-values"></tr></tbody></table>
            <table class="print-preview-summary"><colgroup id="preview-summary-colgroup"></colgroup><tbody id="preview-summary-body"></tbody></table>
            <p id="preview-note"><strong>{{ __('ui.trade_templates.note_label') }}</strong> {{ __('ui.trade_templates.preview_note') }}</p>
            <div id="preview-additional-content" class="print-additional-content"></div>
            <table id="preview-signatures" class="print-preview-signatures"><colgroup><col style="width:50%"><col style="width:50%"></colgroup><tr><td><strong id="preview-creator-label">{{ __('ui.trade_templates.default_creator_label') }}</strong></td><td><strong id="preview-receiver-label">{{ __('ui.trade_templates.default_receiver_label') }}</strong></td></tr><tr><td>Administrator</td><td></td></tr></table>
            <div id="preview-footer" class="print-preview-footer"></div>
        </div>
    </section>
</form>
</x-v2.page>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('template-form');
    const editor = document.getElementById('header-editor');
    const input = document.getElementById('header-html');
    const additionalEditor = document.getElementById('additional-content-editor');
    const additionalInput = document.getElementById('additional-content-html');
    const sheet = document.getElementById('template-preview');
    const i18n = @json(__('ui.trade_templates.js'));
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
    const labels = i18n.labels;
    const values = i18n.values;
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
        input.value = editor.innerHTML;
        additionalInput.value = additionalEditor.innerHTML;
        document.getElementById('header-preview').innerHTML = sanitizePreviewHtml(editor.innerHTML);
        sheet.classList.toggle('bordered', form.print_template.value === '2');
        sheet.style.fontSize = form.print_font_size.value + 'px';
        sheet.style.fontFamily = fontFamilies[form.print_font_family.value] || fontFamilies.dejavu_sans;
        const type = document.getElementById('preview-type').value;
        const title = form[type === 'sale' ? 'title_sale' : type === 'purchase' ? 'title_purchase' : 'title_quotation'];
        const titleEl = document.getElementById('preview-title');
        titleEl.textContent = title.value;
        titleEl.style.textAlign = form.title_align.value;
        titleEl.style.fontSize = form.title_font_size.value + 'px';
        titleEl.style.fontWeight = form.title_bold.checked ? '700' : '400';
        titleEl.style.fontStyle = form.title_italic.checked ? 'italic' : 'normal';
        document.getElementById('preview-logo').style.width = form.logo_width.value + 'px';
        document.getElementById('preview-logo').style.maxHeight = form.logo_height.value + 'px';
        let cols = [], heads = '', cells = '', colgroup = '';
        Object.keys(labels).forEach(key => {
            const box = form.querySelector(`[name="show_col_${key}"]`);
            const enabled = ['product','category','total'].includes(key) || (box && box.checked);
            if (key === 'serial' && type === 'quotation') return;
            if (enabled) {
                cols.push(key);
                const width = form.querySelector(`[name="col_width_${key}"]`).value;
                colgroup += `<col style="width:${width}%">`;
                heads += `<th>${labels[key]}</th>`;
                cells += `<td>${values[key]}</td>`;
            }
        });
        document.getElementById('preview-colgroup').innerHTML = colgroup;
        document.getElementById('preview-summary-colgroup').innerHTML = colgroup;
        document.getElementById('preview-columns').innerHTML = heads;
        document.getElementById('preview-values').innerHTML = cells;
        const span = Math.max(1, cols.length - 1);
        const words = form.show_amount_words.checked ? `<tr class="words"><td colspan="${cols.length}"><strong>${i18n.amount_words_label}</strong> ${i18n.amount_words_value}</td></tr>` : '';
        document.getElementById('preview-summary-body').innerHTML = `<tr><td colspan="${span}">${i18n.subtotal_label}</td><td>3.000.000d</td></tr><tr><td colspan="${span}">GTGT 8%:</td><td>240.000d</td></tr><tr><td colspan="${span}">${i18n.total_after_vat_label}</td><td>3.240.000d</td></tr>${words}`;
        document.getElementById('preview-note').hidden = !form.show_notes.checked;
        const additionalPreview = document.getElementById('preview-additional-content');
        additionalPreview.hidden = !form.show_additional_content.checked;
        additionalPreview.innerHTML = sanitizePreviewHtml(additionalEditor.innerHTML);
        document.getElementById('preview-signatures').hidden = !form.show_signatures.checked;
        document.getElementById('preview-creator-label').textContent = form.creator_label.value;
        document.getElementById('preview-receiver-label').textContent = form.receiver_label.value;
        document.getElementById('preview-footer').textContent = form.store_footer.value;
    }
    document.querySelectorAll('.format-toolbar button').forEach(button => button.onmousedown = event => {
        event.preventDefault();
        const target = document.getElementById(button.closest('.format-toolbar').dataset.editor);
        target.focus();
        if (button.dataset.command) document.execCommand(button.dataset.command, false);
        if (button.dataset.size) document.execCommand('fontSize', false, button.dataset.size);
        refresh();
    });
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    form.addEventListener('submit', refresh);
    refresh();
})();
</script>
@endpush
