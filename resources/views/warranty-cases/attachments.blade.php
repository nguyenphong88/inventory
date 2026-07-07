<section class="form-section">
    <h2>{{ __('ui.warranty_intake.attachments_title') }}</h2>
    <div class="form-grid">
        <label class="full">
            {{ __('ui.warranty_intake.direct_upload') }}
            <input type="file" name="attachments[]" multiple accept="image/*,video/mp4,video/quicktime,video/webm,application/pdf">
            <small>{{ __('ui.warranty_intake.direct_upload_help') }}</small>
        </label>
        <label>
            {{ __('ui.warranty_intake.link_source') }}
            <select name="external_provider">
                <option value="external" @selected(config('inventory.warranty_storage_provider') === 'external')>{{ __('ui.warranty_show.other_link') }}</option>
                <option value="dropbox" @selected(config('inventory.warranty_storage_provider') === 'dropbox')>{{ __('ui.warranty_show.dropbox') }}</option>
                <option value="box" @selected(config('inventory.warranty_storage_provider') === 'box')>{{ __('ui.warranty_show.box') }}</option>
            </select>
        </label>
        <label>
            {{ __('ui.warranty_intake.document_name') }}
            <input name="external_label" placeholder="{{ __('ui.warranty_intake.document_name_placeholder') }}">
        </label>
        <label class="full">
            {{ __('ui.warranty_intake.shared_link') }}
            <input type="url" name="external_url" placeholder="https://...">
        </label>
        @if(config('inventory.warranty_cloud_folder_url'))
            <div class="full">
                <a class="button" target="_blank" rel="noopener" href="{{ config('inventory.warranty_cloud_folder_url') }}">
                    {{ __('ui.warranty_intake.open_cloud_folder') }}
                </a>
            </div>
        @endif
    </div>
</section>
