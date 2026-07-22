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
}
