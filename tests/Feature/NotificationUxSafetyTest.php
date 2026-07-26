<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

class NotificationUxSafetyTest extends TestCase
{
    public function test_notifications_require_user_audio_unlock_and_can_be_muted(): void
    {
        $javascript = file_get_contents(__DIR__.'/../../public/js/app.js');
        $layout = file_get_contents(__DIR__.'/../../resources/views/layouts/app.blade.php');

        $this->assertStringContainsString("document.addEventListener(type, unlockNotificationAudio, {once:true", $javascript);
        $this->assertStringContainsString("localStorage.setItem(soundPreferenceKey", $javascript);
        $this->assertStringContainsString("id=\"notification-sound-toggle\"", $layout);
        $this->assertStringContainsString("aria-pressed=\"true\"", $layout);
    }

    public function test_only_one_tab_claims_each_notification_and_title_blink_is_bounded(): void
    {
        $javascript = file_get_contents(__DIR__.'/../../public/js/app.js');

        $this->assertStringContainsString('const claimNotification = key =>', $javascript);
        $this->assertStringContainsString("localStorage.setItem(notificationEventKey", $javascript);
        $this->assertStringContainsString('if (ticks >= 12) stopTitleBlink();', $javascript);
        $this->assertStringContainsString("window.addEventListener('focus', stopTitleBlink)", $javascript);
        $this->assertStringContainsString("document.addEventListener('visibilitychange'", $javascript);
    }

    public function test_chat_and_new_login_flow_use_the_shared_notifier(): void
    {
        $javascript = file_get_contents(__DIR__.'/../../public/js/app.js');

        $this->assertStringContainsString('window.inventoryNotify?.(`chat:', $javascript);
        $this->assertStringContainsString('window.inventoryNotify?.(`login:${data.id}`', $javascript);
        $this->assertStringContainsString('path !== navigationRoot && currentPath.startsWith(`${path}/`)', $javascript);
        $this->assertStringContainsString("link.setAttribute('aria-current', 'page')", $javascript);
    }

    public function test_notification_navigation_reopens_its_workspace_destination(): void
    {
        $javascript = file_get_contents(__DIR__.'/../../public/js/app.js');
        $layout = file_get_contents(__DIR__.'/../../resources/views/layouts/app.blade.php');

        $this->assertStringContainsString('data-workspace-target="{{ $notice->url }}"', $layout);
        $this->assertStringContainsString('data-reopen-url="{{ session(\'workspace_reopen_url\') }}"', $layout);
        $this->assertStringContainsString('forgetClosedTab(anchor.dataset.workspaceTarget || anchor.href);', $javascript);
        $this->assertStringContainsString('if (reopenedUrl) forgetClosedTab(reopenedUrl);', $javascript);
    }

    public function test_shell_1200_uses_shared_svg_navigation_without_legacy_text_icons(): void
    {
        $layout = file_get_contents(__DIR__.'/../../resources/views/layouts/app.blade.php');
        $icon = file_get_contents(__DIR__.'/../../resources/views/components/nav-icon.blade.php');
        $styles = file_get_contents(__DIR__.'/../../public/css/app.css');

        $this->assertStringContainsString("'app-shell-v1200'", $layout);
        $this->assertStringContainsString('<x-nav-icon name="warehouse" />', $layout);
        $this->assertStringContainsString('<x-nav-icon name="products" />', $layout);
        $this->assertStringContainsString('<span class="nav-chevron"', $layout);
        $this->assertStringNotContainsString('data-nav-icon=', $layout);
        $this->assertStringContainsString("@case('warehouse')", $icon);
        $this->assertStringContainsString("'viewBox' => '0 0 24 24'", $icon);
        $this->assertStringContainsString('.inventory-v111 .app-shell-v1200 .nav-group > a::before', $styles);
        $this->assertStringContainsString('content: none;', $styles);
    }

    public function test_shell_sidebar_can_collapse_without_hiding_mobile_navigation(): void
    {
        $layout = file_get_contents(__DIR__.'/../../resources/views/layouts/app.blade.php');
        $javascript = file_get_contents(__DIR__.'/../../public/js/app.js');
        $styles = file_get_contents(__DIR__.'/../../public/css/app.css');

        $this->assertStringContainsString('id="sidebar-collapse"', $layout);
        $this->assertStringContainsString("const sidebarCollapseKey = 'inventory-sidebar-collapsed-v1'", $javascript);
        $this->assertStringContainsString("document.body.classList.toggle('sidebar-collapsed'", $javascript);
        $this->assertStringContainsString('@media (min-width: 901px)', $styles);
        $this->assertStringContainsString('.app-shell-v1200.sidebar-collapsed', $styles);
        $this->assertStringContainsString('.sidebar-collapse { display: none; }', $styles);
    }

