<?php

namespace Tests\Unit;

use App\Services\AuditLogger;
use App\Support\CsvSanitizer;
use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class SecurityHelpersTest extends TestCase
{
    public function test_html_sanitizer_strips_scripts_handlers_and_javascript_urls(): void
    {
        $dirty = '<p onclick="alert(1)">Hello <script>evil()</script><iframe src="https://evil.test"></iframe><a href="javascript:alert(2)" onmouseover="bad()">click</a><a href="https://easytech.et">safe</a><img src=x onerror=alert(3)></p>';
        $clean = HtmlSanitizer::cleanRich($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('onmouseover', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('https://easytech.et', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
    }

    public function test_html_sanitizer_inline_keeps_formatting_and_drops_dangerous_tags(): void
    {
        $clean = HtmlSanitizer::cleanInline('Every machine.<br><em>Local</em><script>alert(1)</script>');

        $this->assertSame('Every machine.<br><em>Local</em>', $clean);
    }

    public function test_audit_logger_redacts_secrets_tokens_passwords_and_cards(): void
    {
        $logger = new AuditLogger;
        $redacted = $logger->redact([
            'gateway' => 'chapa',
            'password' => 'SuperSecret123',
            'webhook_secret' => 'whsec_123',
            'api_token' => 'tok_abc',
            'card_number' => '4242424242424242',
            'cvv' => '999',
            'nested' => [
                'secret_key' => 'sk_live_abc',
                'amount' => 500.00,
            ],
        ]);

        $this->assertSame('chapa', $redacted['gateway']);
        $this->assertSame('[REDACTED]', $redacted['password']);
        $this->assertSame('[REDACTED]', $redacted['webhook_secret']);
        $this->assertSame('[REDACTED]', $redacted['api_token']);
        $this->assertSame('[REDACTED]', $redacted['card_number']);
        $this->assertSame('[REDACTED]', $redacted['cvv']);
        $this->assertSame('[REDACTED]', $redacted['nested']['secret_key']);
        $this->assertSame(500.00, $redacted['nested']['amount']);
    }

    public function test_csv_sanitizer_neutralizes_formula_prefixes_and_preserves_safe_values(): void
    {
        $this->assertSame([
            "'=SUM(1,1)",
            "'+cmd",
            "'-1",
            "'@SUM(A1:A2)",
            "'  =1+1",
            'ordinary text',
            '',
            '',
            '1',
        ], CsvSanitizer::row([
            '=SUM(1,1)',
            '+cmd',
            '-1',
            '@SUM(A1:A2)',
            '  =1+1',
            'ordinary text',
            null,
            false,
            true,
        ]));
    }
}
