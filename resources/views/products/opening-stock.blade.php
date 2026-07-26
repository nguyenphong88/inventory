@extends('layouts.app')
@section('title', __('ui.products.opening.title'))
@push('styles')
<style>
    .opening-serial-entry { position: relative; }
    .opening-serial-entry .opening-serials { width: 100%; }
    .opening-serial-camera { display: none; }
    @media (max-width: 767px) {
        .opening-serial-camera {
            position: absolute;
            top: 8px;
            right: 8px;
            z-index: 1;
            display: inline-grid;
            width: 44px;
            height: 44px;
            padding: 0;
            place-items: center;
        }
        .opening-serial-camera svg { width: 22px; height: 22px; }
        .opening-serial-entry .opening-serials { padding-right: 58px; }
    }
</style>
@endpush
@section('content')
<div class="topbar">
    <h1>{{ __('ui.products.opening.title') }}</h1>
    <a class="button" href="{{ route('inventory.index') }}">{{ __('ui.products.opening.back_to_inventory') }}</a>
</div>

<section class="panel">
    <p class="muted">{{ __('ui.products.opening.intro') }}</p>
    <p class="muted">{{ __('ui.products.opening.serial_help') }}</p>
</section>

<form class="panel" method="POST" action="{{ route('products.opening-stock.store') }}" id="opening-stock-form" novalidate>
    @csrf
    <div id="opening-stock-rows"></div>
    <div class="actions opening-stock-form-actions">
        <button type="button" class="button" id="add-opening-row">{{ __('ui.products.opening.add_row') }}</button>
        <button type="submit" class="primary">{{ __('ui.products.opening.save') }}</button>
    </div>
</form>