    public function test_mobile_shell_uses_compact_header_drawer_and_search_instead_of_legacy_tiles(): void
    {
        $layout = file_get_contents(__DIR__.'/../../resources/views/layouts/app.blade.php');
        $javascript = file_get_contents(__DIR__.'/../../public/js/app.js');
        $styles = file_get_contents(__DIR__.'/../../public/css/app.css');

        $this->assertStringContainsString('id="menu-toggle"', $layout);
        $this->assertStringContainsString('aria-controls="sidebar" aria-expanded="false"', $layout);
        $this->assertStringContainsString('id="mobile-search-toggle"', $layout);
        $this->assertStringContainsString('class="mobile-bottom-nav"', $layout);
        $this->assertStringContainsString('id="mobile-bottom-menu"', $layout);
        $this->assertStringContainsString("globalSearch.classList.toggle('mobile-open', active)", $javascript);
        $this->assertStringContainsString('const menuToggles = [menuToggle, bottomMenuToggle].filter(Boolean);', $javascript);
        $this->assertStringContainsString("sidebar?.setAttribute('aria-hidden'", $javascript);
        $this->assertStringContainsString('.app-shell-v1200 .mobile-nav-grid,', $styles);
        $this->assertStringContainsString('.app-shell-v1200 .sidebar > nav {', $styles);
        $this->assertStringContainsString('.app-shell-v1200 .shell-search.mobile-open {', $styles);
        $this->assertStringContainsString('body.has-internal-chat.app-shell-v1200 .main', $styles);
        $this->assertStringContainsString("window.matchMedia('(any-hover: hover) and (any-pointer: fine)')", $javascript);
        $this->assertStringContainsString('const desktopSidebar = () => !narrowShellMedia.matches || desktopInputMedia.matches;', $javascript);
        $this->assertStringContainsString('@media (max-width: 900px) and (any-hover: hover) and (any-pointer: fine)', $styles);
        $this->assertStringContainsString('--shell-width: 72px;', $styles);
        $this->assertStringContainsString('.app-shell-v1200 .mobile-bottom-nav > a[aria-current="page"]', $styles);
        $this->assertStringContainsString('body.has-internal-chat.app-shell-v1200 #internal-chat.internal-chat', $styles);
        $this->assertStringContainsString('.app-shell-v1200 .workspace-tabs-list,', $styles);
        $this->assertStringContainsString('.app-shell-v1200 .workspace-tab {', $styles);
        $this->assertStringContainsString('max-width: none;', $styles);
    }

    public function test_header_search_uses_global_json_results_without_submitting_to_products(): void
    {
        $layout = file_get_contents(__DIR__.'/../../resources/views/layouts/app.blade.php');
        $javascript = file_get_contents(__DIR__.'/../../public/js/app.js');

        $this->assertStringContainsString('id="global-search"', $layout);
        $this->assertStringContainsString("data-search-url=\"{{ route('global-search') }}\"", $layout);
        $this->assertStringContainsString('id="global-search-results"', $layout);
        $this->assertStringContainsString('id="global-search-camera"', $layout);
        $this->assertStringContainsString('js/mobile-code-scanner.js', $layout);
        $this->assertStringContainsString('data-zxing-url="{{ asset(\'vendor/zxing-browser/zxing-browser.min.js\') }}', $layout);
        $this->assertStringNotContainsString('class="shell-search" method="GET" action="{{ route(\'products.index\') }}"', $layout);
        $this->assertStringContainsString("globalSearch.addEventListener('submit', event =>", $javascript);
        $this->assertStringContainsString("event.preventDefault();", $javascript);
        $this->assertStringContainsString("endpoint.searchParams.set('q', term)", $javascript);
        $this->assertStringContainsString("trigger: document.getElementById('global-search-camera')", $javascript);
        $this->assertStringContainsString("globalSearchInput.dispatchEvent(new Event('input', {bubbles: true}))", $javascript);
        $this->assertStringContainsString("status: 'success'", $javascript);
        $this->assertStringContainsString('keepOpen: false', $javascript);
    }

    public function test_mobile_code_scanner_uses_local_decoder_and_stops_camera_cleanly(): void
    {
        $scanner = file_get_contents(__DIR__.'/../../public/js/mobile-code-scanner.js');
        $layout = file_get_contents(__DIR__.'/../../resources/views/layouts/app.blade.php');
        $decoder = __DIR__.'/../../public/vendor/zxing-browser/zxing-browser.min.js';
        $license = __DIR__.'/../../public/vendor/zxing-browser/LICENSE';

        $this->assertFileExists($decoder);
        $this->assertFileExists($license);
        $this->assertLessThan(500000, filesize($decoder));
        $this->assertStringContainsString('MIT License', file_get_contents($license));
        $this->assertStringContainsString("typeof window.BarcodeDetector !== 'function'", $scanner);
        $this->assertStringContainsString('window.BarcodeDetector.getSupportedFormats()', $scanner);
        $this->assertStringContainsString("'qr_code'", $scanner);
        $this->assertStringContainsString("'data_matrix'", $scanner);
        $this->assertStringContainsString("'aztec'", $scanner);
        $this->assertStringContainsString("'code_128'", $scanner);
        $this->assertStringContainsString('new window.BarcodeDetector({formats})', $scanner);
        $this->assertStringContainsString('new window.ZXingBrowser.BrowserMultiFormatReader()', $scanner);
        $this->assertStringContainsString('window.InventoryMobileCodeScanner = {attach, loadFallbackDecoder};', $scanner);
        $this->assertStringContainsString('ui.video.videoWidth * 0.86', $scanner);
        $this->assertStringContainsString('ui.video.videoHeight * 0.34', $scanner);
        $this->assertStringContainsString("capturedFrame(scanAttempt++ % 2 ? 'square' : 'wide')", $scanner);
        $this->assertStringContainsString('Math.min(ui.video.videoWidth, ui.video.videoHeight) * 0.72', $scanner);
        $this->assertStringContainsString("facingMode: {ideal: 'environment'}", $scanner);
        $this->assertStringContainsString('width: {ideal: 1920}', $scanner);
        $this->assertStringContainsString('height: {ideal: 1080}', $scanner);
        $this->assertStringContainsString("capabilities.focusMode.includes('continuous')", $scanner);
        $this->assertStringContainsString("applyConstraints({advanced: [{focusMode: 'continuous'}]})", $scanner);
        $this->assertStringContainsString('detectedCandidateHits < 2', $scanner);
        $this->assertStringContainsString('const scanned = String(value ?? \'\');', $scanner);
        $this->assertStringContainsString("const rawValue = results[0]?.rawValue || '';", $scanner);
        $this->assertStringContainsString('if (nativeMisses < 6) return \'\';', $scanner);
        $this->assertStringContainsString('return decodeWithFallback(frame);', $scanner);
        $this->assertStringContainsString('onScan(scanned);', $scanner);
        $this->assertStringContainsString('if (frame) await finish(await decode(frame));', $scanner);
        $this->assertStringContainsString('schedule(decode, requestGeneration);', $scanner);
        $this->assertStringContainsString("outcome.duplicate === true", $scanner);
        $this->assertStringContainsString("outcome.status === 'duplicate'", $scanner);
        $this->assertStringContainsString('const keepOpen = outcome.keepOpen !== false;', $scanner);
        $this->assertStringContainsString('if (!keepOpen) stop({close: true});', $scanner);
        $this->assertStringContainsString("outcome.message || 'Đã nhận mã. Có thể quét mã tiếp theo.'", $scanner);
        $this->assertStringContainsString('const zoomCapability = capabilities?.zoom;', $scanner);
        $this->assertStringContainsString("applyConstraints({advanced: [{zoom: Number(ui.zoom.value)}]})", $scanner);
        $this->assertStringContainsString("mode === 'single-shot' || mode === 'continuous'", $scanner);
        $this->assertStringContainsString('stream?.getTracks().forEach(track => track.stop())', $scanner);
        $this->assertStringContainsString("window.addEventListener('pagehide', () => stop())", $scanner);
        $this->assertStringContainsString('playSuccessTone(audioContext)', $scanner);
        $this->assertStringNotContainsString('playErrorTone(audioContext)', $scanner);
        $this->assertStringContainsString('.mobile-code-scanner-status.is-success', $layout);
        $this->assertStringContainsString('.mobile-code-scanner-status.is-error', $layout);
        $this->assertStringContainsString('.mobile-code-scanner-zoom[hidden]', $layout);
        $this->assertStringNotContainsString('https://cdn', $scanner);
    }

    public function test_header_stays_in_flow_and_mobile_search_results_do_not_collapse_serials(): void
    {
        $styles = file_get_contents(__DIR__.'/../../public/css/app.css');

        $this->assertMatchesRegularExpression(
            '/\.inventory-v111 \.app-shell-v1200 \.app-header \{\s*position: sticky;\s*top: 12px;\s*z-index: 45;/',
            $styles
        );
        $this->assertStringContainsString('.inventory-v111 .app-shell-v1200 .main {'."\n".'    overflow-x: clip;', $styles);
        $this->assertStringContainsString(
            '.document-items-section>.section-heading{position:sticky!important;top:82px!important;z-index:40!important;',
            $styles
        );
        $this->assertStringContainsString(
            '.inventory-v111 .app-shell-v1200 .shell-search-results > a {'."\n".'        grid-template-columns: minmax(0, 1fr);',
            $styles
        );
        $this->assertStringContainsString('overflow-wrap: anywhere;', $styles);
    }
}