<section class="panel mobile-table">
    <h2>{{ __('ui.products.opening.recent_title') }}</h2>
    <table>
        <thead><tr><th>{{ __('ui.products.opening.date') }}</th><th>{{ __('ui.products.fields.name') }}</th><th>{{ __('ui.products.index.category_column') }}</th><th>{{ __('ui.products.opening.warehouse') }}</th><th>{{ __('ui.products.opening.condition') }}</th><th>{{ __('ui.products.opening.quantity') }}</th><th>{{ __('ui.products.opening.created_by') }}</th></tr></thead>
        <tbody>
            @forelse($openingMovements as $movement)
                <tr>
                    <td data-label="{{ __('ui.products.opening.date') }}">{{ $movement->created_at?->format('d/m/Y H:i') }}</td>
                    <td data-label="{{ __('ui.products.fields.name') }}">{{ $movement->product?->name }}</td>
                    <td data-label="{{ __('ui.products.index.category_column') }}">{{ $movement->product?->category?->display_name ?? '-' }}</td>
                    <td data-label="{{ __('ui.products.opening.warehouse') }}">{{ $movement->warehouse?->name ?? '-' }}</td>
                    <td data-label="{{ __('ui.products.opening.condition') }}">{{ $movement->condition === 'used' ? __('ui.products.conditions.used') : __('ui.products.conditions.new') }}</td>
                    <td data-label="{{ __('ui.products.opening.quantity') }}" style="min-width:8ch;white-space:nowrap">{{ number_format((int) $movement->quantity_delta, 0, ',', '.') }}</td>
                    <td data-label="{{ __('ui.products.opening.created_by') }}">{{ $movement->user?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('ui.products.opening.no_recent') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</section>

<template id="opening-stock-template">
    <section class="document-item opening-stock-row">
        <header class="opening-stock-row-header">
            <strong>{{ __('ui.products.opening.row_title') }} <span class="opening-stock-row-number"></span></strong>
            <button type="button" class="danger-button remove-opening-row">{{ __('ui.products.opening.remove_row') }}</button>
        </header>
        <div class="form-grid opening-stock-grid">
            <label class="full">{{ __('ui.products.fields.name') }}
                <select data-name="product_id" class="opening-product" required>
                    <option value="">{{ __('ui.products.opening.choose_product') }}</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" data-sku="{{ $product->sku }}" data-category="{{ $product->category?->display_name ?? '-' }}" data-factor="{{ max(1, (int) $product->unit?->serial_factor) }}">
                            {{ $product->name }} - {{ $product->sku }}
                        </option>
                    @endforeach
                </select>
                <small class="opening-product-info">{{ __('ui.products.opening.product_help') }}</small>
            </label>
            <label>SKU<input class="opening-sku" readonly></label>
            <label>{{ __('ui.products.fields.category') }}<input class="opening-category" readonly></label>
            <label>{{ __('ui.products.opening.quantity') }}<input data-name="quantity" class="opening-quantity" type="number" min="1" max="200" value="1" required style="min-width:8ch"></label>
            @if(config('inventory.warehouses_enabled'))
                <label>{{ __('ui.products.opening.receiving_warehouse') }}
                    <select data-name="warehouse_id" required>
                        @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}{{ $warehouse->is_default ? __('ui.products.opening.default_suffix') : '' }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <input type="hidden" data-name="warehouse_id" value="{{ $warehouses->firstWhere('is_default', true)?->id ?? $warehouses->first()?->id }}">
            @endif
            @if(config('inventory.used_goods_enabled'))
                <label>{{ __('ui.products.opening.condition') }}
                    <select data-name="condition" class="opening-condition">
                        <option value="new">{{ __('ui.products.conditions.new') }}</option>
                        <option value="used">{{ __('ui.products.conditions.used') }}</option>
                    </select>
                </label>
            @else
                <input type="hidden" data-name="condition" value="new">
            @endif
            <label>{{ __('ui.products.opening.unit_cost') }}<input data-name="unit_cost" class="money-input opening-money" inputmode="numeric" value="0" maxlength="11" style="min-width:16ch"></label>
        </div>

        <div class="opening-fast-entry full">
            <label class="opening-serial-panel">Serial number
                <span class="opening-serial-entry">
                    <textarea data-name="serials" class="opening-serials" rows="8" placeholder="{{ __('ui.products.opening.serial_placeholder') }}"></textarea>
                    <button type="button" class="button opening-serial-camera" aria-label="Quét QR hoặc barcode bằng camera" title="Quét QR hoặc barcode bằng camera">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="currentColor" d="M9 3 7.2 5H4a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3.2L15 3H9Zm3 4.5A5.5 5.5 0 1 1 6.5 13 5.5 5.5 0 0 1 12 7.5Zm0 2A3.5 3.5 0 1 0 15.5 13 3.5 3.5 0 0 0 12 9.5Z"/>
                        </svg>
                    </button>
                </span>
                <input type="hidden" data-name="manufacturer_warranties" class="opening-warranties-value">
                <small class="opening-serial-count">0/1 serial.</small>
            </label>

            <fieldset class="manufacturer-only opening-manufacturer-panel">
                <legend>{{ __('ui.products.opening.provider_warranty_title') }}</legend>
                <p class="muted">{{ __('ui.products.opening.provider_warranty_help') }}</p>
                <div class="manufacturer-grid">
                    <label>{{ __('ui.products.opening.default_provider') }}<input data-name="manufacturer_warranty_provider" class="opening-default-provider" placeholder="{{ __('ui.products.opening.empty_if_none') }}"></label>
                    <label>{{ __('ui.products.opening.warranty_until') }}<input data-name="manufacturer_warranty_until" class="opening-default-until" placeholder="dd/mm/yyyy"></label>
                </div>
                <div class="actions opening-warranty-actions">
                    <button type="button" class="button apply-opening-warranty">{{ __('ui.products.opening.apply_to_scanned') }}</button>
                </div>
            </fieldset>
        </div>

        <section class="opening-warranty-box full" hidden>
            <h3>{{ __('ui.products.opening.provider_warranty_by_serial') }}</h3>
            <p class="muted">{{ __('ui.products.opening.provider_warranty_by_serial_help') }}</p>
            <div class="opening-warranty-list"></div>
        </section>

        <label class="full opening-stock-note">{{ __('ui.products.opening.note') }}<input data-name="note" placeholder="{{ __('ui.products.opening.note_placeholder') }}"></label>
    </section>
</template>
@endsection

@push('scripts')
<script>
(()=>{
    const openingText = @json(__('ui.products.opening.js'));
    const productSearchText = {
        placeholder: openingText.product_search_placeholder,
        required: openingText.product_search_required,
        empty: openingText.product_search_empty,
    };
    const openingRows = @json(old('rows', []));
    const list=document.getElementById('opening-stock-rows'),tpl=document.getElementById('opening-stock-template'),add=document.getElementById('add-opening-row'),form=document.getElementById('opening-stock-form');
    const moneyValue=value=>Number(String(value||'0').replace(/\D/g,''))||0;
    const formatMoney=value=>moneyValue(value).toLocaleString('vi-VN');
    const serials=value=>String(value||'').split(/[\r\n,]+/).map(line=>line.trim()).filter(Boolean);
    const beep=()=>window.inventoryDuplicateBeep?.();
    const openingScanners=new Set();
    const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const enhanceProductSearch=select=>{
        if(!select||select.dataset.searchReady==='1')return;
        select.dataset.searchReady='1';
        const isRequired=select.required;
        select.dataset.comboRequired=isRequired?'1':'0';
        if(isRequired){select.required=false;select.removeAttribute('required')}
        const wrapper=document.createElement('div');
        wrapper.className='combo-search';
        select.classList.add('combo-native-select');
        select.tabIndex=-1;
        select.setAttribute('aria-hidden','true');
        select.hidden=true;
        select.style.display='none';
        select.parentNode.insertBefore(wrapper,select);
        wrapper.appendChild(select);
        const input=document.createElement('input');
        input.type='search';
        input.className='combo-filter';
        input.placeholder=productSearchText.placeholder;
        input.autocomplete='off';
        if(isRequired)input.setAttribute('aria-required','true');
        wrapper.insertBefore(input,select);
        const suggestions=document.createElement('div');
        suggestions.className='combo-suggestions';
        wrapper.appendChild(suggestions);
        const error=document.createElement('small');
        error.className='combo-error field-error';
        error.hidden=true;
        wrapper.appendChild(error);
        const optionText=option=>option?.textContent?.trim()||'';
        const syncLabel=()=>{input.value=select.value?optionText(select.selectedOptions[0]):''};
        const close=()=>{wrapper.dataset.open='0'};
        const clearError=()=>{wrapper.classList.remove('is-invalid');error.hidden=true;error.textContent='';input.setCustomValidity('')};
        const render=()=>{
            const keyword=input.value.toLowerCase().trim();
            const options=[...select.options].filter(option=>option.value&&(!keyword||optionText(option).toLowerCase().includes(keyword))).slice(0,10);
            suggestions.innerHTML=options.length
                ?options.map(option=>`<button type="button" data-value="${escapeHtml(option.value)}">${escapeHtml(optionText(option))}</button>`).join('')
                :`<span>${escapeHtml(productSearchText.empty)}</span>`;
            wrapper.dataset.open=options.length||keyword?'1':'0';
        };
        wrapper.validateRequired=()=>{
            if(select.dataset.comboRequired!=='1'||select.value){clearError();return true}
            wrapper.classList.add('is-invalid');
            error.textContent=productSearchText.required;
            error.hidden=false;
            input.setCustomValidity(productSearchText.required);
            wrapper.scrollIntoView({behavior:'smooth',block:'center'});
            setTimeout(()=>{input.focus({preventScroll:true});input.reportValidity?.()},250);
            return false;
        };
        suggestions.addEventListener('click',event=>{
            const button=event.target.closest('button[data-value]');
            if(!button)return;
            select.value=button.dataset.value;
            syncLabel();
            clearError();
            close();
            select.dispatchEvent(new Event('change',{bubbles:true}));
        });
        input.addEventListener('input',()=>{select.value='';clearError();render();select.dispatchEvent(new Event('change',{bubbles:true}))});
        input.addEventListener('focus',render);
        select.addEventListener('change',()=>{syncLabel();if(select.value)clearError()});
        document.addEventListener('click',event=>{if(!wrapper.contains(event.target))close()});
        syncLabel();
    };
    const warrantyMap=row=>{try{return JSON.parse(row.querySelector('.opening-warranties-value')?.value||'{}')||{}}catch(_){return{}}};
    const saveWarrantyRows=row=>{
        const map={};
        const active=new Set(serials(row.querySelector('.opening-serials').value).map(value=>value.split(/[|;]/,1)[0].trim()).filter(Boolean));
        row.querySelectorAll('.opening-warranty-row').forEach(item=>{
            const serial=item.dataset.serial;
            if(!active.has(serial))return;
            const provider=item.querySelector('[data-provider]').value.trim();
            const until=item.querySelector('[data-until]').value.trim();
            if(provider||until)map[serial]={provider,until};
        });
        row.querySelector('.opening-warranties-value').value=JSON.stringify(map);
    };
    const refreshNames=()=>[...list.children].forEach((row,index)=>{row.querySelector('.opening-stock-row-number').textContent=index+1;row.querySelectorAll('[data-name]').forEach(field=>field.name=`rows[${index}][${field.dataset.name}]`)});
    const normalizeSerials=field=>{
        const clean=[],seen=new Set();let removed=false;
        serials(field.value).forEach(value=>{
            const serial=value.split(/[|;]/,1)[0].trim();
            if(!serial)return;
            const key=serial.toLocaleLowerCase();
            if(seen.has(key)){removed=true;return}
            seen.add(key);clean.push(serial);
        });
        const normalized=clean.join('\n')+(clean.length?'\n':'');
        if(field.value!==normalized)field.value=normalized;
        if(removed)beep();
    };
    const rowField=(row,name)=>row.querySelector(`[data-name="${name}"]`);
    const validateSerialUniqueness=(report=false)=>{
        const seen=new Map();
        let conflict=null;
        form.querySelectorAll('.opening-serials').forEach(field=>field.setCustomValidity(''));
        [...list.children].forEach(row=>{
            serials(rowField(row,'serials')?.value).forEach(raw=>{
                const value=raw.split(/[|;]/,1)[0].trim();
                const key=value.toLocaleLowerCase();
                if(!key||conflict)return;
                if(seen.has(key))conflict={value,first:seen.get(key),field:rowField(row,'serials')};
                else seen.set(key,rowField(row,'serials'));
            });
        });
        if(!conflict)return true;
        const message=`Serial "${conflict.value}" bị trùng giữa các dòng nhập tồn.`;
        conflict.first.setCustomValidity(message);
        conflict.field.setCustomValidity(message);
        if(report){alert(message);conflict.field.focus()}
        return false;
    };
    const mergeDuplicateRows=()=>{
        const grouped=new Map();
        for(const row of [...list.children]){
            const productId=rowField(row,'product_id')?.value||'';
            if(!productId)continue;
            const key=[productId,rowField(row,'warehouse_id')?.value||'',rowField(row,'condition')?.value||''].join('|');
            if(!grouped.has(key)){grouped.set(key,row);continue}
            const target=grouped.get(key);
            const targetCost=moneyValue(rowField(target,'unit_cost')?.value);
            const sourceCost=moneyValue(rowField(row,'unit_cost')?.value);
            const targetNote=(rowField(target,'note')?.value||'').trim();
            const sourceNote=(rowField(row,'note')?.value||'').trim();
            if(targetCost!==sourceCost||(targetNote&&sourceNote&&targetNote!==sourceNote)){
                alert('Các dòng trùng sản phẩm, kho và tình trạng chỉ có thể gộp khi đơn giá và ghi chú tương thích.');
                rowField(row,'product_id')?.focus();
                return false;
            }
            const targetSerials=serials(rowField(target,'serials')?.value);
            const sourceSerials=serials(rowField(row,'serials')?.value);
            if((targetSerials.length===0)!==(sourceSerials.length===0)){
                alert('Không thể tự gộp một dòng nhập serial với một dòng nhập số lượng thủ công. Vui lòng tách sản phẩm, kho hoặc tình trạng.');
                rowField(row,'serials')?.focus();
                return false;
            }
            if(targetSerials.length){
                saveWarrantyRows(target);
                saveWarrantyRows(row);
                rowField(target,'serials').value=[...targetSerials,...sourceSerials].join('\n')+'\n';
                rowField(target,'manufacturer_warranties').value=JSON.stringify({...warrantyMap(target),...warrantyMap(row)});
            }else{
                const quantity=Number(rowField(target,'quantity')?.value||0)+Number(rowField(row,'quantity')?.value||0);
                if(quantity>200){
                    alert('Tổng số lượng sau khi gộp không được vượt quá 200.');
                    rowField(row,'quantity')?.focus();
                    return false;
                }
                rowField(target,'quantity').value=quantity;
            }
            if(!targetNote&&sourceNote)rowField(target,'note').value=sourceNote;
            row.querySelector('.remove-opening-row').click();
            refreshRow(target);
        }
        return true;
    };
    const addScannedSerial=(row,rawValue)=>{
        const value=String(rawValue||'').trim().split(/[\r\n,]+/,1)[0].trim();
        if(!value||value.length>255)return{accepted:false,status:'error',message:'Serial không hợp lệ.',keepOpen:true};
        const field=row.querySelector('.opening-serials');
        normalizeSerials(field);
        const existing=new Set(serials(field.value).map(item=>item.split(/[|;]/,1)[0].trim().toLocaleLowerCase()));
        if(existing.has(value.toLocaleLowerCase())){
            return{accepted:false,status:'duplicate',message:`Serial ${value} đã có trong danh sách.`,keepOpen:true};
        }
        field.value+=(field.value&&!field.value.endsWith('\n')?'\n':'')+value+'\n';
        normalizeSerials(field);
        refreshRow(row);
        validateSerialUniqueness();
        field.focus({preventScroll:true});
        return{accepted:true,status:'success',message:`Đã thêm serial ${value}.`,keepOpen:true};
    };
    const renderWarrantyRows=row=>{
        const used=row.querySelector('.opening-condition')?.value==='used';
        const box=row.querySelector('.opening-warranty-box');
        const listBox=row.querySelector('.opening-warranty-list');
        const values=serials(row.querySelector('.opening-serials').value).map(value=>value.split(/[|;]/,1)[0].trim()).filter(Boolean);
        box.hidden=!used||values.length===0;
        if(box.hidden){listBox.innerHTML='';row.querySelector('.opening-warranties-value').value='{}';return}
        const map=warrantyMap(row);
        const defaultProvider=row.querySelector('.opening-default-provider')?.value||'';
        const defaultUntil=row.querySelector('.opening-default-until')?.value||'';
        listBox.innerHTML=values.map(serial=>{
            const meta=map[serial]||{};
            const provider=meta.provider??defaultProvider;
            const until=meta.until??defaultUntil;
            return `<section class="opening-warranty-row" data-serial="${escapeHtml(serial)}"><strong>${escapeHtml(serial)}</strong><label>${escapeHtml(openingText.provider)}<input data-provider value="${escapeHtml(provider)}" placeholder="${escapeHtml(openingText.empty_if_none)}"></label><label>${escapeHtml(openingText.warranty_until)}<input data-until value="${escapeHtml(until)}" placeholder="dd/mm/yyyy"></label></section>`;
        }).join('');
        listBox.querySelectorAll('input').forEach(input=>input.addEventListener('input',()=>saveWarrantyRows(row)));
        saveWarrantyRows(row);
    };
    const refreshRow=row=>{
        const option=row.querySelector('.opening-product')?.selectedOptions[0];
        row.querySelector('.opening-sku').value=option?.dataset.sku||'';
        row.querySelector('.opening-category').value=option?.dataset.category||'';
        const factor=Math.max(1,Number(option?.dataset.factor||1)),quantityField=row.querySelector('.opening-quantity'),field=row.querySelector('.opening-serials'),count=serials(field.value).length;
        if(count>0)quantityField.value=Math.ceil(count/factor);
        const quantity=Number(quantityField.value||0);
        row.querySelector('.opening-serial-count').textContent=openingText.serial_count
            .replace(':count', count)
            .replace(':required', quantity*factor);
        const used=row.querySelector('.opening-condition')?.value==='used';
        row.querySelectorAll('.manufacturer-only').forEach(el=>el.hidden=!used);
        renderWarrantyRows(row);
    };
    const addRow=(initial={})=>{
        const row=tpl.content.firstElementChild.cloneNode(true);
        list.appendChild(row);
        Object.entries(initial||{}).forEach(([name,value])=>{
            const field=[...row.querySelectorAll('[data-name]')].find(candidate=>candidate.dataset.name===name);
            if(field)field.value=value??'';
        });
        row.querySelectorAll('.opening-money').forEach(input=>input.value=formatMoney(input.value));
        enhanceProductSearch(row.querySelector('.opening-product'));
        row.querySelector('.opening-product').onchange=()=>refreshRow(row);
        row.querySelector('.opening-quantity').oninput=()=>refreshRow(row);
        const serialField=row.querySelector('.opening-serials');
        serialField.addEventListener('input',event=>{
            if(event.inputType==='insertLineBreak'||event.data===','){
                normalizeSerials(serialField);
                validateSerialUniqueness();
            }
            refreshRow(row);
        });
        serialField.addEventListener('paste',()=>{
            setTimeout(()=>{normalizeSerials(serialField);refreshRow(row);validateSerialUniqueness()},0);
        });
        serialField.addEventListener('blur',()=>{normalizeSerials(serialField);refreshRow(row);validateSerialUniqueness()});
        const cameraScanner=window.InventoryMobileCodeScanner?.attach({
            trigger:row.querySelector('.opening-serial-camera'),
            input:serialField,
            title:'Quét serial bằng camera',
            onScan:value=>addScannedSerial(row,value),
        });
        if(cameraScanner)openingScanners.add(cameraScanner);
        row.querySelector('.opening-condition')?.addEventListener('change',()=>refreshRow(row));
        row.querySelectorAll('.opening-money').forEach(input=>input.addEventListener('input',()=>input.value=formatMoney(input.value)));
        row.querySelectorAll('.opening-default-provider,.opening-default-until').forEach(input=>input.addEventListener('input',()=>refreshRow(row)));
        row.querySelector('.apply-opening-warranty').onclick=()=>{row.querySelector('.opening-warranties-value').value='{}';renderWarrantyRows(row)};
        row.querySelector('.remove-opening-row').onclick=()=>{cameraScanner?.stop();openingScanners.delete(cameraScanner);row.remove();refreshNames();if(!list.children.length)addRow()};
        refreshNames();
        refreshRow(row);
    };
    add.onclick=()=>addRow();
    form.addEventListener('submit',event=>{
        form.querySelectorAll('.opening-serials').forEach(normalizeSerials);
        if(!validateSerialUniqueness(true)){event.preventDefault();return}
        if(!mergeDuplicateRows()){event.preventDefault();return}
        const invalid=[...form.querySelectorAll('.combo-search')].find(wrapper=>!wrapper.validateRequired());
        if(invalid){event.preventDefault();return}
        const invalidQuantity=[...form.querySelectorAll('.opening-quantity')].find(input=>!Number.isInteger(Number(input.value))||Number(input.value)<1||Number(input.value)>200);
        if(invalidQuantity){event.preventDefault();alert('Số lượng mỗi dòng phải là số nguyên từ 1 đến 200.');invalidQuantity.focus();return}
        const invalidMoney=[...form.querySelectorAll('.opening-money')].find(input=>moneyValue(input.value)>999999999);
        if(invalidMoney){event.preventDefault();alert('Đơn giá mỗi dòng không được vượt quá 999.999.999.');invalidMoney.focus();return}
        [...list.children].forEach(row=>{refreshRow(row);saveWarrantyRows(row)});
        openingScanners.forEach(scanner=>scanner.stop());
        document.querySelectorAll('.money-input').forEach(input=>input.value=String(moneyValue(input.value)));refreshNames()
    });
    openingRows.length?openingRows.forEach(addRow):addRow();
})();
</script>
@endpush
